<?php

namespace App\Http\Livewire\Finance\Items;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\ItemRequest;
use App\Models\Item;
use App\Services\ItemService;
use Livewire\Component;

class Edit extends Component
{
    use InteractsWithServices;

    public $item_id;
    public $name;
    public $type;
    public $status;

    protected function rules(): array
    {
        return ItemRequest::ruleset();
    }

    protected function messages(): array
    {
        return ItemRequest::messageset();
    }

    public function mount($id): void
    {
        $item = Item::findOrFail($id);
        $this->authorize('update', $item);

        $this->item_id = $item->id;
        $this->fill($item->only(['name', 'type', 'status']));
    }

    public function update(ItemService $service)
    {
        $item = Item::findOrFail($this->item_id);
        $this->authorize('update', $item);

        $service->update($item, $this->validate());

        session()->flash('success', 'تم تعديل البند بنجاح ✅');

        return redirect()->route('finance.items.index');
    }

    public function render()
    {
        return view('livewire.finance.items.edit')->layout('layouts.app');
    }
}
