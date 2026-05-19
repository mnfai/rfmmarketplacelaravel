<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\OrderFollowup;
use App\Models\User;
use Illuminate\Console\Command;

class SendOverdueAlerts extends Command
{
    protected $signature   = 'notifications:send-overdue-alerts';
    protected $description = 'Send overdue follow-up alerts to all users';

    public function handle(): int
    {
        $overdue = OrderFollowup::where('status', 'pending')
            ->whereDate('due_date', '<', today())
            ->selectRaw('touchpoint, count(*) as cnt')
            ->groupBy('touchpoint')
            ->get();

        $total = $overdue->sum('cnt');
        if ($total === 0) {
            $this->info('No overdue tasks.');
            return 0;
        }

        $byTouchpoint = $overdue->pluck('cnt', 'touchpoint')->toArray();
        $users        = User::all();
        $notified     = 0;

        foreach ($users as $user) {
            $alreadySent = Notification::where('user_id', $user->id)
                ->where('type', 'overdue_followup')
                ->whereDate('created_at', today())
                ->exists();

            if ($alreadySent) continue;

            $parts = [];
            if ($byTouchpoint['shipped'] ?? 0) $parts[] = "Paket Terkirim ({$byTouchpoint['shipped']})";
            if ($byTouchpoint['d14']     ?? 0) $parts[] = "14 Hari ({$byTouchpoint['d14']})";
            if ($byTouchpoint['d35']     ?? 0) $parts[] = "35 Hari ({$byTouchpoint['d35']})";

            Notification::create([
                'user_id' => $user->id,
                'type'    => 'overdue_followup',
                'title'   => "{$total} tugas follow-up terlambat hari ini",
                'body'    => 'Termasuk: ' . implode(', ', $parts),
                'data'    => [
                    'overdue_count' => $total,
                    'by_touchpoint' => $byTouchpoint,
                    'redirect_url'  => '/follow-up?tab=perjalanan&status=pending&overdue=1',
                ],
            ]);
            $notified++;
        }

        $msg = '[' . now('Asia/Jakarta')->format('Y-m-d H:i:s') . '] Sent overdue alerts: ' . $total . ' tasks, ' . $notified . ' users notified.';
        file_put_contents(storage_path('logs/notifications.log'), $msg . PHP_EOL, FILE_APPEND);
        $this->info($msg);
        return 0;
    }
}
