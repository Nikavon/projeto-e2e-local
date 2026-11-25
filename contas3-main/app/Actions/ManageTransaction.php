<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\TransactionsUtils;
use App\Concerns\TransactionValidationRules;
use App\Contracts\CreatesNewTransactions;
use App\Contracts\DeletesTransactions;
use App\Contracts\EditsTransactions;
use App\Contracts\GetsScheduledTransactions;
use App\Contracts\GetsTransactions;
use App\Contracts\RemovesDuplicatedTransactions;
use App\Enums\AccountTypes;
use App\Enums\TransactionTypes;
use App\Models\Family;
use App\Models\Transaction;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Override;

class ManageTransaction implements CreatesNewTransactions, DeletesTransactions, EditsTransactions, GetsTransactions, RemovesDuplicatedTransactions
{
    use TransactionsUtils, TransactionValidationRules;

    #[Override]
    public function createTransaction(array $input): Transaction
    {
        Validator::make($input, $this->transactionRules())->validate();

        return Transaction::create([
            'account_id' => $input['account_id'],
            'description' => $input['description'],
            'amount' => $this->convertAmountBasedOnType($input['amount'], $input['type']),
            'payment_date' => $this->preparePaymentDate($input['payment_date']),
            'type' => $this->prepareType($input['type']),
            'status' => $this->prepareStatus($input['status']),
            'import_hash' => $input['import_hash'] ?? null,
            'debit_date' => $this->prepareDebitDate($input['debit_date'] ?? null),
        ]);
    }

    #[Override]
    public function createTransactions(array $input): Collection
    {
        $transactions = new Collection;

        DB::transaction(function () use ($input, &$transactions) {
            foreach ($input as $transactionData) {
                $transactions->push($this->createTransaction($transactionData));
            }
        });

        return $transactions;
    }

    #[Override]
    public function getTransactionsByMonthByFamily(Family $family, int $month, int $year): Collection
    {
        $accounts = $family->accounts()->get();

        $transactions = new Collection;

        $currency_account_ids = $accounts->where('type', AccountTypes::CURRENCY_ACCOUNT)->pluck('id');
        if ($currency_account_ids->isNotEmpty()) {
            $transactions = $transactions->push(...Transaction::whereIn('account_id', $currency_account_ids)
                ->with(['account', 'scheduled_transactions', 'planned_transactions'])
                ->whereMonth('payment_date', $month)
                ->whereYear('payment_date', $year)
                ->get());
        }

        $credit_card_account_ids = $accounts->where('type', AccountTypes::CREDIT_CARD)->pluck('id');
        if ($credit_card_account_ids->isNotEmpty()) {
            $transactions = $transactions->push(...Transaction::whereIn('account_id', $credit_card_account_ids)
                ->with(['account', 'scheduled_transactions', 'planned_transactions'])
                ->whereMonth('debit_date', $month)
                ->whereYear('debit_date', $year)
                ->get());
        }

        return $transactions;
    }

    #[Override]
    public function getEntriesTransactionsByMonthByFamily(Family $family, int $month, int $year): Collection
    {
        return $this->getTransactionsByMonthByFamily($family, $month, $year)->filter(function ($transaction) {
            return in_array($transaction->type, $this->positiveTransactionTypes());
        });
    }

    #[Override]
    public function getExitsTransactionsByMonthByFamily(Family $family, int $month, int $year): Collection
    {
        return $this->getTransactionsByMonthByFamily($family, $month, $year)->filter(function ($transaction) {
            return in_array($transaction->type, $this->negativeTransactionTypes());
        });
    }

    #[Override]
    public function editTransaction(array $input): Transaction
    {
        Validator::make($input, [
            ...$this->transactionRules(),
            'id' => ['required', 'integer', 'exists:transactions,id'],
        ])->validate();

        $transaction = Transaction::findOrFail($input['id']);
        $transaction->update([
            'account_id' => $input['account_id'],
            'description' => $input['description'],
            'amount' => $this->convertAmountBasedOnType($input['amount'], $input['type']),
            'payment_date' => $this->preparePaymentDate($input['payment_date']),
            'type' => $this->prepareType($input['type']),
            'status' => $this->prepareStatus($input['status']),
            'import_hash' => $input['import_hash'] ?? null,
            'debit_date' => $this->prepareDebitDate($input['debit_date'] ?? null),
        ]);

        return $transaction;
    }

    #[Override]
    public function splitTransaction(Transaction $transaction, array $input): Collection
    {
        Validator::make($input, [
            '*.description' => $this->descriptionRules(),
            '*.amount' => $this->amountRules(),
        ])->validate();

        $transactions = new Collection;

        DB::transaction(function () use ($transaction, $input, &$transactions) {
            foreach ($input as $transactionData) {
                $newTransaction = Transaction::create([
                    'account_id' => $transaction->account_id,
                    'description' => $transactionData['description'],
                    'amount' => $this->convertAmountBasedOnType($transactionData['amount'], $transaction->type),
                    'payment_date' => $transaction->payment_date,
                    'type' => $transaction->type,
                    'status' => $transaction->status,
                    'import_hash' => $transaction->import_hash,
                    'debit_date' => $transaction->debit_date,
                ]);
                $transactions->push($newTransaction);
            }

            // Delete the original transaction after creating the new ones
            $transaction->delete();
        });

        return $transactions;
    }

    #[Override]
    public function deleteTransaction(int $id): void
    {
        $transaction = Transaction::findOrFail($id);
        $transaction->delete();
    }

    #[Override]
    public function removeDuplicateTransactions(Collection $transactions): Collection
    {
        $existingImportHashes = Transaction::whereIn('import_hash', $transactions->pluck('import_hash'))->pluck('import_hash')->toArray();

        return $transactions->filter(function ($transaction) use ($existingImportHashes) {
            return ! in_array($transaction->import_hash, $existingImportHashes);
        });
    }

    #[Override]
    public function getTransactionsByScheduledTransactionSignature(string $signature, int $month, int $year): Collection
    {
        $scheduledTransaction = app(GetsScheduledTransactions::class)->findScheduledTransaction($signature, $month, $year);

        if (! $scheduledTransaction) {
            throw new Exception("Scheduled transaction with signature {$signature} not found for month {$month} and year {$year}.");
        }

        return $scheduledTransaction->transactions;
    }

    #[Override]
    public function getTransactionsByYearByFamily(Family $family, int $year): Collection
    {
        $accounts = $family->accounts()->get();

        $transactions = new Collection;

        $currency_account_ids = $accounts->where('type', AccountTypes::CURRENCY_ACCOUNT)->pluck('id');
        if ($currency_account_ids->isNotEmpty()) {
            $transactions = $transactions->push(...Transaction::whereIn('account_id', $currency_account_ids)
                ->with(['account', 'scheduled_transactions', 'planned_transactions'])
                ->whereYear('payment_date', $year)
                ->get());
        }

        $credit_card_account_ids = $accounts->where('type', AccountTypes::CREDIT_CARD)->pluck('id');
        if ($credit_card_account_ids->isNotEmpty()) {
            $transactions = $transactions->push(...Transaction::whereIn('account_id', $credit_card_account_ids)
                ->with(['account', 'scheduled_transactions', 'planned_transactions'])
                ->whereYear('debit_date', $year)
                ->get());
        }

        $transactions_by_month = $transactions->groupBy(fn (Transaction $transaction) => $transaction->account->type === AccountTypes::CREDIT_CARD
            ? $transaction->debit_date->month
            : $transaction->payment_date->month);

        return collect(range(1, 12))->mapWithKeys(fn (int $month) => [$month => $transactions_by_month->get($month, new Collection)->values()]);
    }

    #[Override]
    public function getBiggestExitsTransactionsByYearByFamily(Family $family, int $year, int $limit = 5, ?int $until_month = null): Collection
    {
        return $this->transactionsOfTypeByYearByFamily($family, $year, $this->negativeTransactionTypes(), $until_month)
            ->sortBy('amount')
            ->take($limit)
            ->values();
    }

    #[Override]
    public function getBiggestEntriesTransactionsByYearByFamily(Family $family, int $year, int $limit = 5, ?int $until_month = null): Collection
    {
        return $this->transactionsOfTypeByYearByFamily($family, $year, $this->positiveTransactionTypes(), $until_month)
            ->sortByDesc('amount')
            ->take($limit)
            ->values();
    }

    #[Override]
    public function getBiggestExitsTransactionsByMonthByFamily(Family $family, int $month, int $year, int $limit = 5): Collection
    {
        return $this->getExitsTransactionsByMonthByFamily($family, $month, $year)
            ->sortBy('amount')
            ->take($limit)
            ->values();
    }

    #[Override]
    public function getBiggestEntriesTransactionsByMonthByFamily(Family $family, int $month, int $year, int $limit = 5): Collection
    {
        return $this->getEntriesTransactionsByMonthByFamily($family, $month, $year)
            ->sortByDesc('amount')
            ->take($limit)
            ->values();
    }

    /**
     * @param  array<TransactionTypes>  $types
     * @return Collection<Transaction>
     */
    private function transactionsOfTypeByYearByFamily(Family $family, int $year, array $types, ?int $until_month): Collection
    {
        $transactions_by_month = $this->getTransactionsByYearByFamily($family, $year);

        if ($until_month !== null) {
            $transactions_by_month = $transactions_by_month->only(range(1, $until_month));
        }

        return $transactions_by_month
            ->flatMap(fn (Collection $month_transactions) => $month_transactions)
            ->filter(fn (Transaction $transaction) => in_array($transaction->type, $types))
            ->values();
    }
}
