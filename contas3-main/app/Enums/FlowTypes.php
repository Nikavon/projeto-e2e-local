<?php

declare(strict_types=1);

namespace App\Enums;

enum FlowTypes: string
{
    case INCOME = 'income';
    case OUTCOME = 'outcome';
}
