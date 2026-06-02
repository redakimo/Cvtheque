<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApplicationStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Application $application) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $statusLabel = Application::STATUSES[$this->application->status] ?? $this->application->status;

        return (new MailMessage)
            ->subject(__('notifications.application_status_changed', ['job' => $this->application->jobOffer->title]))
            ->greeting(__('notifications.hello', ['name' => $notifiable->first_name]))
            ->line(__('notifications.application_status_body', [
                'status' => $statusLabel,
                'job' => $this->application->jobOffer->title,
                'company' => $this->application->jobOffer->company->name,
            ]))
            ->action(__('notifications.view_application'), route('candidate.applications.show', $this->application))
            ->line(__('notifications.footer'));
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'application_status_changed',
            'application_id' => $this->application->id,
            'status' => $this->application->status,
            'job_title' => $this->application->jobOffer->title,
            'company' => $this->application->jobOffer->company->name,
        ];
    }
}
