<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Models\Concerns\HasPosition;
use Database\Factories\QuestionFactory;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Normalizer;

/**
 * A practice question. The content is HTML from the rich editor. For a choice question "answers" holds every option; for a fill question it holds every accepted
 * spelling, all marked as correct. An option can have a picture: "image" is a path on the public disk or a link.
 *
 * @property list<array{text: string, is_correct: bool, image?: string}> $answers
 */
#[Fillable(['lesson_id', 'type', 'content', 'answers', 'explanation', 'position'])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory, HasPosition;

    /**
     * Marks the place in the content of a fill question where the answer goes.
     */
    public const BLANK = '___';

    /**
     * Finds the blank in rendered HTML, but not inside a tag, such as in the name of an image.
     */
    private const BLANK_PATTERN = '/'.self::BLANK.'(?![^<>]*>)/';

    public const MIN_OPTIONS = 2;

    public const MAX_OPTIONS = 6;

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * Turn plain text into content as the rich editor stores it.
     */
    public static function contentFromText(string $text): string
    {
        return '<p>'.e($text).'</p>';
    }

    /**
     * @param  string|array<string, mixed>|null  $content  HTML, or the document that the rich editor works with
     */
    public static function countBlanks(string|array|null $content): int
    {
        return preg_match_all(self::BLANK_PATTERN, self::renderer($content)->toHtml());
    }

    /**
     * Say what is wrong with a set of answers, or return null when it is usable.
     *
     * @param  list<array{text: string, is_correct: bool}>  $answers
     */
    public static function answersError(QuestionType $type, array $answers): ?string
    {
        $texts = array_column($answers, 'text');

        if ($texts === [] || in_array('', $texts, true)) {
            return 'chưa có đáp án';
        }

        if ($type === QuestionType::Fill) {
            return null;
        }

        return match (true) {
            count($texts) < self::MIN_OPTIONS || count($texts) > self::MAX_OPTIONS => 'cần từ '.self::MIN_OPTIONS.' đến '.self::MAX_OPTIONS.' lựa chọn',
            count(array_unique($texts)) !== count($texts) => 'có lựa chọn bị trùng',
            count(array_filter(array_column($answers, 'is_correct'))) !== 1 => 'cần đánh dấu đúng một đáp án đúng',
            default => null,
        };
    }

    /**
     * An option that is only a picture is named after its letter, so that it can be chosen, graded and told to the
     * student like any other. The name follows the option when the options move.
     *
     * @param  list<array{text: string, is_correct: bool, image?: string}>  $options
     * @return list<array{text: string, is_correct: bool, image?: string}>
     */
    public static function labelPictureOptions(array $options): array
    {
        foreach ($options as $index => $option) {
            if (isset($option['image']) && preg_match('/^(Hình [A-Z])?$/u', $option['text']) === 1) {
                $options[$index]['text'] = self::pictureLabel($index);
            }
        }

        return $options;
    }

    public static function pictureLabel(int $index): string
    {
        return 'Hình '.chr(ord('A') + $index);
    }

    public static function imageUrl(string $image): string
    {
        return Str::isUrl($image, ['http', 'https']) ? $image : Storage::disk('public')->url($image);
    }

    /**
     * Get the texts of the correct answers. The first one is the answer to show to students.
     *
     * @return list<string>
     */
    public function correctAnswers(): array
    {
        return array_values(array_column(
            array_filter($this->answers, fn (array $answer): bool => $answer['is_correct']),
            'text',
        ));
    }

    /**
     * Get the content as sanitized HTML.
     */
    public function renderedContent(): string
    {
        return self::renderer($this->content)->toHtml();
    }

    /**
     * Get the links of the pictures in the content.
     *
     * @return list<string>
     */
    public function contentImageUrls(): array
    {
        preg_match_all('/<img\b[^>]*?\ssrc="([^"]+)"/', $this->renderedContent(), $matches);

        return array_map(fn (string $url): string => html_entity_decode($url, ENT_QUOTES | ENT_HTML5), $matches[1]);
    }

    /**
     * Get the links of the pictures of the options, in the order of the options.
     *
     * @return list<string>
     */
    public function optionImageUrls(): array
    {
        return array_map(self::imageUrl(...), array_values(array_filter(array_column($this->answers, 'image'))));
    }

    /**
     * Get the content as one line of text, for places that cannot show images.
     */
    public function summary(): string
    {
        $image = str_contains($this->content, '<img') ? ' [Hình]' : '';

        return trim($this->plainText().$image);
    }

    private function plainText(): string
    {
        return Str::squish(html_entity_decode(self::renderer($this->content)->toText(), ENT_QUOTES | ENT_HTML5));
    }

    /**
     * @param  string|array<string, mixed>|null  $content
     */
    private static function renderer(string|array|null $content): RichContentRenderer
    {
        return RichContentRenderer::make($content)->fileAttachmentsDisk('public');
    }

    /**
     * Get what a student may see before answering: the question without its correct answers. The place for the answer
     * is marked with an empty data-blank element, which cannot come from the editor because the sanitizer removes it.
     *
     * @return array{id: int, type: string, content: string, isMath: bool, isNumeric: bool, options: list<string>, optionImages: list<string|null>}
     */
    public function toStudentArray(): array
    {
        $isFill = $this->type === QuestionType::Fill;
        $content = $this->renderedContent();

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'content' => $isFill ? preg_replace(self::BLANK_PATTERN, '<span data-blank></span>', $content, 1) : $content,
            'isMath' => preg_match('/\\p{L}{2}/u', $this->plainText()) !== 1,
            'isNumeric' => $isFill && ctype_digit($this->correctAnswers()[0]),
            'options' => $isFill ? [] : array_column($this->answers, 'text'),
            'optionImages' => $isFill ? [] : array_map(
                fn (array $answer): ?string => isset($answer['image']) ? self::imageUrl($answer['image']) : null,
                $this->answers,
            ),
        ];
    }

    /**
     * Check a student's answer. Letter case and extra spaces do not matter when the answer is typed in.
     */
    public function isCorrect(string $answer): bool
    {
        if ($this->type === QuestionType::Choice) {
            return in_array($answer, $this->correctAnswers(), true);
        }

        return in_array($this->normalize($answer), array_map($this->normalize(...), $this->correctAnswers()), true);
    }

    /**
     * Vietnamese letters can be typed as one character or as a letter plus accents, so both are brought to one form.
     */
    private function normalize(string $text): string
    {
        return Str::lower(Str::squish(Normalizer::normalize($text) ?: $text));
    }

    protected function positionGroupColumn(): string
    {
        return 'lesson_id';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'answers' => 'array',
            'position' => 'integer',
        ];
    }
}
