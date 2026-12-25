<?php

namespace App\Models\Concerns;

trait HasPosition
{
    /**
     * Append new records to the end of their group when no position is given.
     */
    protected static function bootHasPosition(): void
    {
        static::creating(function (self $model): void {
            if ($model->position !== null) {
                return;
            }

            $groupColumn = $model->positionGroupColumn();

            $model->position = 1 + (int) static::query()
                ->when($groupColumn, fn ($query) => $query->where($groupColumn, $model->getAttribute($groupColumn)))
                ->max('position');
        });
    }

    /**
     * Get the column that records must share to be ordered together.
     */
    protected function positionGroupColumn(): ?string
    {
        return null;
    }
}
