<?php

namespace App\Http\Livewire\Projects;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\ProjectRequest;
use App\Models\Project;
use App\Services\ProjectService;
use Livewire\Component;

class Edit extends Component
{
    use InteractsWithServices;

    public Project $project;

    public $name, $description, $status, $country_id, $project_type, $programming_type,
           $details, $client_id, $start_date, $end_date, $phase, $priority;

    public $showDeadlineAlert = false;

    protected function rules(): array
    {
        return ProjectRequest::ruleset();
    }

    protected function messages(): array
    {
        return ProjectRequest::messageset();
    }

    public function mount(Project $project, ProjectService $service): void
    {
        $this->authorize('update', $project);
        $this->project = $project;

        $this->fill($project->only([
            'name', 'description', 'status', 'country_id', 'project_type', 'programming_type',
            'details', 'client_id', 'phase', 'priority',
        ]));
        $this->start_date = $project->start_date?->format('Y-m-d');
        $this->end_date   = $project->end_date?->format('Y-m-d');

        $this->showDeadlineAlert = $service->isDeadlineNear($this->end_date);
    }

    public function update(ProjectService $service)
    {
        $this->authorize('update', $this->project);

        $service->update($this->project, $this->validate());

        session()->flash('success', 'تم تحديث المشروع بنجاح.');

        return redirect()->route('projects.index');
    }

    public function render()
    {
        return view('livewire.projects.edit', [
            'countries' => $this->lookups()->countryOptions(),
            'clients'   => $this->lookups()->clients(),
        ])->extends('layouts.master')->section('content');
    }
}
