<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Perintah kontrol baru dari Direksi untuk Supervisor Shift 1.
 */
class ControlActionDispatched implements ShouldBroadcastNow
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $controlAction
     * @param  array<string, mixed>  $auditLog
     * @param  array<string, mixed>|null  $lot
     * @param  array<string, mixed>|null  $machine
     */
    public function __construct(
        public array $controlAction,
        public array $auditLog,
        public ?array $lot,
        public ?array $machine,
        public string $alertMessage,
    ) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel('supervisor.shift.1')];
    }

    public function broadcastAs(): string
    {
        return 'ControlActionDispatched';
    }
}
