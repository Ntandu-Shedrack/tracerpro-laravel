<?php

namespace App\Observers;

use App\Models\Activity;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ProjectActivityObserver
{
    /**
     * Handle the Model "created" event.
     */
    public function created(Model $model): void
    {
        $this->logActivity($model, 'created');
    }

    /**
     * Handle the Model "updated" event.
     */
    public function updated(Model $model): void
    {
        $dirty = $model->getDirty();
        $before = [];
        $after = [];

        foreach ($dirty as $key => $newValue) {
            if (in_array($key, ['created_at', 'updated_at', 'id'])) {
                continue;
            }

            $beforeVal = $model->getOriginal($key);
            $afterVal = $newValue;

            if (is_array($beforeVal)) {
                $beforeVal = json_encode($beforeVal);
            }

            if (is_array($afterVal)) {
                $afterVal = json_encode($afterVal);
            }

            $before[$key] = $beforeVal;
            $after[$key] = $afterVal;
        }

        if (! empty($before) || ! empty($after)) {
            $this->logActivity($model, 'updated', [
                'before' => $before,
                'after' => $after,
            ]);
        }
    }

    /**
     * Handle the Model "deleted" event.
     */
    public function deleted(Model $model): void
    {
        if ($model instanceof Project) {
            return;
        }

        $this->logActivity($model, 'deleted');
    }

    /**
     * Log the activity to the database.
     *
     * @param  array{before?: array<string, mixed>, after?: array<string, mixed>}|null  $changes
     */
    protected function logActivity(Model $model, string $action, ?array $changes = null): void
    {
        $projectId = null;
        $entityType = '';

        if ($model instanceof Project) {
            $projectId = $model->id;
            $entityType = 'project';
        } elseif ($model instanceof Category) {
            $projectId = $model->project_id;
            $entityType = 'category';
        } elseif ($model instanceof Asset) {
            $projectId = $model->project_id;
            $entityType = 'asset';
        }

        if (! $projectId) {
            return;
        }

        $userId = auth()->id();

        if (! $userId) {
            if ($model instanceof Project) {
                $userId = $model->organization?->users()->first()?->id;
            } else {
                $userId = $model->project?->organization?->users()->first()?->id;
            }
            $userId = $userId ?? User::first()?->id;
        }

        if (! $userId) {
            return;
        }

        Activity::create([
            'project_id' => $projectId,
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => (string) $model->id,
            'entity_name' => $model instanceof Asset ? $model->barcode : $model->name,
            'action' => $action,
            'changes' => $changes,
        ]);
    }
}
