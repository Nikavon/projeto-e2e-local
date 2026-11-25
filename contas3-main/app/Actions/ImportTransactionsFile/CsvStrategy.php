<?php

declare(strict_types=1);

namespace App\Actions\ImportTransactionsFile;

use App\Models\Transaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

abstract class CsvStrategy
{
    public function processFile(UploadedFile $file): Collection
    {
        $csvData = array_map('str_getcsv', file($file->getRealPath()));

        $this->validateHeaders(array_shift($csvData));

        $transactions = new Collection;

        foreach ($csvData as $row) {
            $transactions->push($this->createTransactionFromRow($row));
        }

        return $transactions;
    }

    abstract protected function expectedHeaders(): array;

    abstract protected function createTransactionFromRow(array $row): Transaction;

    private function validateHeaders(array $headers): void
    {
        if ($headers !== $this->expectedHeaders()) {
            throw new \InvalidArgumentException('Invalid CSV format. Expected headers: '.implode(', ', $this->expectedHeaders()));
        }
    }
}
