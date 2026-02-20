<?php

namespace App\Console\Commands;

use App\Jobs\SendInactivityReminderJob;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class DetectInactiveUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:detect-inactive';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Detect inactive users and dispatch reminder jobs';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $inactivityDays = (int) config('app.inactivity_days', 7);
        $cutoffDate = Carbon::now()->subDays($inactivityDays);

        $this->info("Looking for users inactive for more than {$inactivityDays} days...");

        // Find users who:
        // 1. Have never logged in OR last logged in before the cutoff date
        // 2. Have NOT already been reminded today (prevents duplicate processing)
        $inactiveUsers = User::where(function ($query) use ($cutoffDate) {
            $query->whereNull('last_login_at')
                  ->orWhere('last_login_at', '<', $cutoffDate);
        })->where(function ($query) {
            $query->whereNull('last_reminded_at')
                  ->orWhereDate('last_reminded_at', '<', today());
        })->get();

        if ($inactiveUsers->isEmpty()) {
            $this->info('No inactive users found.');
            return;
        }

        $count = 0;
        foreach ($inactiveUsers as $user) {
            SendInactivityReminderJob::dispatch($user);
            $count++;
        }

        $this->info("Dispatched {$count} reminder job(s).");
    }
}
