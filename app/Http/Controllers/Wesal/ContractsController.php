<?php

namespace App\Http\Controllers\Wesal;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Services\FileStorageService;
use Illuminate\Support\Facades\Storage;

class ContractsController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Contract::class);

        return view('contracts.index');
    }

    public function create()
    {
        $this->authorize('create', Contract::class);

        return view('contracts.create');
    }

    public function show(Contract $contract)
    {
        $this->authorize('view', $contract);

        return view('contracts.show', compact('contract'));
    }

    public function edit(Contract $contract)
    {
        $this->authorize('update', $contract);

        return view('contracts.edit', compact('contract'));
    }

    public function download(Contract $contract, FileStorageService $files)
    {
        $this->authorize('view', $contract);

        [$disk, $path] = $files->locate($contract->contract_file) ?? abort(404);

        return Storage::disk($disk)->download($path, 'contract-' . $contract->id . '.' . pathinfo($path, PATHINFO_EXTENSION));
    }

    /** Inline preview (PDF/images); other types fall back to download. */
    public function preview(Contract $contract, FileStorageService $files)
    {
        $this->authorize('view', $contract);

        [$disk, $path] = $files->locate($contract->contract_file) ?? abort(404);

        $mime = Storage::disk($disk)->mimeType($path);
        if (! in_array($mime, ['application/pdf', 'image/png', 'image/jpeg'], true)) {
            return Storage::disk($disk)->download($path);
        }

        return response()->file(Storage::disk($disk)->path($path), [
            'Content-Type'           => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition'    => 'inline',
        ]);
    }
}
