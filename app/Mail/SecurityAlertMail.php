<?php

namespace App\Mail;

use App\Models\SecurityEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SecurityAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public SecurityEvent $event;
    public string $alertTitle;
    public string $alertMessage;
    public string $actionTaken;

    /**
     * Create a new message instance.
     */
    public function __construct(SecurityEvent $event, ?string $customTitle = null, ?string $customMessage = null, ?string $actionTaken = null)
    {
        $this->event = $event;

        if ($event->event_type === 'login_threshold_exceeded') {
            $this->alertTitle = $customTitle ?: 'TheTechCraft Security Alert - Login Threshold Exceeded';
            $this->alertMessage = $customMessage ?: 'Multiple failed authentication attempts have been detected.';
            $this->actionTaken = $actionTaken ?: 'Temporary login restriction applied (15 minutes).';
        } elseif ($event->event_type === 'suspicious_ip_activity') {
            $this->alertTitle = $customTitle ?: 'TheTechCraft Security Alert - Repeated Authentication Attempts';
            $this->alertMessage = $customMessage ?: 'Repeated unsuccessful authentication attempts have been detected from a source IP.';
            $this->actionTaken = $actionTaken ?: 'Security event recorded for administrator review.';
        } else {
            $this->alertTitle = $customTitle ?: 'TheTechCraft Security Alert - ' . ucwords(str_replace('_', ' ', $event->event_type));
            $this->alertMessage = $customMessage ?: 'A suspicious security event has been detected on the platform.';
            $this->actionTaken = $actionTaken ?: 'Security event logged in operations monitoring.';
        }
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->alertTitle,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.security-alert',
        );
    }
}

