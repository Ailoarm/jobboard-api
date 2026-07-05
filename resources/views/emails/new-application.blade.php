<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #2563eb; color: white; padding: 20px; border-radius: 8px 8px 0 0; }
        .content { background: #f9fafb; padding: 24px; border: 1px solid #e5e7eb; }
        .footer { padding: 16px; text-align: center; color: #6b7280; font-size: 14px; }
        .badge { display: inline-block; background: #dbeafe; color: #1d4ed8; padding: 4px 12px; border-radius: 999px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="margin:0">New Application Received</h2>
        </div>
        <div class="content">
            <p>Hi <strong>{{ $employerName }}</strong>,</p>
            <p>You have a new application for your job posting:</p>
            <p><strong>Job:</strong> {{ $jobTitle }}</p>
            <p><strong>Applicant:</strong> {{ $applicantName }}</p>
            <p><strong>Email:</strong> {{ $applicantEmail }}</p>
            @if($coverLetter)
            <p><strong>Cover Letter:</strong></p>
            <blockquote style="border-left: 3px solid #2563eb; padding-left: 12px; color: #555;">
                {{ $coverLetter }}
            </blockquote>
            @endif
            <p>Log in to your dashboard to review the application and download the CV.</p>
        </div>
        <div class="footer">
            <p>JobBoard &mdash; Portfolio Project</p>
        </div>
    </div>
</body>
</html>
