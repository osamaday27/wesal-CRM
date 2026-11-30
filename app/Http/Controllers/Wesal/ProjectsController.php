<?php

namespace App\Http\Controllers\Wesal;

use App\Http\Controllers\Controller;
use App\Models\Project;

class ProjectsController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Project::class);

        return view('projects.index');
    }

    public function create()
    {
        $this->authorize('create', Project::class);

        return view('projects.create');
    }

    public function show(Project $project)
    {
        $this->authorize('view', $project);

        return view('projects.show', ['id' => $project->id]);
    }

    public function edit(Project $project)
    {
        $this->authorize('update', $project);

        return view('projects.edit', compact('project'));
    }
}
