<?php

namespace App\Events;

use App\Support\RealtimeSync;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The one event every real-time sync trigger uses. It carries topic names,
 * never a record — the client always refetches the authoritative state from
 * the server rather than trusting anything in this payload. See
 * {@see RealtimeSync}, which is what actually fires this.
 */
class SyncBroadcast implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /** @param  array<int, string>  $topics */
    public function __construct(
        public string $channelName,
        public array $topics,
    ) {}

    public function broadcastOn(): Channel
    {
        return new PrivateChannel($this->channelName);
    }

    public function broadcastAs(): string
    {
        return 'sync';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'topics' => $this->topics,
            'at' => now()->toIso8601String(),
        ];
    }
}
