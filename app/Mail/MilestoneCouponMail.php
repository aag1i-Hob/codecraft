<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MilestoneCouponMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User   $user,
        public string $code,
        public string $plan,
        public int    $level
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "🏆 Level {$this->level} хүрлээ! Купон код таньд ирлээ — CodeCraft");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.milestone-coupon');
    }
}
