<?php

namespace App\Console\Commands;

use App\Actions\Orders\ExpireOrders;
use Illuminate\Console\Command;

class ExpireOrdersCommand extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Expire unpaid orders whose payment window has closed';

    public function handle(ExpireOrders $expireOrders): int
    {
        $count = $expireOrders->handle();

        $this->info("Expired {$count} order(s).");

        return self::SUCCESS;
    }
}
