<?php

namespace App\Filament\Resources\Lessons\Imports;

use App\Enums\QuestionType;
use App\Models\Question;
use InvalidArgumentException;
use JsonException;

/**
 * Reads a JSON list of questions, usually written by an AI:
 *
 *     {"type": "fill", "question": "2 + 2 = ___", "answers": ["4", "bốn"], "explanation": "..."}
 *     {"type": "choice", "question": "...", "svg": "<svg ...>", "options": [{"text": "3"}, {"image": "https://.../a.png", "correct": true}]}
 *
 * A question and each option can have one picture, as SVG code in "svg" or as a link in "image".
 *
 * @phpstan-type ImportedQuestion array{type: QuestionType, content: string, image: string|null, answers: list<array{text: string, is_correct: bool, image?: string}>, explanation: string|null}
 */
class QuestionJsonParser
{
    private const MAX_QUESTION_LENGTH = 1000;

    private const MAX_ANSWER_LENGTH = 255;

    /**
     * Errors are keyed by the number of the question, starting at 1. Key 0 is for text that cannot be read at all.
     *
     * @return array{questions: list<ImportedQuestion>, errors: array<int, string>}
     */
    public function parse(string $json): array
    {
        // Text copied from an AI chat often keeps the code fence around it.
        $json = preg_replace('/^\s*```\w*|```\s*$/', '', $json);

        try {
            $items = json_decode(trim($json), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            return ['questions' => [], 'errors' => [0 => "Không đọc được JSON ({$exception->getMessage()}). Trong mã SVG phải dùng nháy đơn."]];
        }

        if (! is_array($items) || ! array_is_list($items) || $items === []) {
            return ['questions' => [], 'errors' => [0 => 'JSON phải là một danh sách câu hỏi nằm trong [ ].']];
        }

        $questions = [];
        $errors = [];

        foreach ($items as $index => $item) {
            try {
                $questions[] = $this->parseQuestion($item);
            } catch (InvalidArgumentException $exception) {
                $errors[$index + 1] = $exception->getMessage();
            }
        }

        return ['questions' => $questions, 'errors' => $errors];
    }

    /**
     * @return ImportedQuestion
     */
    private function parseQuestion(mixed $item): array
    {
        if (! is_array($item)) {
            throw new InvalidArgumentException('mỗi câu phải nằm trong { }');
        }

        $type = QuestionType::tryFrom($this->text($item, 'type'))
            ?? throw new InvalidArgumentException('"type" phải là "fill" hoặc "choice"');
        $question = $this->text($item, 'question', self::MAX_QUESTION_LENGTH);

        if ($question === '') {
            throw new InvalidArgumentException('chưa có nội dung câu hỏi ("question")');
        }

        $content = Question::contentFromText($question);

        if ($type === QuestionType::Fill && Question::countBlanks($content) !== 1) {
            throw new InvalidArgumentException('câu điền từ cần đúng một chỗ trống '.Question::BLANK);
        }

        $answers = $type === QuestionType::Fill ? $this->parseAccepted($item) : $this->parseOptions($item);

        if ($error = Question::answersError($type, $answers)) {
            throw new InvalidArgumentException($error);
        }

        return [
            'type' => $type,
            'content' => $content,
            'image' => $this->parseImage($item),
            'answers' => $answers,
            'explanation' => $this->text($item, 'explanation', self::MAX_QUESTION_LENGTH) ?: null,
        ];
    }

    /**
     * @param  array<mixed>  $item
     * @return list<array{text: string, is_correct: bool}>
     */
    private function parseAccepted(array $item): array
    {
        return array_map(
            fn (mixed $answer): array => ['text' => $this->text(['answers' => $answer], 'answers', self::MAX_ANSWER_LENGTH), 'is_correct' => true],
            $this->list($item, 'answers'),
        );
    }

    /**
     * @param  array<mixed>  $item
     * @return list<array{text: string, is_correct: bool, image?: string}>
     */
    private function parseOptions(array $item): array
    {
        $options = array_map(function (mixed $option): array {
            $option = is_array($option) ? $option : ['text' => $option];
            $image = $this->parseImage($option);

            return [
                'text' => $this->text($option, 'text', self::MAX_ANSWER_LENGTH),
                'is_correct' => ($option['correct'] ?? false) === true,
                ...($image === null ? [] : ['image' => $image]),
            ];
        }, $this->list($item, 'options'));

        return Question::labelPictureOptions($options);
    }

    /**
     * @param  array<mixed>  $item
     */
    private function parseImage(array $item): ?string
    {
        $svg = $this->text($item, 'svg');
        $link = $this->text($item, 'image');

        if ($svg !== '' && $link !== '') {
            throw new InvalidArgumentException('chỉ dùng "svg" hoặc "image", không dùng cả hai');
        }

        return match (true) {
            $svg !== '' => QuestionImage::fromSvg($svg),
            $link !== '' => QuestionImage::fromLink($link),
            default => null,
        };
    }

    /**
     * @param  array<mixed>  $item
     * @return list<mixed>
     */
    private function list(array $item, string $key): array
    {
        $value = $item[$key] ?? [];

        if (! is_array($value) || ! array_is_list($value)) {
            throw new InvalidArgumentException("\"{$key}\" phải là một danh sách nằm trong [ ]");
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $item
     */
    private function text(array $item, string $key, ?int $maxLength = null): string
    {
        $value = $item[$key] ?? '';

        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            throw new InvalidArgumentException("\"{$key}\" phải là chữ hoặc số");
        }

        $text = trim((string) $value);

        if ($maxLength !== null && mb_strlen($text) > $maxLength) {
            throw new InvalidArgumentException("\"{$key}\" dài quá {$maxLength} ký tự");
        }

        return $text;
    }
}
