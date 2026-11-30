<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The currencies and nationalities settings screens existed without their tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['currencies_settings', 'nationalities_settings'] as $table) {
            if (Schema::hasTable($table)) {
                continue;
            }

            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->text('name');
                $t->boolean('default')->default(false);
                $t->unsignedBigInteger('id_country')->nullable()->index();
                $t->foreign('id_country')->references('id')->on('countries')->nullOnDelete();
                $t->boolean('status')->default(true);
                $t->string('user_add', 30)->nullable();
                $t->string('account_id')->nullable();
                $t->timestamps();
                $t->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nationalities_settings');
        Schema::dropIfExists('currencies_settings');
    }
};
