<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewApplicationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Application: ' . $this->application->jobListing->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-application',
            with: [
                'employerName' => $this->application->jobListing->company->user->name,
                'jobTitle' => $this->application->jobListing->title,
                'applicantName' => $this->application->user->name,
                'applicantEmail' => $this->application->user->email,
                'coverLetter' => $this->application->cover_letter,
            ],
        );
    }
}
