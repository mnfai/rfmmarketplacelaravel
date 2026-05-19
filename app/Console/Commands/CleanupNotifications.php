<?php

namespace App\Console\Commands;

use App\Models\Notification;
use Illuminate\Console\Command;

class CleanupNotifications extends Command
{
    protected $signature   = 'notifications:cleanup';
    protected $description = 'Delete old read notifications';

    public function handle(): int
    {
        $deleted = Notification::whereNotNull('read_at')
            ->where('created_at', '<', now()->subDays(7))
            ->delete();

        $this->info("Deleted {$deleted} old notifications.");
        return 0;
    }
}
