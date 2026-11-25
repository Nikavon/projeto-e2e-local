<?php

namespace App\Providers;

use App\Actions\GetAmount;
use App\Actions\GetYearAmount;
use App\Actions\ImportTransactionsFile\ProcessNubankCreditCardFile;
use App\Actions\ImportTransactionsFile\ProcessNubankCurrencyFile;
use App\Actions\ManageAccount;
use App\Actions\ManageAdmin;
use App\Actions\ManageBackups;
use App\Actions\ManageDatabase;
use App\Actions\ManageFamily;
use App\Actions\ManagePlannedTransaction;
use App\Actions\ManageScheduledTransaction;
use App\Actions\ManageSession;
use App\Actions\ManageTransaction;
use App\Actions\ManageUser;
use App\Contracts\AdjustsPlannedTransactionValueWithTransactions;
use App\Contracts\AdjustsScheduledTransactionValueWithTransactions;
use App\Contracts\CreatesNewAccounts;
use App\Contracts\CreatesNewFamilies;
use App\Contracts\CreatesNewPlannedTransactions;
use App\Contracts\CreatesNewScheduledTransactions;
use App\Contracts\CreatesNewTransactions;
use App\Contracts\CreatesNewUsers;
use App\Contracts\DeletesAccounts;
use App\Contracts\DeletesFamilies;
use App\Contracts\DeletesPlannedTransactions;
use App\Contracts\DeletesScheduledTransactions;
use App\Contracts\DeletesTransactions;
use App\Contracts\DeletesUsers;
use App\Contracts\DestroysUsersSessions;
use App\Contracts\EditsAccounts;
use App\Contracts\EditsFamilies;
use App\Contracts\EditsPlannedTransactions;
use App\Contracts\EditsScheduledTransactions;
use App\Contracts\EditsTransactions;
use App\Contracts\EditsUsers;
use App\Contracts\ForcesUsersLogouts;
use App\Contracts\GenerateBackups;
use App\Contracts\GetsAmounts;
use App\Contracts\GetsFamilyMembers;
use App\Contracts\GetsPlannedTransactions;
use App\Contracts\GetsPlannedTransactionValues;
use App\Contracts\GetsPlannedTransactionYearSummaries;
use App\Contracts\GetsScheduledTransactions;
use App\Contracts\GetsScheduledTransactionStatuses;
use App\Contracts\GetsScheduledTransactionValues;
use App\Contracts\GetsScheduledTransactionYearSummaries;
use App\Contracts\GetsTransactions;
use App\Contracts\GetsYearAmounts;
use App\Contracts\JoinsFamilies;
use App\Contracts\ProcessNubankCreditCardFiles;
use App\Contracts\ProcessNubankCurrencyFiles;
use App\Contracts\RemovesDuplicatedTransactions;
use App\Contracts\RetrieveBackups;
use App\Contracts\RetrieveDatabasesDatas;
use App\Contracts\SyncUsersAsAdmins;
use App\Contracts\VinculateTransactionsToPlannedTransactions;
use App\Contracts\VinculateTransactionsToScheduledTransactions;
use App\Contracts\VinculateUsersToFamilies;
use App\Listeners\ModelEventSubscriber;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Blaze\Blaze;

class AppServiceProvider extends ServiceProvider
{
    /**
     * All of the container bindings that should be registered.
     *
     * @var array
     */
    public $bindings = [
        AdjustsPlannedTransactionValueWithTransactions::class => ManagePlannedTransaction::class,
        AdjustsScheduledTransactionValueWithTransactions::class => ManageScheduledTransaction::class,
        CreatesNewAccounts::class => ManageAccount::class,
        CreatesNewFamilies::class => ManageFamily::class,
        CreatesNewPlannedTransactions::class => ManagePlannedTransaction::class,
        CreatesNewScheduledTransactions::class => ManageScheduledTransaction::class,
        CreatesNewTransactions::class => ManageTransaction::class,
        CreatesNewUsers::class => ManageUser::class,
        DeletesAccounts::class => ManageAccount::class,
        DeletesFamilies::class => ManageFamily::class,
        DeletesPlannedTransactions::class => ManagePlannedTransaction::class,
        DeletesScheduledTransactions::class => ManageScheduledTransaction::class,
        DeletesTransactions::class => ManageTransaction::class,
        DeletesUsers::class => ManageUser::class,
        DestroysUsersSessions::class => ManageSession::class,
        EditsAccounts::class => ManageAccount::class,
        EditsFamilies::class => ManageFamily::class,
        EditsPlannedTransactions::class => ManagePlannedTransaction::class,
        EditsScheduledTransactions::class => ManageScheduledTransaction::class,
        EditsTransactions::class => ManageTransaction::class,
        EditsUsers::class => ManageUser::class,
        ForcesUsersLogouts::class => ManageSession::class,
        GenerateBackups::class => ManageBackups::class,
        GetsAmounts::class => GetAmount::class,
        GetsFamilyMembers::class => ManageFamily::class,
        GetsPlannedTransactions::class => ManagePlannedTransaction::class,
        GetsPlannedTransactionValues::class => ManagePlannedTransaction::class,
        GetsPlannedTransactionYearSummaries::class => ManagePlannedTransaction::class,
        GetsScheduledTransactions::class => ManageScheduledTransaction::class,
        GetsScheduledTransactionStatuses::class => ManageScheduledTransaction::class,
        GetsScheduledTransactionValues::class => ManageScheduledTransaction::class,
        GetsScheduledTransactionYearSummaries::class => ManageScheduledTransaction::class,
        GetsTransactions::class => ManageTransaction::class,
        GetsYearAmounts::class => GetYearAmount::class,
        JoinsFamilies::class => ManageFamily::class,
        ProcessNubankCreditCardFiles::class => ProcessNubankCreditCardFile::class,
        ProcessNubankCurrencyFiles::class => ProcessNubankCurrencyFile::class,
        RemovesDuplicatedTransactions::class => ManageTransaction::class,
        RetrieveBackups::class => ManageBackups::class,
        RetrieveDatabasesDatas::class => ManageDatabase::class,
        SyncUsersAsAdmins::class => ManageAdmin::class,
        VinculateTransactionsToPlannedTransactions::class => ManagePlannedTransaction::class,
        VinculateTransactionsToScheduledTransactions::class => ManageScheduledTransaction::class,
        VinculateUsersToFamilies::class => ManageFamily::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerEventSubscribers();
        $this->optimizeBladeComponentRendering();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::preventSilentlyDiscardingAttributes($this->app->isLocal());

        DB::prohibitDestructiveCommands(app()->isProduction());

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Register the application's event subscribers.
     */
    protected function registerEventSubscribers()
    {
        Event::subscribe(ModelEventSubscriber::class);
    }

    /**
     * Optimize the rendering of Blade components by using the Livewire Blaze
     */
    protected function optimizeBladeComponentRendering(): void
    {
        Blaze::optimize()->in(resource_path('views/components'));
    }
}
