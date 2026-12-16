<?php

namespace App\Http\Controllers\Web;

use App\Actions\Carriers\CreateCarrier;
use App\Actions\Carriers\DeleteCarrier;
use App\Actions\Carriers\ListCarriers;
use App\Actions\Carriers\UpdateCarrier;
use App\Actions\Pagination\CountListTotal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Carriers\IndexCarrierPageRequest;
use App\Http\Requests\Carriers\StoreCarrierPanelRequest;
use App\Http\Requests\Carriers\UpdateCarrierPanelRequest;
use App\Models\Carrier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CarrierController extends Controller
{
    public function index(IndexCarrierPageRequest $request, ListCarriers $listCarriers, CountListTotal $countListTotal): View
    {
        $search = $request->validated('search');

        return view('carriers.index', [
            'carriers' => $listCarriers->handle($search, 20),
            'search' => $search,
            'page' => $request->integer('page', 1),
            'total' => $countListTotal->handle('carriers', $listCarriers->query($search), ['search' => $search]),
        ]);
    }

    public function create(): View
    {
        return view('carriers.create');
    }

    public function store(StoreCarrierPanelRequest $request, CreateCarrier $createCarrier): RedirectResponse
    {
        $carrier = $createCarrier->handle($request->validated());

        $message = $carrier->wasRecentlyCreated
            ? __('carriers.messages.created')
            : __('carriers.messages.reactivated');

        return redirect()->route('carriers.index')->with('status', $message);
    }

    public function edit(Carrier $carrier): View
    {
        return view('carriers.edit', ['carrier' => $carrier]);
    }

    public function update(UpdateCarrierPanelRequest $request, Carrier $carrier, UpdateCarrier $updateCarrier): RedirectResponse
    {
        $updateCarrier->handle($carrier, $request->validated());

        return redirect()->route('carriers.index')->with('status', __('carriers.messages.updated'));
    }

    public function destroy(Carrier $carrier, DeleteCarrier $deleteCarrier): RedirectResponse
    {
        $deleteCarrier->handle($carrier);

        return redirect()->route('carriers.index')->with('status', __('carriers.messages.deleted'));
    }
}
