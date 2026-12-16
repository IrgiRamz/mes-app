<?php

namespace App\Models;

use Database\Factories\ControlActionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'action_code', 'action_type', 'target_reference', 'issued_by', 'instruction_note',
    'trigger_note', 'status', 'acknowledged_by', 'acknowledged_at',
])]
class ControlAction extends Model
{
    /** @use HasFactory<ControlActionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const STATUS_PENDING_ACK = 'PENDING_ACK';

    public const STATUS_ACKNOWLEDGED = 'ACKNOWLEDGED';

    /**
     * Jenis aksi kontrol (slide 12). Hanya instruksi kerja, tidak pernah menulis setpoint PLC.
     *
     * @var array<string, string>
     */
    public const ACTION_TYPES = [
        'HOLD_LOT' => 'Hold Lot (Kunci Pengiriman Gudang)',
        'RELEASE_LOT' => 'Release Lot (Izinkan Kirim)',
        'APPROVE_REWORK' => 'Setujui Rework Produk',
        'PRIORITY_CHANGE' => 'Ubah Prioritas Batch Order',
        'STOP_LINE' => 'Instruksi Stop Lini (Ke Supervisor)',
        'APPROVE_OVERTIME' => 'Setujui Lembur Shift',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['acknowledged_at' => 'datetime', 'created_at' => 'datetime'];
    }
}
