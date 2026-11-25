<?php

use App\Models\ScheduledTransaction;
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
        Schema::create('transaction_sync_with_schedulers', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignIdFor(Transaction::class);
            $table->foreignIdFor(ScheduledTransaction::class);
            $table->boolean('sum_to_balance')->default(true);
        });

        $transactions = DB::table('transactions')->select('id', 'scheduled_transaction_id')->get();

        foreach ($transactions as $transaction) {
            if ($transaction->scheduled_transaction_id) {
                DB::table('transaction_sync_with_schedulers')->insert([
                    'transaction_id' => $transaction->id,
                    'scheduled_transaction_id' => $transaction->scheduled_transaction_id,
                    'sum_to_balance' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeignIdFor(ScheduledTransaction::class);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignIdFor(ScheduledTransaction::class)->nullable();
        });

        $links = DB::table('transaction_sync_with_schedulers')->select('id', 'transaction_id', 'scheduled_transaction_id')->get();

        foreach ($links as $link) {
            DB::table('transactions')->where('id', $link->transaction_id)->update(['scheduled_transaction_id' => $link->scheduled_transaction_id]);
        }

        Schema::dropIfExists('transaction_sync_with_schedulers');
    }
};
