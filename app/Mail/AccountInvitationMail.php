<?php

namespace App\Mail;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Invitation $invitation;
    public string $acceptUrl;
    public string $recipientName;
    public string $categoryLabel;
    public string $expiresAt;

    /**
     * Create a new message instance.
     */
    public function __construct(Invitation $invitation, string $plainToken)
    {
        $this->invitation = $invitation;
        $this->acceptUrl = route('invitation.accept', ['token' => $plainToken]);
        $this->recipientName = $invitation->name;
        $this->categoryLabel = $invitation->categoryLabel();
        $this->expiresAt = $invitation->expires_at->format('M d, Y H:i T');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You Have Been Invited to Join TheTechCraft',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.account-invitation',
        );
    }
}
