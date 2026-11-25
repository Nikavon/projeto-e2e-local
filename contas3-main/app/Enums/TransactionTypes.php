<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionTypes: string
{
    case BANK_TRANSFER_RECEIVED = 'bank_transfer_received';
    case BANK_TRANSFER_SENT = 'bank_transfer_sent';
    case CREDIT_CARD_PAYMENT = 'credit_card_payment';
    case DEBIT_CARD_PAYMENT = 'debit_card_payment';
    case PIX_RECEIVED = 'pix_received';
    case PIX_SENT = 'pix_sent';
}
