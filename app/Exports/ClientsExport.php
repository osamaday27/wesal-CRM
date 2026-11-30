<?php

namespace App\Exports;

use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/** Streams clients in chunks (FromQuery) instead of loading the whole table. */
class ClientsExport implements FromQuery, WithHeadings, WithMapping
{
    public function query(): Builder
    {
        return Client::query()->with('country:id,name')->orderBy('id');
    }

    public function headings(): array
    {
        return ['ID', 'Name', 'Email', 'Phone', 'Status', 'Country', 'Contact', 'Contact Phone', 'Created At'];
    }

    public function map($client): array
    {
        return [
            $client->id,
            $client->name,
            $client->email,
            $client->phone,
            $client->status,
            $client->country ? $client->country->getTranslation('name', 'ar', false) : null,
            $client->contact_name,
            $client->contact_phone,
            optional($client->created_at)->toDateTimeString(),
        ];
    }
}
