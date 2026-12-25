<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum QuestionType: string implements HasLabel
{
    case Choice = 'choice';
    case Fill = 'fill';

    public function getLabel(): string
    {
        return match ($this) {
            self::Choice => 'Chọn đáp án',
            self::Fill => 'Điền từ',
        };
    }
}
