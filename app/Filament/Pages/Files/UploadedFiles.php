<?php

namespace App\Filament\Pages\Files;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * The files on the public disk, each with the places that use it.
 *
 * @phpstan-type UploadedFileRecord array{path: string, name: string, folder: string, url: string, size: int, modified_at: int, usages: list<string>}
 */
class UploadedFiles
{
    /**
     * @return Collection<string, UploadedFileRecord> keyed by path, newest first
     */
    public static function all(): Collection
    {
        $disk = Storage::disk('public');
        $sources = self::sources();

        return collect($disk->allFiles())
            ->reject(fn (string $path): bool => str_starts_with(basename($path), '.'))
            ->mapWithKeys(fn (string $path): array => [$path => [
                'path' => $path,
                'name' => basename($path),
                'folder' => str_contains($path, '/') ? dirname($path) : '',
                'url' => $disk->url($path),
                'size' => $disk->size($path),
                'modified_at' => $disk->lastModified($path),
                'usages' => self::usages(basename($path), $sources),
            ]])
            ->sortByDesc('modified_at');
    }

    /**
     * Every stored value that can point to a file, with the name of the place to show to the admin. Files are matched
     * by their name alone, because a path is written differently in HTML, in JSON and in a link.
     *
     * @return list<array{label: string, value: string}>
     */
    private static function sources(): array
    {
        return [
            ...Course::query()->whereNotNull('thumbnail')->get(['title', 'thumbnail'])
                ->map(fn (Course $course): array => ['label' => "Khóa học: {$course->title}", 'value' => $course->thumbnail]),
            ...User::query()->whereNotNull('avatar')->get(['name', 'avatar'])
                ->map(fn (User $user): array => ['label' => "Người dùng: {$user->name}", 'value' => $user->avatar]),
            ...Lesson::query()->whereNotNull('content')->get(['title', 'content'])
                ->map(fn (Lesson $lesson): array => ['label' => "Bài học: {$lesson->title}", 'value' => (string) $lesson->getRawOriginal('content')]),
            ...Question::query()->with('lesson:id,title')->get(['lesson_id', 'content', 'answers'])
                ->map(fn (Question $question): array => [
                    'label' => "Câu hỏi của bài: {$question->lesson->title}",
                    'value' => $question->content.$question->getRawOriginal('answers'),
                ]),
        ];
    }

    /**
     * @param  list<array{label: string, value: string}>  $sources
     * @return list<string>
     */
    private static function usages(string $name, array $sources): array
    {
        $using = array_filter($sources, fn (array $source): bool => str_contains($source['value'], $name));

        return array_values(array_unique(array_column($using, 'label')));
    }
}
