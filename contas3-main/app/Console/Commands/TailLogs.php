<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:logs')]
#[Description('Tail the application logs: uses Pail when the pcntl extension is available (Linux/macOS), otherwise follows storage/logs/laravel.log (Windows).')]
class TailLogs extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (function_exists('pcntl_fork')) {
            return $this->call('pail', ['--timeout' => 0]);
        }

        $path = storage_path('logs/laravel.log');

        $this->components->info("Pail needs the pcntl extension, which is unavailable on this platform. Following [{$path}] instead.");

        $position = file_exists($path) ? filesize($path) : 0;

        while (true) {
            clearstatcache(true, $path);

            $size = file_exists($path) ? filesize($path) : 0;

            if ($size < $position) {
                $position = 0;
            }

            if ($size > $position) {
                $handle = fopen($path, 'r');
                fseek($handle, $position);
                $this->output->write(stream_get_contents($handle));
                $position = ftell($handle);
                fclose($handle);
            }

            usleep(500_000);
        }
    }
}
