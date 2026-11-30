<?php

namespace App\Http\Controllers\Wesal;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Jobs\ExportClientsJob;
use App\Models\Client;
use App\Services\ClientService;
use Illuminate\Http\Request;

class ClientsController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Client::class);

        return view('clients.index');
    }

    public function create()
    {
        $this->authorize('create', Client::class);

        return view('clients.create');
    }

    public function show(Client $client)
    {
        $this->authorize('view', $client);

        return view('clients.show', compact('client'));
    }

    public function edit(Client $client)
    {
        $this->authorize('update', $client);

        return view('clients.edit', ['clientId' => $client->id]);
    }

    public function destroy(Client $client, ClientService $service)
    {
        $this->authorize('delete', $client);

        try {
            $service->delete($client);
        } catch (BusinessRuleException $e) {
            return redirect()->route('clients.index')->with('error', $e->getMessage());
        }

        return redirect()->route('clients.index')->with('success', 'تم حذف العميل بنجاح');
    }

    /** Queues an Excel export; the user is notified with a download link when ready. */
    public function export(Request $request)
    {
        $this->authorize('viewAny', Client::class);

        ExportClientsJob::dispatch($request->user()->id);

        return back()->with('success', 'جارٍ تجهيز ملف التصدير، سيصلك إشعار عند الانتهاء.');
    }
}
