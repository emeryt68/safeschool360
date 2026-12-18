<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** F-14: zdarzenie zawiera wyłącznie identyfikator powiadomienia. */
class InboxUpdated implements ShouldBroadcastNow
{
    public function __construct(public int $userId, public string $notificationId) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('users.'.$this->userId);
    }

    public function broadcastAs(): string
    {
        return 'inbox.updated';
    }

    public function broadcastWith(): array
    {
        return ['id' => $this->notificationId];
    }
}
