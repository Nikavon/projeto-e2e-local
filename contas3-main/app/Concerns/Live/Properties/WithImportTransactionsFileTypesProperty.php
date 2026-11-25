<?php

declare(strict_types=1);

namespace App\Concerns\Live\Properties;

use App\Enums\ImportTransactionsFileTypes;
use Livewire\Attributes\Computed;

trait WithImportTransactionsFileTypesProperty
{
    #[Computed(cache: true, key: 'import-transactions-file-types')]
    public function importTransactionsFileTypes()
    {
        return ImportTransactionsFileTypes::cases();
    }
}
