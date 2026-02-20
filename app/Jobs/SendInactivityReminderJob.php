<?php

namespace App\Jobs;

use App\Models\ReminderLog;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendInactivityReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(public User $user)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Simulate sending a reminder (log the action)
        Log::info('Inactivity reminder sent.', [
            'user_id'       => $this->user->id,
            'user_name'     => $this->user->name,
            'user_email'    => $this->user->email,
            'last_login_at' => $this->user->last_login_at,
        ]);

        // Record the reminder in the database
        ReminderLog::create([
            'user_id' => $this->user->id,
            'sent_at' => now(),
            'status'  => 'sent',
        ]);

        // Update the user's last_reminded_at timestamp
        $this->user->update(['last_reminded_at' => now()]);

        Log::info("Reminder processed successfully for user ID: {$this->user->id}");
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Failed to send inactivity reminder.', [
            'user_id' => $this->user->id,
            'error'   => $exception->getMessage(),
        ]);
    }
}
