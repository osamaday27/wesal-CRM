<?php

namespace App\Jobs;

use App\Exports\ClientsExport;
use App\Notifications\ExportReady;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;

/** Builds the clients Excel file off the request cycle and notifies the requester. */
class ExportClientsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 300;

    public function __construct(public int $userId)
    {
    }

    public function handle(): void
    {
        $user = User::find($this->userId);
        if (! $user) {
            return;
        }

        $file = 'clients-' . now()->format('Ymd_His') . '.xlsx';
        Excel::store(new ClientsExport(), "exports/{$user->id}/{$file}", 'local');

        $user->notify(new ExportReady($file, 'تصدير العملاء'));
    }
}
