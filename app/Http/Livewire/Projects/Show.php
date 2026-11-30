<?php

namespace App\Http\Livewire\Projects;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Project;
use Livewire\Component;

class Show extends Component
{
    use InteractsWithServices;

    public Project $project;

    public function mount($id): void
    {
        $this->project = Project::with(['client', 'country'])->findOrFail($id);
        $this->authorize('view', $this->project);
    }

    public function render()
    {
        return view('livewire.projects.show', ['project' => $this->project])
            ->extends('layouts.master')->section('content');
    }
}
