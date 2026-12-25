<?php

namespace App\Models;

use App\Models\Concerns\HasPosition;
use Database\Factories\LessonFactory;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['unit_id', 'title', 'content', 'standard_seconds', 'position', 'is_published'])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory, HasPosition;

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    /**
     * @return HasMany<PracticeAttempt, $this>
     */
    public function practiceAttempts(): HasMany
    {
        return $this->hasMany(PracticeAttempt::class);
    }

    /**
     * @return HasMany<LessonProgress, $this>
     */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /**
     * Get the content as sanitized HTML, or null when nothing has been written yet.
     */
    public function renderedContent(): ?string
    {
        if (blank($this->content)) {
            return null;
        }

        $html = RichContentRenderer::make($this->content)
            ->fileAttachmentsDisk('public')
            ->toHtml();

        return blank(strip_tags($html, '<img>')) ? null : $html;
    }

    /**
     * @param  Builder<Lesson>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    protected function positionGroupColumn(): string
    {
        return 'unit_id';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'standard_seconds' => 'integer',
            'position' => 'integer',
            'is_published' => 'boolean',
        ];
    }
}
