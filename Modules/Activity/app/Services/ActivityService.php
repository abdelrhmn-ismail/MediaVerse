<?php

declare(strict_types=1);

namespace Modules\Activity\Services;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Activity\Enums\ActivityAction;
use Modules\Activity\Models\ActivityLog;
use Modules\Activity\Repositories\Contracts\ActivityRepositoryInterface;

/**
 * Records what admins change on a site, in that site's own database.
 */
class ActivityService
{
    public function __construct(protected ActivityRepositoryInterface $activity)
    {
    }

    /**
     * Log a model event. Returns null when there is nothing worth logging
     * (no admin, no site, or an update that changed only ignored attributes).
     */
    public function record(string $event, Model $subject, ?Authenticatable $admin): ?ActivityLog
    {
        if ($admin === null || ! tenancy()->initialized) {
            return null;
        }

        $changes = $event === 'updated' ? $this->changes($subject) : null;

        if ($event === 'updated' && $changes === []) {
            return null;
        }

        $action = match ($event) {
            'created' => $this->isPublished($subject) ? ActivityAction::Published : ActivityAction::Created,
            'deleted' => ActivityAction::Deleted,
            'restored' => ActivityAction::Restored,
            default => isset($changes['status']) && $this->isPublished($subject) ? ActivityAction::Published : ActivityAction::Updated,
        };

        /** @var ActivityLog $entry */
        $entry = $this->activity->create([
            'admin_user_id' => $admin->getAuthIdentifier(),
            'admin_name' => $admin->name ?? null,
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => (string) $subject->getKey(),
            'subject_label' => Str::limit($this->label($subject), 250, ''),
            'changes' => $changes ?: null,
            'created_at' => now(),
        ]);

        return $entry;
    }

    /** Deletes entries older than the retention period; returns how many. */
    public function prune(int $retentionDays): int
    {
        return $this->activity->deleteOlderThan(now()->subDays($retentionDays));
    }

    /** @return array<string, string> */
    public function adminOptions(): array
    {
        return $this->activity->adminNames()->mapWithKeys(fn (string $name) => [$name => $name])->all();
    }

    /** @return array<string, string> */
    public function subjectTypeOptions(): array
    {
        return $this->activity->subjectTypes()->mapWithKeys(fn (string $type) => [$type => Str::headline(class_basename($type))])->all();
    }

    /**
     * Changed attributes as old → new, without large or noisy fields.
     *
     * @return array<string, array{old: mixed, new: mixed}>
     */
    protected function changes(Model $subject): array
    {
        $ignored = config('activity.ignored_attributes', []);
        $changes = [];

        foreach ($subject->getChanges() as $attribute => $new) {
            if (in_array($attribute, $ignored, true)) {
                continue;
            }

            $changes[$attribute] = [
                'old' => $this->scalar($subject->getOriginal($attribute)),
                'new' => $this->scalar($subject->getAttribute($attribute)),
            ];
        }

        return $changes;
    }

    protected function scalar(mixed $value): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d H:i'),
            is_array($value) => json_encode($value),
            is_string($value) => Str::limit($value, 200),
            default => $value,
        };
    }

    protected function isPublished(Model $subject): bool
    {
        $status = $subject->getAttribute('status');

        return ($status instanceof BackedEnum ? $status->value : $status) === 'published';
    }

    protected function label(Model $subject): string
    {
        foreach (['title', 'name', 'group'] as $attribute) {
            if (filled($subject->getAttribute($attribute))) {
                return (string) $subject->getAttribute($attribute);
            }
        }

        return '#'.$subject->getKey();
    }
}
