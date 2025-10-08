<?php

namespace App\Jobs;

use App\Models\User;
use App\Mail\VerifyEmailReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendEmailToUnverifiedUsers implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Get all unverified users
        $unverifiedUsers = User::whereNull('email_verified_at')->get();

        foreach ($unverifiedUsers as $user) {
            Mail::to($user->email)->send(new VerifyEmailReminder($user));
        }
    }
}
