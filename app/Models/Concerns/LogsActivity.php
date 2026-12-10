<?php

namespace App\Models\Concerns;

use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Journalise creations, modifications et suppressions faites par un
 * utilisateur connecte (actions de l'admin). Seuls les NOMS des champs
 * modifies sont conserves, jamais les valeurs (cles, mots de passe...).
 */
trait LogsActivity
{
    protected static function bootLogsActivity(): void
    {
        static::created(fn (Model $model) => $model->recordActivity('created'));
        static::updated(fn (Model $model) => $model->recordActivity('updated'));
        static::deleted(fn (Model $model) => $model->recordActivity('deleted'));
    }

    public function activityLabel(): string
    {
        // Valeurs brutes : certains modeles ont une methode du meme nom (ex. NavigationItem::label()).
        $attributes = $this->getAttributes();
        foreach (['title', 'name', 'label', 'label_fr', 'key', 'from_path', 'email', 'original_name', 'path', 'slug', 'role'] as $attribute) {
            $value = $attributes[$attribute] ?? null;
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return '#' . $this->getKey();
    }

    public function activityTypeLabel(): string
    {
        return property_exists($this, 'activityType') ? $this->activityType : class_basename($this);
    }

    protected function activityIgnoredAttributes(): array
    {
        return ['updated_at', 'created_at', 'remember_token', 'last_login_at', 'two_factor_last_step', 'hits', 'last_hit_at', 'updated_by_id'];
    }

    protected function recordActivity(string $event): void
    {
        if (! auth()->check()) {
            return;
        }

        $properties = [];
        if ($event === 'updated') {
            $changed = array_values(array_diff(array_keys($this->getChanges()), $this->activityIgnoredAttributes()));
            if ($changed === []) {
                return;
            }
            $properties['champs'] = $changed;
        }

        $verb = ['created' => 'créé', 'updated' => 'modifié', 'deleted' => 'supprimé'][$event];

        ActivityLogger::log($event, $this->activityTypeLabel() . ' « ' . $this->activityLabel() . ' » ' . $verb, $this, $properties);
    }
}
