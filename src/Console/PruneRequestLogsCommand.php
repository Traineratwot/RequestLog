<?php

namespace Fandeco\RequestLog\Console;

use Fandeco\RequestLog\RequestLogFactory;
use Illuminate\Console\Command;

class PruneRequestLogsCommand extends Command
{
    protected $signature = 'request-log:prune {--chunk=1000 : Number of records deleted per chunk}';

    protected $description = 'Delete HTTP request logs older than the configured retention period';

    public function handle(RequestLogFactory $factory): int
    {
        $chunk = max(1, (int) $this->option('chunk'));
        $count = $factory->make()->pruneAll($chunk);

        $this->info("Deleted {$count} request log records.");

        return self::SUCCESS;
    }
}
