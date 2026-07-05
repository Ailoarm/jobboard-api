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
        .status-accepted { color: #16a34a; font-weight: bold; }
        .status-rejected { color: #dc2626; font-weight: bold; }
        .status-reviewed { color: #d97706; font-weight: bold; }
        .status-pending  { color: #6b7280; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="margin:0">Application Status Update</h2>
        </div>
        <div class="content">
            <p>Hi <strong>{{ $applicantName }}</strong>,</p>
            <p>Your application status has been updated.</p>
            <p><strong>Job:</strong> {{ $jobTitle }}</p>
            <p><strong>Company:</strong> {{ $companyName }}</p>
            <p><strong>New Status:</strong>
                <span class="status-{{ $status }}">{{ ucfirst($status) }}</span>
            </p>
            @if($status === 'accepted')
            <p>Congratulations! The employer is interested in your profile. They may reach out to you soon.</p>
            @elseif($status === 'rejected')
            <p>Thank you for your interest. Unfortunately, you were not selected for this position. Keep applying!</p>
            @elseif($status === 'reviewed')
            <p>Good news — your application is being reviewed by the employer.</p>
            @endif
        </div>
        <div class="footer">
            <p>JobBoard &mdash; Portfolio Project</p>
        </div>
    </div>
</body>
</html>
