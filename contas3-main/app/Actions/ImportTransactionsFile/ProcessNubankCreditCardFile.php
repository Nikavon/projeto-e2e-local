<?php

declare(strict_types=1);

namespace App\Actions\ImportTransactionsFile;

use App\Concerns\TransactionsUtils;
use App\Contracts\ProcessNubankCreditCardFiles;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Transaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Override;

class ProcessNubankCreditCardFile extends CsvStrategy implements ProcessNubankCreditCardFiles
{
    use TransactionsUtils;

    #[Override]
    public function processNubankCreditCardFile(UploadedFile $file): Collection
    {
        return $this->processFile($file);
    }

    #[Override]
    protected function expectedHeaders(): array
    {
        return ['date', 'title', 'amount'];
    }

    #[Override]
    protected function createTransactionFromRow(array $row): Transaction
    {
        $payment_date = $this->preparePaymentDate($row[0]);
        $import_hash = $this->generateImportHash($row);
        $type = $this->prepareType($this->detectTypeFromTitle($row[1]));
        $amount = $this->convertAmountBasedOnType($this->formatAmount($row[2]), $type);
        $status = TransactionStatuses::PENDING->value;
        $description = $row[1];

        return new Transaction([
            'payment_date' => $payment_date,
            'amount' => $amount,
            'description' => $description,
            'type' => $type,
            'import_hash' => $import_hash,
            'status' => $status,
        ]);
    }

    private function generateImportHash(array $row): string
    {
        return hash('sha256', implode('|', $row));
    }

    private function formatAmount(string $amount): float
    {
        $amount = str_replace(['.', ','], ['', '.'], $amount);
        $amount = str_replace('- ', '-', $amount);

        return floatval($amount);
    }

    private function detectTypeFromTitle(string $title): string
    {
        if (str_starts_with($title, 'Pagamento recebido')) {
            return TransactionTypes::BANK_TRANSFER_RECEIVED->value;
        }

        return TransactionTypes::CREDIT_CARD_PAYMENT->value;
    }
}
