<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Transaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

interface ProcessNubankCreditCardFiles
{
    /**
     * Process the uploaded CSV file from Nubank containing credit card transactions and return an
     * list of transactions ready to be imported into the system.
     *
     * @return Collection<Transaction>
     */
    public function processNubankCreditCardFile(UploadedFile $file): Collection;
}
