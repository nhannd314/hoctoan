<?php

namespace App\Models;

use Database\Factories\PracticeAnswerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['practice_attempt_id', 'question_id', 'answer', 'is_correct'])]
class PracticeAnswer extends Model
{
    /** @use HasFactory<PracticeAnswerFactory> */
    use HasFactory;

    public const CREATED_AT = 'answered_at';

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<PracticeAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(PracticeAttempt::class, 'practice_attempt_id');
    }

    /**
     * Get the question, which is null once an admin has deleted it.
     *
     * @return BelongsTo<Question, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
        ];
    }
}
