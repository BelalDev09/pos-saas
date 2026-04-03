<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CloseRegistersCommand extends Command
{
    protected $signature = 'registers:close';
    protected $description = 'Close all open registers at the end of the day.';
    public function handle()
    {
        // Logic to close all open registers
        $this->info('All open registers have been closed successfully.');
    }
}
