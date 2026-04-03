<?php 

namespace App\Console\Commands;
use Illuminate\Console\Command;

class LowStockAlertCommand extends Command
{
    protected $signature = 'inventory:low-stock-alert';
    protected $description = 'Send low stock alerts for products that are running low in inventory.';

    public function handle()
    {
        // Logic to check for low stock products and send alerts
        $this->info('Low stock alert command executed successfully.');
    }
}