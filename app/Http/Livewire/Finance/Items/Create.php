<?php

namespace App\Http\Livewire\Finance\Items;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\ItemRequest;
use App\Models\Item;
use App\Services\ItemService;
use Livewire\Component;

class Create extends Component
{
    use InteractsWithServices;

    public $name, $type, $status = 'active';

    protected function rules(): array
    {
        return ItemRequest::ruleset();
    }

    protected function messages(): array
    {
        return ItemRequest::messageset();
    }

    public function save(ItemService $service): void
    {
        $this->authorize('create', Item::class);
        $service->create($this->validate());

        $this->reset(['name', 'type']);
        $this->status = 'active';

        session()->flash('success', 'تم حفظ البند بنجاح');
        $this->emit('itemAdded');
    }

    public function render()
    {
        return view('livewire.finance.items.create');
    }
}
