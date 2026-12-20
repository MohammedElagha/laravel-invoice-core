<?php

namespace App\Console\Commands;

use App\Models\MonitorRequest;
use Illuminate\Console\Command;

class MonitorPrune extends Command
{
    protected $signature = 'monitor:prune {--days=7 : Keep this many days of request history}';

    protected $description = 'Delete old monitoring request records';

    public function handle(): int
    {
        $deleted = MonitorRequest::where('created_at', '<', now()->subDays((int) $this->option('days')))->delete();
        $this->info("Deleted {$deleted} old request records.");

        return self::SUCCESS;
    }
}
