<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationStatusUpdatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Application Update: ' . $this->application->jobListing->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.application-status-updated',
            with: [
                'applicantName' => $this->application->user->name,
                'jobTitle' => $this->application->jobListing->title,
                'companyName' => $this->application->jobListing->company->name,
                'status' => $this->application->status,
            ],
        );
    }
}
