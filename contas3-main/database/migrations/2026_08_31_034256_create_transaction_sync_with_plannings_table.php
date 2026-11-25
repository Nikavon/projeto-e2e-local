<?php

use App\Models\PlannedTransaction;
use App\Models\Transaction;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transaction_sync_with_plannings', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignIdFor(Transaction::class);
            $table->foreignIdFor(PlannedTransaction::class);
            $table->boolean('sum_to_balance')->default(true);
        });

        $transactions = DB::table('transactions')->select('id', 'planned_transaction_id')->get();

        foreach ($transactions as $transaction) {
            if ($transaction->planned_transaction_id) {
                DB::table('transaction_sync_with_plannings')->insert([
                    'transaction_id' => $transaction->id,
                    'planned_transaction_id' => $transaction->planned_transaction_id,
                    'sum_to_balance' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeignIdFor(PlannedTransaction::class);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignIdFor(PlannedTransaction::class)->nullable();
        });

        $links = DB::table('transaction_sync_with_plannings')->select('id', 'transaction_id', 'planned_transaction_id')->get();

        foreach ($links as $link) {
            DB::table('transactions')->where('id', $link->transaction_id)->update(['planned_transaction_id' => $link->planned_transaction_id]);
        }

        Schema::dropIfExists('transaction_sync_with_plannings');
    }
};
