<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminPasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $resetUrl;
    public int $expiresMinutes;

    /**
     * Create a new message instance.
     */
    public function __construct(User $user, string $token, int $expiresMinutes = 60)
    {
        $this->user = $user;
        $this->resetUrl = route('password.reset', ['token' => $token, 'email' => $user->email]);
        $this->expiresMinutes = $expiresMinutes;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset Your TheTechCraft Account Password',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.admin-password-reset',
        );
    }
}
