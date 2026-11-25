<?php

declare(strict_types=1);

namespace App\Enums;

enum Banks: string
{
    case BANCO_DO_BRASIL = 'banco_do_brasil';
    case CAIXA = 'caixa';
    case NUBANK = 'nubank';
}
