<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wesal CRM hardening:
 *  - adds missing indexes on FK / WHERE / ORDER BY columns
 *  - aligns legacy MySQL column types with what the application writes
 *  - adds columns the code relies on (leaves.days_count, permissions.title/category)
 *
 * Every step is idempotent so it is safe on both fresh and long-lived databases.
 */
return new class extends Migration
{
    private array $indexes = [
        'clients'           => [['status'], ['name'], ['email'], ['country_id'], ['created_at']],
        'projects'          => [['status'], ['client_id'], ['country_id'], ['end_date'], ['created_at']],
        'offers'            => [['status'], ['client_id', 'status'], ['project_id'], ['created_at']],
        'offer_followups'   => [['offer_id', 'follow_up_date'], ['user_id']],
        'contracts'         => [['client_id'], ['project_id'], ['offer_id'], ['status'], ['type']],
        'contract_payments' => [['contract_id', 'is_paid'], ['due_date']],
        'contract_items'    => [['contract_id', 'sort_order']],
        'transactions'      => [['transaction_date'], ['type'], ['client_id'], ['item_id'], ['from_account_id'], ['to_account_id'], ['created_at']],
        'accounts'          => [['name'], ['is_main']],
        'items'             => [['type', 'status']],
        'employees'         => [['full_name'], ['status'], ['shift_id']],
        'attendances'       => [['employee_id', 'attendance_date'], ['attendance_date']],
        'leaves'            => [['employee_id', 'start_date'], ['status']],
        'leave_balances'    => [['employee_id', 'year']],
        'salaries'          => [['employee_id', 'month'], ['status']],
        'users'             => [['employee_id']],
    ];

    public function up(): void
    {
        $this->addMissingColumns();

        if (DB::getDriverName() === 'mysql') {
            $this->alignMysqlColumns();
        }

        foreach ($this->indexes as $table => $sets) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($sets as $columns) {
                if (! $this->columnsExist($table, $columns) || $this->hasIndexOn($table, $columns)) {
                    continue;
                }
                Schema::table($table, fn (Blueprint $t) => $t->index($columns, $this->indexName($table, $columns)));
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $sets) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($sets as $columns) {
                $name = $this->indexName($table, $columns);
                if ($this->indexExists($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                }
            }
        }
    }

    private function addMissingColumns(): void
    {
        if (Schema::hasTable('leaves') && ! Schema::hasColumn('leaves', 'days_count')) {
            Schema::table('leaves', fn (Blueprint $t) => $t->unsignedInteger('days_count')->default(0));
            DB::table('leaves')->update(['days_count' => DB::raw(
                DB::getDriverName() === 'mysql' ? 'DATEDIFF(end_date, start_date) + 1' : "julianday(end_date) - julianday(start_date) + 1"
            )]);
        }

        $permissions = config('permission.table_names.permissions', 'permissions');
        if (Schema::hasTable($permissions)) {
            Schema::table($permissions, function (Blueprint $t) use ($permissions) {
                if (! Schema::hasColumn($permissions, 'title')) {
                    $t->text('title')->nullable();
                }
                if (! Schema::hasColumn($permissions, 'category')) {
                    $t->text('category')->nullable();
                }
            });
        }
    }

    /** Legacy enum columns reject values the application legitimately writes. */
    private function alignMysqlColumns(): void
    {
        if (Schema::hasTable('accounts')) {
            DB::statement("ALTER TABLE accounts MODIFY type VARCHAR(30) NOT NULL DEFAULT 'cash'");
            DB::statement("ALTER TABLE accounts MODIFY status VARCHAR(20) NULL");
            DB::statement("UPDATE accounts SET status = CASE WHEN status IN ('active','1','مفعل') THEN '1' ELSE '0' END");
            DB::statement("ALTER TABLE accounts MODIFY status TINYINT(1) NOT NULL DEFAULT 1");
        }

        if (Schema::hasTable('leaves')) {
            DB::statement("UPDATE leaves SET leave_type = 'annual' WHERE leave_type = 'normal'");
            DB::statement("ALTER TABLE leaves MODIFY leave_type VARCHAR(30) NOT NULL");
            DB::statement("ALTER TABLE leaves MODIFY status VARCHAR(20) NOT NULL DEFAULT 'pending'");
        }

        // 'not_Enabled' (11 chars) did not fit the legacy VARCHAR(10).
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'Status')) {
            DB::statement("ALTER TABLE users MODIFY `Status` VARCHAR(20) NOT NULL DEFAULT 'Enabled'");
        }

        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'gender')) {
            DB::statement("ALTER TABLE employees MODIFY gender VARCHAR(10) NULL");
        }

        // Deleting an employee must not delete the linked login account.
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'employee_id')) {
            $fk = DB::selectOne(
                "SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'employee_id'
                   AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1"
            );
            if ($fk) {
                DB::statement("ALTER TABLE users DROP FOREIGN KEY `{$fk->name}`");
            }
            DB::statement('UPDATE users SET employee_id = NULL WHERE employee_id IS NOT NULL AND employee_id NOT IN (SELECT id FROM employees)');
            DB::statement('ALTER TABLE users ADD CONSTRAINT users_employee_id_foreign FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL');
        }
    }

    private function indexName(string $table, array $columns): string
    {
        return substr($table . '_' . implode('_', $columns) . '_wx', 0, 64);
    }

    private function columnsExist(string $table, array $columns): bool
    {
        foreach ($columns as $c) {
            if (! Schema::hasColumn($table, $c)) {
                return false;
            }
        }

        return true;
    }

    /** True when any existing index (incl. FK indexes) already starts with these columns. */
    private function hasIndexOn(string $table, array $columns): bool
    {
        foreach ($this->listIndexes($table) as $indexColumns) {
            if (array_slice($indexColumns, 0, count($columns)) === $columns) {
                return true;
            }
        }

        return false;
    }

    private function indexExists(string $table, string $name): bool
    {
        return array_key_exists($name, $this->listIndexes($table));
    }

    /** @return array<string, string[]> index name => ordered columns */
    private function listIndexes(string $table): array
    {
        $out = [];

        if (DB::getDriverName() === 'mysql') {
            foreach (DB::select("SHOW INDEX FROM `{$table}`") as $row) {
                $out[$row->Key_name][(int) $row->Seq_in_index - 1] = $row->Column_name;
            }
        } elseif (DB::getDriverName() === 'sqlite') {
            foreach (DB::select("PRAGMA index_list('{$table}')") as $idx) {
                foreach (DB::select("PRAGMA index_info('{$idx->name}')") as $col) {
                    $out[$idx->name][(int) $col->seqno] = $col->name;
                }
            }
        }

        return array_map(fn ($cols) => (ksort($cols) ? array_values($cols) : $cols), $out);
    }
};
