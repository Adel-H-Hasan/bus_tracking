<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class RefreshDashboard implements ShouldBroadcastNow
{
    public function __construct(private string $channel, private ?string $reason = null) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel($this->channel)];
    }

    public function broadcastAs(): string
    {
        return 'dashboard.changed';
    }

    public function broadcastWith(): array
    {
        return $this->reason ? ['reason' => $this->reason] : [];
    }

    public static function send(string $channel, ?string $reason = null): void
    {
        try {
            event(new self($channel, $reason));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
