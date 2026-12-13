<?php

namespace App\Console\Commands;

use App\Actions\Orders\RefreshProcessingOrders;
use Illuminate\Console\Command;

class RefreshOrdersCommand extends Command
{
    protected $signature = 'orders:refresh';

    protected $description = 'Ask the supplier about orders still in delivery, for webhooks that never arrived';

    public function handle(RefreshProcessingOrders $refresh): int
    {
        $this->info("Finished {$refresh->handle()} order(s).");

        return self::SUCCESS;
    }
}
