<?php

namespace App\Http\Livewire\Projects;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\ProjectRequest;
use App\Models\Project;
use App\Services\ProjectService;
use Livewire\Component;

class Create extends Component
{
    use InteractsWithServices;

    public $name;
    public $description;
    public $details;
    public $status = 'new';
    public $country_id;
    public $client_id;
    public $project_type;
    public $programming_type;
    public $phase;
    public $start_date;
    public $end_date;
    public $priority = 'medium';
    public $showDeadlineAlert = false;

    protected function rules(): array
    {
        return ProjectRequest::ruleset(['strict' => true]);
    }

    protected function messages(): array
    {
        return ProjectRequest::messageset();
    }

    public function mount(): void
    {
        $this->authorize('create', Project::class);
    }

    public function save(ProjectService $service)
    {
        $this->authorize('create', Project::class);
        $data = $this->validate();

        $this->showDeadlineAlert = $service->isDeadlineNear($this->end_date);
        $service->create($data);

        session()->flash('success', '✅ تمت إضافة المشروع بنجاح');

        return redirect()->route('projects.index');
    }

    public function render()
    {
        return view('livewire.projects.create', [
            'countries' => $this->lookups()->countryOptions(),
            'clients'   => $this->lookups()->clients(),
        ])->extends('layouts.master')->section('content');
    }
}
