<?php

declare(strict_types=1);

namespace App\Actions\ImportTransactionsFile;

use App\Concerns\TransactionsUtils;
use App\Contracts\ProcessNubankCurrencyFiles;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use App\Models\Transaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use LogicException;
use Override;

class ProcessNubankCurrencyFile extends CsvStrategy implements ProcessNubankCurrencyFiles
{
    use TransactionsUtils;

    #[Override]
    public function processNubankCurrencyFile(UploadedFile $file): Collection
    {
        return $this->processFile($file);
    }

    #[Override]
    protected function expectedHeaders(): array
    {
        return ['Data', 'Valor', 'Identificador', 'Descrição'];
    }

    #[Override]
    protected function createTransactionFromRow(array $row): Transaction
    {
        $payment_date = $this->preparePaymentDate($this->formatPaymentDate($row[0]));
        $import_hash = $row[2];
        $type = $this->prepareType($this->detectTypeFromDescription($row[3]));
        $amount = $this->convertAmountBasedOnType($this->formatAmount($row[1]), $type);
        $status = TransactionStatuses::PENDING->value;
        $description = $this->formatDescription($row[3]);

        return new Transaction([
            'payment_date' => $payment_date,
            'amount' => $amount,
            'description' => $description,
            'type' => $type,
            'import_hash' => $import_hash,
            'status' => $status,
        ]);
    }

    private function formatPaymentDate(string $date): string
    {
        $dateTime = \DateTime::createFromFormat('d/m/Y', $date);
        if (! $dateTime) {
            throw new \InvalidArgumentException("Invalid date format: $date. Expected format: d/m/Y");
        }

        return $dateTime->format('Y-m-d');
    }

    private function formatAmount(string $amount): float
    {
        return floatval($amount);
    }

    private function formatDescription(string $description): string
    {
        // Remove extra spaces from the description
        $description = trim($description);

        // Remove the first part of the description, used only to detect the type of transaction, if it exists
        $splittedByHyphen = explode(' - ', $description);
        if (count($splittedByHyphen) > 1) {
            $description = '';
            $first = true;
            foreach ($splittedByHyphen as $part) {
                if ($first) {
                    $first = false;

                    continue;
                }
                $description .= ' - '.$part;
            }
            $description = ltrim($description, ' - ');
        }

        return $description;
    }

    private function detectTypeFromDescription(string $description): string
    {
        if (str_starts_with($description, 'Transferência enviada pelo Pix')) {
            return TransactionTypes::PIX_SENT->value;
        }

        if (str_starts_with($description, 'Transferência recebida pelo Pix') || str_starts_with($description, 'Reembolso recebido pelo Pix')) {
            return TransactionTypes::PIX_RECEIVED->value;
        }

        if (str_starts_with($description, 'Compra no débito') || str_starts_with($description, 'Débito em conta') || str_starts_with($description, 'Pagamento de fatura')) {
            return TransactionTypes::DEBIT_CARD_PAYMENT->value;
        }

        if (str_starts_with($description, 'Transferência Recebida') || str_starts_with($description, 'Transferência devolvida') || str_starts_with($description, 'Estorno - ')) {
            return TransactionTypes::BANK_TRANSFER_RECEIVED->value;
        }

        if (str_starts_with($description, 'Transferência enviada')) {
            return TransactionTypes::BANK_TRANSFER_SENT->value;
        }

        throw new LogicException("Unable to detect transaction type from description: $description");
    }
}
