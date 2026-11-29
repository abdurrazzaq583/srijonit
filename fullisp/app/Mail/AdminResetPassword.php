<?php

namespace App\Mail;

use App\Models\Admin;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminResetPassword extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Admin $admin,
        public string $token,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset Your Password - Hotspot Manager',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.admin-reset-password',
            with: [
                'resetUrl' => route('admin.reset-password', $this->token),
                'adminName' => $this->admin->full_name ?? $this->admin->username,
            ],
        );
    }
}
