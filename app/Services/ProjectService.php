<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    public function create(array $data): Project
    {
        return Project::create($this->normalize($data));
    }

    public function update(Project $project, array $data): Project
    {
        $project->update($this->normalize($data));

        return $project;
    }

    public function delete(Project $project): void
    {
        if ($project->contracts()->exists()) {
            throw new BusinessRuleException('لا يمكن حذف مشروع مرتبط بعقود.');
        }

        DB::transaction(fn () => $project->delete());
    }

    /** Deadline is considered close when it falls within the next 3 days. */
    public function isDeadlineNear(?string $endDate): bool
    {
        return $endDate !== null && $endDate !== '' && now()->addDays(3)->greaterThan($endDate);
    }

    private function normalize(array $data): array
    {
        $isProgramming = ($data['project_type'] ?? null) === 'programming';
        $data['programming_type'] = $isProgramming ? ($data['programming_type'] ?? null) : null;
        $data['phase']            = $isProgramming ? ($data['phase'] ?? null) : null;

        return array_intersect_key($data, array_flip((new Project)->getFillable()));
    }
}
