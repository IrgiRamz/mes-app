<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Supervisor sudah menekan ACKNOWLEDGE: loop kontrol tertutup.
 */
class ControlActionAcknowledged implements ShouldBroadcastNow
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $controlAction
     * @param  array<string, mixed>  $auditLog
     * @param  array<string, mixed>|null  $machine  Terisi bila konfirmasi mengubah status mesin (Stop Lini).
     */
    public function __construct(public array $controlAction, public array $auditLog, public ?array $machine = null) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel('supervisor.shift.1')];
    }

    public function broadcastAs(): string
    {
        return 'ControlActionAcknowledged';
    }
}
