<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class MesAuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_log_hanya_bisa_dibuat(): void
    {
        $audit = AuditLog::factory()->create(['description' => 'awal']);

        $this->assertDatabaseHas('audit_logs', ['id' => $audit->id, 'description' => 'awal']);
    }

    public function test_audit_log_tidak_bisa_diubah(): void
    {
        $audit = AuditLog::factory()->create(['description' => 'awal']);

        $this->expectException(LogicException::class);

        $audit->update(['description' => 'diubah']);
    }

    public function test_audit_log_tidak_bisa_dihapus(): void
    {
        $audit = AuditLog::factory()->create();

        try {
            $audit->delete();
            $this->fail('Audit log seharusnya tidak bisa dihapus.');
        } catch (LogicException) {
            $this->assertDatabaseHas('audit_logs', ['id' => $audit->id]);
        }
    }
}
