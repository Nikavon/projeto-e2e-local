<?php

namespace Tests\Feature\ProcessNubankCurrencyFilesTest;

use App\Contracts\ProcessNubankCurrencyFiles;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use LogicException;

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
    $path = tempnam(sys_get_temp_dir(), 'nubank_currency_').'.csv';
    file_put_contents($path, $contents);
    trackCsvFile($path);

    return new UploadedFile($path, 'nubank.csv', 'text/csv', null, true);
}

test('it converts the date from d m y to y m d', function () {
    $file = createCsvFile("Data,Valor,Identificador,Descrição\n10/08/2026,150.00,hash-1,Transferência enviada - Maria Silva\n");

    $transactions = app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($file);

    expect($transactions->first()->payment_date->format('Y-m-d'))->toBe('2026-08-10');
});

test('it throws an exception for an invalid date format', function () {
    $file = createCsvFile("Data,Valor,Identificador,Descrição\n2026-08-10,150.00,hash-1,Transferência enviada - Maria Silva\n");

    $this->expectException(InvalidArgumentException::class);

    app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($file);
});

test('it uses the identificador column as the import hash unchanged', function () {
    $file = createCsvFile("Data,Valor,Identificador,Descrição\n10/08/2026,150.00,raw-identificador-value,Transferência enviada - Maria Silva\n");

    $transactions = app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($file);

    expect($transactions->first()->import_hash)->toBe('raw-identificador-value');
});

test('it strips the leading type segment from the description', function () {
    $file = createCsvFile("Data,Valor,Identificador,Descrição\n10/08/2026,150.00,hash-1,Compra no débito - Mercado - Centro\n");

    $transactions = app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($file);

    expect($transactions->first()->description)->toBe('Mercado - Centro');
});

test('it detects pix sent as negative', function () {
    $file = createCsvFile("Data,Valor,Identificador,Descrição\n10/08/2026,150.00,hash-1,Transferência enviada pelo Pix - Maria Silva\n");

    $transaction = app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($file)->first();

    expect($transaction->type)->toBe(TransactionTypes::PIX_SENT);
    expect($transaction->amount)->toBe(-150.0);
});

test('it detects pix received as positive', function () {
    $file = createCsvFile("Data,Valor,Identificador,Descrição\n10/08/2026,150.00,hash-1,Transferência recebida pelo Pix - Maria Silva\n");

    $transaction = app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($file)->first();

    expect($transaction->type)->toBe(TransactionTypes::PIX_RECEIVED);
    expect($transaction->amount)->toBe(150.0);
});

test('it detects a debit card purchase', function () {
    $file = createCsvFile("Data,Valor,Identificador,Descrição\n10/08/2026,50.00,hash-1,Compra no débito - Mercado\n");

    $transaction = app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($file)->first();

    expect($transaction->type)->toBe(TransactionTypes::DEBIT_CARD_PAYMENT);
    expect($transaction->status)->toBe(TransactionStatuses::PENDING);
});

test('it detects a plain bank transfer sent', function () {
    $file = createCsvFile("Data,Valor,Identificador,Descrição\n10/08/2026,150.00,hash-1,Transferência enviada - Maria Silva\n");

    $transaction = app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($file)->first();

    expect($transaction->type)->toBe(TransactionTypes::BANK_TRANSFER_SENT);
});

test('it throws for an unrecognized description', function () {
    $file = createCsvFile("Data,Valor,Identificador,Descrição\n10/08/2026,150.00,hash-1,Something completely unrecognized\n");

    $this->expectException(LogicException::class);

    app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($file);
});

test('it throws an exception for unexpected headers', function () {
    $file = createCsvFile("wrong,header,format,here\n10/08/2026,150.00,hash-1,Transferência enviada - Maria Silva\n");

    $this->expectException(InvalidArgumentException::class);

    app(ProcessNubankCurrencyFiles::class)->processNubankCurrencyFile($file);
});
