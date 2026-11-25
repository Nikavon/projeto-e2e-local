<?php

namespace App\Console\Commands;

use App\Enums\AccountTypes;
use App\Enums\Banks;
use App\Enums\FlowTypes;
use App\Enums\TransactionStatuses;
use App\Enums\TransactionTypes;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\task;

#[Signature('app:update-database-enums')]
#[Description('Update database enums to match the current codebase')]
class UpdateDatabaseEnums extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        confirm(
            label: 'This command will update the database enums to match the current codebase. Please make sure to backup your database before proceeding. Do you want to continue?',
            default: false,
            required: true,
        );

        task(
            label: 'Updating database enums...',
            callback: function ($logger) {
                $logger->label('Updating transaction types...');

                Schema::table('transactions', function (Blueprint $table) {
                    $table->enum('type', TransactionTypes::cases())->nullable()->change();
                });

                $logger->success('Transaction types updated successfully.');

                $logger->label('Updating transaction statuses...');

                Schema::table('transactions', function (Blueprint $table) {
                    $table->enum('status', TransactionStatuses::cases())->change();
                });

                $logger->success('Transaction statuses updated successfully.');

                $logger->label('Updating account banks...');

                Schema::table('accounts', function (Blueprint $table) {
                    $table->enum('bank', Banks::cases())->change();
                });

                $logger->success('Account banks updated successfully.');

                $logger->label('Updating account types...');

                Schema::table('accounts', function (Blueprint $table) {
                    $table->enum('type', AccountTypes::cases())->change();
                });

                $logger->success('Account types updated successfully.');

                $logger->label('Updating scheduled transaction types...');

                Schema::table('scheduled_transactions', function (Blueprint $table) {
                    $table->enum('type', TransactionTypes::cases())->change();
                });

                $logger->success('Scheduled transaction types updated successfully.');

                $logger->label('Updating planned transaction types...');

                Schema::table('planned_transactions', function (Blueprint $table) {
                    $table->enum('type', FlowTypes::cases())->change();
                });

                $logger->success('Planned transaction types updated successfully.');
            },
            keepSummary: true,
        );

        info('Database enums updated successfully.');
    }
}
