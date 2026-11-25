<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Enums\AccountTypes;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Account;
use Carbon\Carbon;
use DateTimeInterface;
use Exception;

trait TransactionsUtils
{
    protected function positiveTransactionTypes(): array
    {
        return [
            TransactionTypes::BANK_TRANSFER_RECEIVED,
            TransactionTypes::PIX_RECEIVED,
        ];
    }

    protected function negativeTransactionTypes(): array
    {
        return [
            TransactionTypes::BANK_TRANSFER_SENT,
            TransactionTypes::CREDIT_CARD_PAYMENT,
            TransactionTypes::DEBIT_CARD_PAYMENT,
            TransactionTypes::PIX_SENT,
        ];
    }

    protected function convertAmountBasedOnType(float $amount, mixed $type): float
    {
        if (in_array(TransactionTypes::from($this->prepareType($type)), $this->positiveTransactionTypes())) {
            return abs($amount);
        }

        return -abs($amount);
    }

    protected function getStatusBasedOnType(mixed $type): string
    {
        if (in_array(TransactionTypes::from($this->prepareType($type)), $this->positiveTransactionTypes())) {
            return TransactionStatuses::RECEIVED->value;
        }

        return TransactionStatuses::PAID->value;
    }

    protected function getDebitDateIfNeeded(array $transaction, Account $account): ?string
    {

        if ($account->type === AccountTypes::CREDIT_CARD) {
            if (! array_key_exists('description', $transaction)) {
                throw new Exception('Description is required for credit card transactions');
            }

            if (! array_key_exists('payment_date', $transaction)) {
                throw new Exception('Payment date is required for credit card transactions');
            }

            $payment_date_as_date = Carbon::parse($this->preparePaymentDate($transaction['payment_date']));

            // If the transaction is a credit card payment, the debit date is the same as the payment date
            if (str_starts_with($transaction['description'], 'Pagamento recebido')) {
                return $payment_date_as_date->format('Y-m-d');
            }

            $closing_date = Carbon::parse("{$account->closing_date->day}-{$payment_date_as_date->month}-{$payment_date_as_date->year}");
            $due_date = Carbon::parse("{$account->due_date->day}-{$payment_date_as_date->month}-{$payment_date_as_date->year}");

            // Adjust the closing date to be earlier than the due date, if necessary
            if ($closing_date->greaterThanOrEqualTo($due_date)) {
                $closing_date->subMonth();
            }

            // Adjust the due date and closing date until they are both in the future relative to
            // the payment date
            while ($payment_date_as_date->greaterThanOrEqualTo($closing_date)) {
                $closing_date->addMonth();
                $due_date->addMonth();
            }

            // Now, because the closing date is in the future, we only need to return the due date
            return $due_date->format('Y-m-d');
        }

        return null;
    }

    protected function prepareType(mixed $type): string
    {
        if (is_string($type)) {
            return $type;
        }

        if ($type instanceof TransactionTypes) {
            return $type->value;
        }

        throw new Exception('Invalid transaction type');
    }

    protected function prepareStatus(mixed $status): string
    {
        if (is_string($status)) {
            return $status;
        }

        if ($status instanceof TransactionStatuses) {
            return $status->value;
        }

        throw new Exception('Invalid transaction status');
    }

    protected function preparePaymentDate(mixed $payment_date): string
    {
        if ($payment_date instanceof DateTimeInterface) {
            return $payment_date->format('Y-m-d');
        }

        if (is_string($payment_date)) {
            return $payment_date;
        }

        throw new Exception('Invalid payment date');
    }

    protected function prepareDebitDate(mixed $debit_date): ?string
    {
        if ($debit_date === null) {
            return null;
        }

        if ($debit_date instanceof DateTimeInterface) {
            return $debit_date->format('Y-m-d');
        }

        if (is_string($debit_date)) {
            return $debit_date;
        }

        throw new Exception('Invalid debit date');
    }
}
