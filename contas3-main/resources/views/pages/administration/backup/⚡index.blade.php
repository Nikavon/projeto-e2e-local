<?php

use Livewire\Component;

use App\Contracts\GenerateBackups;
use App\Contracts\RetrieveBackups;
use App\Contracts\RetrieveDatabasesDatas;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;

new #[Title('Backups')] class extends Component
{
    #[Computed]
    public function backups()
    {
        return app(RetrieveBackups::class)->listDatabaseBackups();
    }

    #[Computed]
    public function currentDatabase()
    {
        return app(RetrieveDatabasesDatas::class)->getDatabaseFile();
    }

    public function generateBackup()
    {
        if ($this->hasAUpToDateBackup()) {
            Flux::toast(__('Up to date backup already exists'));
            return;
        }

        app(GenerateBackups::class)->generateDatabaseBackup();

        unset($this->backups);
        unset($this->currentDatabase);
    }

    public function downloadBackup($backupName)
    {
        $file = app(RetrieveBackups::class)->findDatabaseBackupByName($backupName);
        return app(RetrieveBackups::class)->downloadBackup($file);
    }

    private function hasAUpToDateBackup()
    {
        foreach ($this->backups as $backup) {
            if ($this->backupIsUpToDate($backup->name)) {
                return true;
            }
        }
        return false;
    }

    private function backupIsUpToDate($backupName)
    {
        $file = app(RetrieveBackups::class)->findDatabaseBackupByName($backupName);
        return $file->hash === $this->currentDatabase->hash;
    }
};
?>

<main class="grid grid-cols-12 gap-4">
    <section class="col-span-12 relative h-32 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
        <div>
            <img src="{{ Vite::asset('resources/images/kevin-ache-2JJ3wBHu4_0-unsplash.jpg') }}" alt="A rack of servers in a server room" class="absolute inset-0 size-full object-cover" />
            <!-- Photo by <a href="https://unsplash.com/@kevinache?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">Kevin Ache</a> on <a href="https://unsplash.com/photos/a-rack-of-servers-in-a-server-room-2JJ3wBHu4_0?utm_source=unsplash&utm_medium=referral&utm_content=creditCopyText">Unsplash</a> -->
        </div>
        <div class="absolute inset-0 bg-linear-to-t from-white/80 to-transparent dark:from-neutral-900/80"></div>
        <flux:text class="absolute inset-x-0 bottom-0 p-4" size="xl">
            {{ __('Manage the :app backups.', ['app' => config('app.name')]) }}
        </flux:text>
    </section>
    <flux:text class="col-span-12" size="lg" variant="strong">
        {{ __('Current database') }}
    </flux:text>
    <section class="col-span-12">
        <div class="flex flex-col gap-2 min-h-32 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div class="flex flex-col justify-start">
                <div class="flex">
                    <flux:heading class="flex-none" variant="strong">
                        {{ $this->currentDatabase->name }}
                    </flux:heading>
                    <div class="flex-1"></div>
                    <flux:badge variant="info" size="sm" class="flex-none">
                        {{ __('Current') }}
                    </flux:badge>
                </div>
                <flux:text class="flex-none mt-1 text-sm text-neutral-500">
                    {{ __('Updated at :date', ['date' => $this->currentDatabase->updated_at->format('Y-m-d H:i:s')]) }}
                </flux:text>
                <flux:text class="flex-none mt-1 text-sm text-neutral-500">
                    {{ __('Hash: :hash', ['hash' => $this->currentDatabase->hash]) }}
                </flux:text>
                <flux:text class="flex-none mt-1 text-sm text-neutral-500">
                    {{ __('Size: :size', ['size' => Number::fileSize($this->currentDatabase->size)]) }}
                </flux:text>
            </div>
        </div>
    </section>
    <flux:text class="col-span-12" size="lg" variant="strong">
        {{ __('Database Backups') }}
    </flux:text>
    <section class="col-span-12 grid md:grid-cols-3 gap-2">
        @foreach($this->backups as $backup)
        <div class="flex flex-col gap-2 min-h-32 rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-800" wire:key="backup-{{ $backup->name }}">
            <div class="flex flex-col justify-start">
                <div class="flex">
                    <flux:heading class="flex-none" variant="strong">
                        {{ $backup->name }}
                    </flux:heading>
                    <div class="flex-1"></div>
                    @if($this->backupIsUpToDate($backup->name))
                    <flux:badge variant="success" size="sm" class="flex-none">
                        {{ __('Up to date') }}
                    </flux:badge>
                    @endif
                </div>
                <flux:text class="flex-none mt-1 text-sm text-neutral-500">
                    {{ __('Created at :date', ['date' => $backup->created_at->format('Y-m-d H:i:s')]) }}
                </flux:text>
                <flux:text class="flex-none mt-1 text-sm text-neutral-500">
                    {{ __('Size: :size', ['size' => Number::fileSize($backup->size)]) }}
                </flux:text>
            </div>
            <div class="flex-1"></div>
            <flux:button class="w-full" icon:trailing="arrow-up-on-square-stack" wire:click="downloadBackup('{{ $backup->name }}')">
                {{ __('Download') }}
            </flux:button>
        </div>
        @endforeach
        <flux:button class="min-h-32 h-auto" icon:trailing="arrow-down-on-square-stack" wire:click="generateBackup" wire:loading.attr="disabled">
            {{ __('Generate backup') }}
        </flux:button>
    </section>
</main>
