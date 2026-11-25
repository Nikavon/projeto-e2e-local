<?php

namespace Tests\Feature\ProcessNubankCreditCardFilesTest;

use App\Contracts\ProcessNubankCreditCardFiles;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

uses(RefreshDatabase::class);

afterEach(function () {
    foreach (trackCsvFile() as $path) {
        if (file_exists($path)) {
            unlink($path);
        }
    }
});

/**
 * Records a temporary CSV path, or (when called without a path) returns every
 * recorded path and clears the list so afterEach() can delete them.
 */
function trackCsvFile(?string $path = null): array
{
    static $paths = [];

    if ($path === null) {
        [$recorded, $paths] = [$paths, []];

        return $recorded;
    }

    $paths[] = $path;

    return $paths;
}

function createCsvFile(string $contents): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'nubank_cc_').'.csv';
    file_put_contents($path, $contents);
    trackCsvFile($path);

    return new UploadedFile($path, 'nubank.csv', 'text/csv', null, true);
}

test('it processes a payment received row as a positive bank transfer', function () {
    $file = createCsvFile("date,title,amount\n2026-08-10,Pagamento recebido,\"150,00\"\n");

    $transactions = app(ProcessNubankCreditCardFiles::class)->processNubankCreditCardFile($file);

    expect($transactions)->toHaveCount(1);
    $transaction = $transactions->first();
    expect($transaction->type)->toBe(TransactionTypes::BANK_TRANSFER_RECEIVED);
    expect($transaction->amount)->toBe(150.0);
    expect($transaction->status)->toBe(TransactionStatuses::PENDING);
    expect($transaction->payment_date->format('Y-m-d'))->toBe('2026-08-10');
    expect($transaction->description)->toBe('Pagamento recebido');
});

test('it processes a purchase row as a negative credit card payment', function () {
    $file = createCsvFile("date,title,amount\n2026-08-11,Supermercado XYZ,\"50,00\"\n");

    $transactions = app(ProcessNubankCreditCardFiles::class)->processNubankCreditCardFile($file);

    expect($transactions)->toHaveCount(1);
    $transaction = $transactions->first();
    expect($transaction->type)->toBe(TransactionTypes::CREDIT_CARD_PAYMENT);
    expect($transaction->amount)->toBe(-50.0);
});

test('it generates a stable import hash from the row contents', function () {
    $file = createCsvFile("date,title,amount\n2026-08-11,Supermercado XYZ,\"50,00\"\n");

    $transactions = app(ProcessNubankCreditCardFiles::class)->processNubankCreditCardFile($file);

    $expected_hash = hash('sha256', implode('|', ['2026-08-11', 'Supermercado XYZ', '50,00']));
    expect($transactions->first()->import_hash)->toBe($expected_hash);
});

test('it throws an exception for unexpected headers', function () {
    $file = createCsvFile("wrong,header,format\n2026-08-11,Supermercado XYZ,\"50,00\"\n");

    $this->expectException(InvalidArgumentException::class);

    app(ProcessNubankCreditCardFiles::class)->processNubankCreditCardFile($file);
});
