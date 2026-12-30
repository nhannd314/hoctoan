<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Grade;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

/**
 * The role is deliberately not fillable, so that request data can never grant admin access.
 */
#[Fillable(['name', 'email', 'password', 'phone', 'parent_name', 'avatar', 'grade'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const PHONE_PATTERN = '/^\+?[0-9][0-9 .()-]{7,}$/';

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => UserRole::User->value,
    ];

    /**
     * @return HasMany<LessonProgress, $this>
     */
    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    /**
     * @return HasMany<PracticeAttempt, $this>
     */
    public function practiceAttempts(): HasMany
    {
        return $this->hasMany(PracticeAttempt::class);
    }

    /**
     * Get the student's progress in the given lessons, keyed by lesson id.
     *
     * @param  Collection<int, Lesson>  $lessons
     * @return EloquentCollection<int, LessonProgress>
     */
    public function progressIn(Collection $lessons): EloquentCollection
    {
        return $this->lessonProgress()
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->get()
            ->keyBy('lesson_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin();
    }

    /**
     * Write a phone number the one way it is stored, so that "+84 912 345 678" and "0912.345.678" are the same number.
     */
    public static function normalizePhone(string $phone): string
    {
        return preg_replace(['/[\s.()\/-]+/', '/^\+840?/'], ['', '0'], $phone);
    }

    /**
     * An empty number is stored as null, because the column is unique.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => self::normalizePhone($value ?? '') ?: null);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'grade' => Grade::class,
        ];
    }
}
