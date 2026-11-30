<?php

namespace App\Http\Livewire\Finance\Items;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\ItemRequest;
use App\Models\Item;
use App\Services\ItemService;
use Livewire\Component;
use Livewire\WithPagination;

class Manage extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $name, $type, $status = 'active', $search = '';
    public $updateMode = false, $itemId;
    public $itemToDelete = null;

    protected function rules(): array
    {
        return ItemRequest::ruleset();
    }

    protected function messages(): array
    {
        return ItemRequest::messageset();
    }

    public function mount(): void
    {
        $this->authorize('viewAny', Item::class);
    }

    public function save(ItemService $service): void
    {
        $this->authorize('create', Item::class);
        $service->create($this->validate());

        session()->flash('message', 'تم إضافة البند بنجاح!');
        $this->resetForm();
    }

    public function edit($id): void
    {
        $item = Item::findOrFail($id);
        $this->authorize('update', $item);

        $this->itemId     = $item->id;
        $this->name       = $item->name;
        $this->type       = $item->type;
        $this->status     = $item->status;
        $this->updateMode = true;
    }

    public function update(ItemService $service): void
    {
        $item = Item::findOrFail($this->itemId);
        $this->authorize('update', $item);

        $service->update($item, $this->validate());

        session()->flash('message', 'تم تحديث البند بنجاح!');
        $this->resetForm();
    }

    public function cancelUpdate(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'type', 'status', 'updateMode', 'itemId']);
        $this->status = 'active';
        $this->resetValidation();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function confirmDelete($id): void
    {
        $this->authorize('delete', Item::class);
        $this->itemToDelete = (int) $id;
        $this->dispatchBrowserEvent('showDeleteModal');
    }

    public function deleteConfirmed(ItemService $service): void
    {
        $item = $this->itemToDelete ? Item::find($this->itemToDelete) : null;

        if ($item) {
            $this->authorize('delete', $item);
            $this->attempt(function () use ($service, $item) {
                $service->delete($item);
                session()->flash('message', '✅ تم حذف البند بنجاح.');
            });
        }

        $this->itemToDelete = null;
        $this->dispatchBrowserEvent('hideDeleteModal');
    }

    public function render()
    {
        $items = Item::query()
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%' . trim($this->search) . '%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $s)->orWhere('type', 'like', $s));
            })
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.finance.items.manage', compact('items'));
    }
}
