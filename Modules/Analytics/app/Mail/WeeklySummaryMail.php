<?php

declare(strict_types=1);

namespace Modules\Analytics\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Weekly analytics summary of one site (built by WeeklyReportService; plain arrays only).
 */
class WeeklySummaryMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  array<string, mixed>  $summary
     */
    public function __construct(public array $summary)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->summary['site'].': your week in numbers ('.$this->summary['period'].')');
    }

    public function content(): Content
    {
        return new Content(markdown: 'analytics::mail.weekly-summary', with: ['summary' => $this->summary]);
    }
}
