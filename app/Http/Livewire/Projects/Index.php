<?php

namespace App\Http\Livewire\Projects;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Project;
use App\Services\ProjectService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $confirmingDelete = false;
    public $projectToDelete = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Project::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function confirmDelete($id): void
    {
        $this->authorize('delete', Project::class);
        $this->projectToDelete  = (int) $id;
        $this->confirmingDelete = true;
        $this->dispatchBrowserEvent('open-delete-modal');
    }

    public function delete(ProjectService $service): void
    {
        if (! $this->projectToDelete) {
            return;
        }

        $project = Project::find($this->projectToDelete);
        if ($project) {
            $this->authorize('delete', $project);
            $this->attempt(function () use ($service, $project) {
                $service->delete($project);
                session()->flash('success', '✅ تم حذف المشروع بنجاح');
            });
        } else {
            session()->flash('error', '⚠️ لم يتم العثور على المشروع.');
        }

        $this->confirmingDelete = false;
        $this->projectToDelete  = null;
        $this->dispatchBrowserEvent('close-delete-modal');
        $this->resetPage();
    }

    public function render()
    {
        $projects = Project::with(['client:id,name', 'country:id,name'])
            ->when(trim($this->search) !== '', function ($query) {
                $search = '%' . trim($this->search) . '%';
                $query->where(fn ($q) => $q->where('name', 'like', $search)->orWhere('description', 'like', $search));
            })
            ->latest()
            ->paginate(10);

        return view('livewire.projects.index', compact('projects'));
    }
}
