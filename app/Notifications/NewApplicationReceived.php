<?php

namespace App\Notifications;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Application $application) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $candidate = $this->application->candidate->user;

        return (new MailMessage)
            ->subject("Nouvelle candidature - {$this->application->jobOffer->title}")
            ->greeting("Bonjour,")
            ->line("Vous avez reçu une nouvelle candidature de **{$candidate->full_name}** pour l'offre **{$this->application->jobOffer->title}**.")
            ->when($this->application->matching_score, fn ($m) =>
                $m->line("Score de matching : **{$this->application->matching_score}/100**")
            )
            ->action('Voir la candidature', route('recruiter.applications.show', $this->application))
            ->line('Bonne chance dans votre processus de recrutement !');
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'new_application',
            'application_id' => $this->application->id,
            'candidate_name' => $this->application->candidate->user->full_name,
            'job_title' => $this->application->jobOffer->title,
            'matching_score' => $this->application->matching_score,
        ];
    }
}
