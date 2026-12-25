<?php

namespace App\Filament\Resources\Lessons\Actions;

use App\Filament\Resources\Lessons\Imports\QuestionImage;
use App\Filament\Resources\Lessons\Imports\QuestionJsonParser;
use App\Models\Lesson;
use App\Models\Question;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-import-type ImportedQuestion from QuestionJsonParser
 */
class ImportQuestionsAction
{
    private const MAX_ERRORS_SHOWN = 5;

    /**
     * Shown under the text box, with one question of each kind and each way of adding a picture.
     */
    public const SAMPLE_JSON = <<<'JSON'
    [
      {
        "type": "fill",
        "question": "8 × 3 = ___",
        "answers": ["24", "hai mươi tư"],
        "explanation": "8 + 8 + 8 = 24"
      },
      {
        "type": "choice",
        "question": "Hình nào là hình vuông?",
        "options": [
          { "svg": "<svg viewBox='0 0 100 100'><circle cx='50' cy='50' r='40'/></svg>" },
          { "svg": "<svg viewBox='0 0 100 100'><rect x='10' y='10' width='80' height='80'/></svg>", "correct": true }
        ]
      },
      {
        "type": "choice",
        "question": "Trong hình có mấy quả táo?",
        "image": "https://example.com/tao.png",
        "options": ["3", { "text": "4", "correct": true }, "5", "6"]
      }
    ]
    JSON;

    public static function make(): Action
    {
        return Action::make('importQuestions')
            ->label('Nhập hàng loạt')
            ->icon(Heroicon::OutlinedQueueList)
            ->color('gray')
            ->modalHeading('Nhập hàng loạt câu hỏi')
            ->modalSubmitActionLabel('Thêm câu hỏi')
            ->slideOver()
            ->schema([
                View::make('filament.question-import-prompt'),
                Textarea::make('json')
                    ->label('Mã JSON')
                    ->helperText('Dán mã do AI xuất ra, rồi bấm ra ngoài ô để xem trước.')
                    ->rows(14)
                    ->required()
                    ->live(onBlur: true)
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        $errors = (new QuestionJsonParser)->parse((string) $value)['errors'];

                        if ($errors !== []) {
                            $fail(self::describeErrors($errors));
                        }
                    }),
                View::make('filament.question-import-sample')
                    ->viewData(['sample' => self::SAMPLE_JSON]),
                View::make('filament.question-import-preview')
                    ->viewData(fn (Get $get): array => self::preview((string) $get('json'))),
            ])
            ->action(function (array $data, RelationManager $livewire): void {
                /** @var Lesson $lesson */
                $lesson = $livewire->getOwnerRecord();
                $questions = (new QuestionJsonParser)->parse($data['json'])['questions'];

                DB::transaction(fn () => $lesson->questions()->createMany(array_map(self::attributes(...), $questions)));

                Notification::make()
                    ->title('Đã thêm '.count($questions).' câu hỏi')
                    ->success()
                    ->send();
            });
    }

    /**
     * Save the pictures of a question and put them where a question keeps them.
     *
     * @param  ImportedQuestion  $question
     * @return array<string, mixed>
     */
    private static function attributes(array $question): array
    {
        if ($question['image'] !== null) {
            $image = QuestionImage::store($question['image']);
            $url = e(Question::imageUrl($image));
            // The editor finds its own files by data-id. A link has none.
            $id = $image === $question['image'] ? '' : ' data-id="'.e($image).'"';
            $question['content'] .= "<p><img src=\"{$url}\"{$id}></p>";
        }

        $question['answers'] = array_map(
            fn (array $answer): array => isset($answer['image']) ? [...$answer, 'image' => QuestionImage::store($answer['image'])] : $answer,
            $question['answers'],
        );
        unset($question['image']);

        return $question;
    }

    /**
     * @return array{questions: list<ImportedQuestion>, errors: string|null}
     */
    private static function preview(string $json): array
    {
        if (trim($json) === '') {
            return ['questions' => [], 'errors' => null];
        }

        ['questions' => $questions, 'errors' => $errors] = (new QuestionJsonParser)->parse($json);

        return ['questions' => $questions, 'errors' => $errors === [] ? null : self::describeErrors($errors)];
    }

    /**
     * @param  array<int, string>  $errors
     */
    private static function describeErrors(array $errors): string
    {
        if (isset($errors[0])) {
            return $errors[0];
        }

        $shown = array_slice($errors, 0, self::MAX_ERRORS_SHOWN, preserve_keys: true);
        $messages = array_map(fn (int $number, string $error): string => "Câu {$number}: {$error}.", array_keys($shown), $shown);
        $hiddenCount = count($errors) - count($shown);

        return implode(' ', $messages).($hiddenCount > 0 ? " Và {$hiddenCount} câu khác." : '');
    }
}
