<?php

namespace App\Http\Controllers\Wesal;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Services\FileStorageService;
use Illuminate\Support\Facades\Storage;

class OffersController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Offer::class);

        return view('offers.index');
    }

    public function create()
    {
        $this->authorize('create', Offer::class);

        return view('offers.create');
    }

    public function show(Offer $offer)
    {
        $this->authorize('view', $offer);

        return view('offers.show', ['id' => $offer->id]);
    }

    public function edit(Offer $offer)
    {
        $this->authorize('update', $offer);

        return view('offers.edit', ['id' => $offer->id]);
    }

    public function followup(Offer $offer)
    {
        $this->authorize('view', $offer);

        return view('offers.followUp', ['offerId' => $offer->id]);
    }

    public function offerStatus(Offer $offer)
    {
        $this->authorize('changeStatus', $offer);

        return view('offers.offer-status', compact('offer'));
    }

    public function attachment(Offer $offer, FileStorageService $files)
    {
        $this->authorize('view', $offer);

        [$disk, $path] = $files->locate($offer->attachment) ?? abort(404);

        return Storage::disk($disk)->download($path);
    }
}
