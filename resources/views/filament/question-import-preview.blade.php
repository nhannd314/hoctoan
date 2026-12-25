{{-- The admin theme has no utility classes of its own, so the styles are written out. Pictures get a white background to stay visible in dark mode. --}}
<div>
    @if ($errors)
        <p role="alert" style="color: #dc2626; margin-bottom: 8px">{{ $errors }}</p>
    @endif

    @if ($questions !== [])
        <p style="font-weight: 600">Xem trước {{ count($questions) }} câu</p>
        <ol>
            @foreach ($questions as $question)
                <li style="border-top: 1px solid #9ca3af; padding: 12px 0; overflow-wrap: anywhere">
                    <div style="font-weight: 600">{{ $loop->iteration }}. {!! $question['content'] !!}</div>
                    @if ($question['image'])
                        <img src="{{ \App\Filament\Resources\Lessons\Imports\QuestionImage::previewUrl($question['image']) }}" alt="Hình của câu hỏi" style="max-width: 100%; max-height: 200px; background: white">
                    @endif
                    <ul style="display: flex; flex-wrap: wrap; gap: 12px; margin-top: 4px">
                        @foreach ($question['answers'] as $answer)
                            <li>
                                {{ $answer['is_correct'] ? '✓' : '•' }} {{ $answer['text'] }}
                                @isset($answer['image'])
                                    <img src="{{ \App\Filament\Resources\Lessons\Imports\QuestionImage::previewUrl($answer['image']) }}" alt="Hình của lựa chọn" style="max-width: 160px; max-height: 96px; background: white">
                                @endisset
                            </li>
                        @endforeach
                    </ul>
                    @if ($question['explanation'])
                        <p style="opacity: 0.7">{{ $question['explanation'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</div>
