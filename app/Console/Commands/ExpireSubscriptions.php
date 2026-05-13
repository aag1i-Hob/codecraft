<?php

namespace App\Console\Commands;

use App\Mail\SubscriptionExpiredMail;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class ExpireSubscriptions extends Command
{
    protected $signature   = 'eyesh:expire-subscriptions';
    protected $description = 'Mark expired subscriptions as expired and notify users';

    public function handle(): int
    {
        $expired = Subscription::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->with('user')
            ->get();

        if ($expired->isEmpty()) {
            $this->info('No expired subscriptions found.');
            return self::SUCCESS;
        }

        foreach ($expired as $sub) {
            $sub->update(['status' => 'expired']);

            // Notify user by email
            try {
                if ($sub->user && $sub->user->email) {
                    Mail::to($sub->user->email)->send(new SubscriptionExpiredMail($sub->user, $sub));
                }
            } catch (\Exception $e) {
                $this->warn("Email sending failed for user {$sub->user_id}: " . $e->getMessage());
            }

            $this->info("Expired: [{$sub->id}] {$sub->user?->name} ({$sub->plan})");
        }

        $this->info("✅ Processed {$expired->count()} expired subscription(s).");
        return self::SUCCESS;
    }
}
