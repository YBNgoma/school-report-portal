<?php

namespace App\Notifications;

use App\Models\ReportBatch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "Your class PDF is ready" notification with the download link.
 */
class BulkReportsReady extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly ReportBatch $batch)
    {
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Class reports are ready'))
            ->greeting(__('The reports for :class are ready.', ['class' => $this->batch->schoolClass->name]))
            ->line(__('All report cards for one term are combined into a single PDF file.'))
            ->action(__('Download the PDF'), route('reports.bulk.download', $this->batch));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'report_batch_id' => $this->batch->id,
            'term_id' => $this->batch->term_id,
            'school_class_id' => $this->batch->school_class_id,
        ];
    }
}
