<?php

namespace App\Filament\Resources\Lessons\Schemas;

use App\Enums\QuestionType;
use App\Models\Question;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class QuestionForm
{
    private const DEFAULT_OPTIONS = 4;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Radio::make('type')
                    ->label('Loại câu hỏi')
                    ->options(QuestionType::class)
                    ->default(QuestionType::Choice)
                    ->inline()
                    ->live()
                    ->afterStateUpdated(fn (Get $get, Set $set) => $set('answers', self::answerRows($get('type'), $get('answers'))))
                    ->required(),
                RichEditor::make('content')
                    ->label('Câu hỏi')
                    ->helperText(fn (Get $get): ?string => self::isFill($get('type')) ? 'Bấm nút "Chèn chỗ trống" trên thanh công cụ ở chỗ học sinh cần điền.' : null)
                    ->tools([
                        RichEditorTool::make('blank')
                            ->label('Chèn chỗ trống')
                            ->icon(Heroicon::OutlinedPencilSquare)
                            ->jsHandler("\$getEditor()?.chain().focus().insertContent('".Question::BLANK."').run()"),
                    ])
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'subscript', 'superscript'],
                        ['attachFiles', 'blank'],
                        ['undo', 'redo'],
                    ])
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsDirectory('questions')
                    ->required()
                    ->maxLength(1000)
                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        if (self::isFill($get('type')) && Question::countBlanks($value) !== 1) {
                            $fail('Câu điền từ cần đúng một chỗ trống '.Question::BLANK.'.');
                        }
                    }),
                Repeater::make('answers')
                    ->label(fn (Get $get): string => self::isFill($get('type')) ? 'Các đáp án được chấp nhận' : 'Các lựa chọn')
                    ->schema([
                        TextInput::make('text')
                            ->hiddenLabel()
                            ->placeholder('Đáp án')
                            ->maxLength(255)
                            ->suffixAction(self::markCorrectAction()),
                        Hidden::make('image'),
                        Image::make(
                            url: fn (Get $get): string => Question::imageUrl((string) $get('image')),
                            alt: 'Hình của lựa chọn',
                        )
                            ->imageHeight(96)
                            ->visible(fn (Get $get): bool => filled($get('image')) && ! self::isFill($get('../../type'))),
                        Hidden::make('is_correct')
                            ->default(fn (Get $get): bool => self::isFill($get('../../type'))),
                    ])
                    ->grid(2)
                    ->defaultItems(self::DEFAULT_OPTIONS)
                    ->maxItems(fn (Get $get): ?int => self::isFill($get('type')) ? null : Question::MAX_OPTIONS)
                    ->reorderable(false)
                    ->addActionLabel('Thêm đáp án')
                    ->helperText(fn (Get $get): string => self::isFill($get('type'))
                        ? 'Mỗi ô là một cách viết được chấp nhận.'
                        : 'Bấm dấu tick ở đáp án đúng. Ô nào để trống thì được bỏ qua.')
                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        $type = self::isFill($get('type')) ? QuestionType::Fill : QuestionType::Choice;

                        if ($error = Question::answersError($type, self::normalizeAnswers($type, $value))) {
                            $fail('Câu hỏi '.$error.'.');
                        }
                    })
                    ->mutateDehydratedStateUsing(fn (Get $get, ?array $state): array => self::normalizeAnswers(
                        self::isFill($get('type')) ? QuestionType::Fill : QuestionType::Choice,
                        $state,
                    )),
                Textarea::make('explanation')
                    ->label('Giải thích')
                    ->helperText('Hiện ra sau khi học sinh trả lời.')
                    ->rows(2)
                    ->maxLength(1000),
            ]);
    }

    private static function isFill(QuestionType|string|null $type): bool
    {
        return $type === QuestionType::Fill || $type === QuestionType::Fill->value;
    }

    /**
     * The tick next to an option. Only one option can be correct, so ticking one takes the tick off the others.
     */
    private static function markCorrectAction(): Action
    {
        return Action::make('markCorrect')
            ->label(fn (Get $get): string => $get('is_correct') ? 'Đáp án đúng' : 'Chọn làm đáp án đúng')
            ->icon(fn (Get $get): Heroicon => $get('is_correct') ? Heroicon::CheckCircle : Heroicon::OutlinedCheckCircle)
            ->color(fn (Get $get): string => $get('is_correct') ? 'success' : 'gray')
            ->visible(fn (Get $get): bool => ! self::isFill($get('../../type')))
            ->action(function (TextInput $component, Get $get, Set $set): void {
                $tickedKey = Str::of($component->getStatePath())->beforeLast('.')->afterLast('.')->toString();

                foreach (array_keys($get('../../answers')) as $key) {
                    $set("../../answers.{$key}.is_correct", (string) $key === $tickedKey);
                }
            });
    }

    /**
     * Get the rows to show for a question type: at least four options for a choice, or the accepted answers for a fill.
     *
     * @param  array<array{text?: string|null, is_correct?: bool|null, image?: string|null}>|null  $answers
     * @return array<array{text: string|null, is_correct: bool, image?: string}>
     */
    public static function answerRows(QuestionType|string|null $type, ?array $answers): array
    {
        $isFill = self::isFill($type);
        $rows = [];
        $hasCorrect = false;

        foreach ($answers ?? [] as $answer) {
            $isCorrect = (bool) ($answer['is_correct'] ?? false);

            $image = $isFill ? null : ($answer['image'] ?? null);

            if ((blank($answer['text'] ?? null) && blank($image)) || ($isFill && ! $isCorrect)) {
                continue;
            }

            $rows[(string) Str::uuid()] = [
                'text' => $answer['text'] ?? null,
                'is_correct' => $isCorrect && ($isFill || ! $hasCorrect),
                ...(filled($image) ? ['image' => $image] : []),
            ];
            $hasCorrect = $hasCorrect || $isCorrect;
        }

        while (count($rows) < ($isFill ? 1 : self::DEFAULT_OPTIONS)) {
            $rows[(string) Str::uuid()] = ['text' => null, 'is_correct' => $isFill];
        }

        return $isFill ? $rows : array_slice($rows, 0, Question::MAX_OPTIONS);
    }

    /**
     * Rows with neither a text nor a picture are left out. Pictures are only kept for the options of a choice.
     *
     * @param  array<array{text?: string|null, is_correct?: bool|null, image?: string|null}>|null  $answers
     * @return list<array{text: string, is_correct: bool, image?: string}>
     */
    private static function normalizeAnswers(QuestionType $type, ?array $answers): array
    {
        $isChoice = $type === QuestionType::Choice;
        $answers = array_filter($answers ?? [], fn (array $answer): bool => filled($answer['text'] ?? null) || ($isChoice && filled($answer['image'] ?? null)));

        return Question::labelPictureOptions(array_values(array_map(fn (array $answer): array => [
            'text' => trim((string) ($answer['text'] ?? '')),
            'is_correct' => ! $isChoice || (bool) ($answer['is_correct'] ?? false),
            ...($isChoice && filled($answer['image'] ?? null) ? ['image' => $answer['image']] : []),
        ], $answers)));
    }
}
