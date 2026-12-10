<?php

namespace App\Services;

use App\Models\ProjectStage;
use App\Models\StageTemplate;
use App\Support\PmoConstants;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class StageTemplateService
{
    /**
     * @return list<string>
     */
    public function defaultCompletionCriteria(): array
    {
        return ['All phase tasks marked completed', 'Stage progress at 100%', 'No documented blockers'];
    }

    /**
     * @return list<string>
     */
    public function defaultWatchRisks(): array
    {
        return ['Unknown dependencies', 'Resource availability'];
    }

    public function validateTemplateSet(?Collection $templates = null): void
    {
        $templates = ($templates ?? StageTemplate::where('is_active', true)->orderBy('sort_order')->get())
            ->filter(fn (StageTemplate $t) => $t->is_active);

        if ($templates->isEmpty()) {
            throw ValidationException::withMessages([
                'stages' => 'At least one active project stage template is required.',
            ]);
        }

        $percents = $templates->pluck('progress_percent')->map(fn ($p) => (int) $p)->all();
        foreach ($percents as $p) {
            if ($p < 0 || $p > 100) {
                throw ValidationException::withMessages([
                    'progress_percent' => 'Each stage progress must be between 0 and 100.',
                ]);
            }
        }

        $maxOrder = (int) $templates->max('sort_order');
        $terminal = $templates->first(fn (StageTemplate $t) => $t->is_terminal || (int) $t->sort_order === $maxOrder);
        if ($terminal && (int) $terminal->progress_percent !== 100) {
            throw ValidationException::withMessages([
                'progress_percent' => 'The final stage must be configured at 100% progress.',
            ]);
        }

        foreach ($templates as $template) {
            $status = (string) $template->mapped_project_status;
            if (! in_array($status, PmoConstants::PROJECT_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'mapped_project_status' => "Invalid project status mapping: {$status}.",
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): StageTemplate
    {
        $data = $this->normalizeInput($data);
        $template = StageTemplate::create($data);
        $this->validateTemplateSet();

        return $template;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(StageTemplate $template, array $data): StageTemplate
    {
        $data = $this->normalizeInput($data, $template);
        $template->update($data);
        $this->validateTemplateSet();

        return $template->fresh();
    }

    public function deactivate(StageTemplate $template): void
    {
        $inUse = ProjectStage::where('stage_template_id', $template->id)->exists();
        if ($inUse) {
            $template->update(['is_active' => false]);

            return;
        }

        $activeCount = StageTemplate::where('is_active', true)->where('id', '!=', $template->id)->count();
        if ($activeCount < 1) {
            throw ValidationException::withMessages([
                'stage' => 'Cannot remove the last active stage template.',
            ]);
        }

        $template->delete();
    }

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorder(array $orderedIds): void
    {
        foreach ($orderedIds as $index => $id) {
            StageTemplate::where('id', $id)->update(['sort_order' => $index + 1]);
        }
        $this->validateTemplateSet();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalizeInput(array $data, ?StageTemplate $existing = null): array
    {
        if (isset($data['progress_percent'])) {
            $data['progress_percent'] = max(0, min(100, (int) $data['progress_percent']));
        }
        if (isset($data['mapped_project_status']) && $data['mapped_project_status'] === 'Complete') {
            $data['mapped_project_status'] = 'Completed';
        }
        if (array_key_exists('completion_criteria', $data) && is_string($data['completion_criteria'])) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['completion_criteria']))));
            $data['completion_criteria'] = $lines ?: null;
        }
        if (array_key_exists('watch_risks', $data) && is_string($data['watch_risks'])) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['watch_risks']))));
            $data['watch_risks'] = $lines ?: null;
        }
        if (! isset($data['completion_criteria']) && ! $existing) {
            $data['completion_criteria'] = $this->defaultCompletionCriteria();
        }
        if (! isset($data['watch_risks']) && ! $existing) {
            $data['watch_risks'] = $this->defaultWatchRisks();
        }
        $data['is_terminal'] = (bool) ($data['is_terminal'] ?? ((int) ($data['progress_percent'] ?? $existing?->progress_percent ?? 0) === 100));

        return $data;
    }
}