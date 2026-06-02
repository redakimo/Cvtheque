<?php

namespace App\Events;

use App\Models\Application;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ApplicationStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Application $application) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->application->candidate->user_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'application.status.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'application_id' => $this->application->id,
            'status' => $this->application->status,
            'status_label' => Application::STATUSES[$this->application->status] ?? $this->application->status,
            'job_title' => $this->application->jobOffer->title,
            'company' => $this->application->jobOffer->company->name,
        ];
    }
}
