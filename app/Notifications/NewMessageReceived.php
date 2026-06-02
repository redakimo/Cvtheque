<?php

namespace App\Notifications;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewMessageReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Message $message) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Nouveau message de {$this->message->sender->full_name}")
            ->greeting("Bonjour,")
            ->line("{$this->message->sender->full_name} vous a envoyé un message.")
            ->line("**\"{$this->message->body}\"**")
            ->action('Répondre', route('messages.show', $this->message->conversation_id));
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'new_message',
            'message_id' => $this->message->id,
            'sender_name' => $this->message->sender->full_name,
            'conversation_id' => $this->message->conversation_id,
            'preview' => \Str::limit($this->message->body, 100),
        ];
    }
}
