<?php

namespace App\Console\Commands;

use App\Actions\Catalog\SyncOmnisakuCatalog;
use Illuminate\Console\Command;
use RuntimeException;

class SyncOmnisakuCommand extends Command
{
    protected $signature = 'omnisaku:sync
        {--type=* : Limit to game, ppob or digital (default: all three)}
        {--replace : Remove the bundled demo catalog first}
        {--existing : Only refresh products already in the store, never add new ones}';

    protected $description = 'Import or refresh products and prices from the Omnisaku catalog';

    public function handle(SyncOmnisakuCatalog $sync): int
    {
        $types = $this->option('type') ?: config('fulfillment.sync.types');

        if ($this->option('replace') && $this->option('existing')) {
            $this->error('--replace and --existing cannot be combined.');

            return self::FAILURE;
        }

        try {
            $report = $sync->handle(
                $types,
                (bool) $this->option('replace'),
                fn (string $line) => $this->line("  <fg=gray>{$line}</>"),
                (bool) $this->option('existing'),
            );
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Products', 'New', 'Items', 'Skipped', 'Demo products removed'], [[
            $report['products'], $report['created'], $report['items'], $report['skipped'], $report['removed'],
        ]]);

        return self::SUCCESS;
    }
}
