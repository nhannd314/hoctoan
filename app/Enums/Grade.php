<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Grade: int implements HasLabel
{
    case One = 1;
    case Two = 2;
    case Three = 3;
    case Four = 4;
    case Five = 5;

    public function getLabel(): string
    {
        return "Lớp {$this->value}";
    }
}
