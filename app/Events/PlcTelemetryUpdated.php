<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Telemetri 4 extruder PLC, disiarkan tiap tick simulator ke channel factory.telemetry.
 */
class PlcTelemetryUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    /**
     * @param  array<int, array<string, mixed>>  $machines
     * @param  array<string, mixed>  $kpi
     */
    public function __construct(public array $machines, public array $kpi) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [new Channel('factory.telemetry')];
    }

    public function broadcastAs(): string
    {
        return 'PlcTelemetryUpdated';
    }
}
