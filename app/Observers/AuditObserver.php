<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    private const REDACTED = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'content'];

    public function created(Model $model): void
    {
        $this->write('created', $model, null, $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $this->write('updated', $model, $model->getOriginal(), $model->getChanges());
    }

    public function deleted(Model $model): void
    {
        $this->write('deleted', $model, $model->getOriginal(), $model->getAttributes());
    }

    private function write(string $action, Model $model, ?array $before, ?array $after): void
    {
        if ($model instanceof AuditLog) {
            return;
        }
        $before ??= [];
        $after ??= [];
        foreach (self::REDACTED as $key) {
            unset($before[$key], $after[$key]);
        }
        AuditLog::create([
            'user_id' => auth()->id(), 'action' => $action, 'entity_type' => $model::class,
            'entity_id' => $model->getKey(), 'before_data' => $before, 'after_data' => $after, 'created_at' => now(),
        ]);
    }
}
