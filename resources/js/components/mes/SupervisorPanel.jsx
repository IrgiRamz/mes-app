import { useState } from 'react';
import { api } from '../../lib/api';
import { formatTime } from '../../lib/format';
import Panel from './Panel';

export default function SupervisorPanel({ controlActions, onAcknowledged, onToast }) {
    const [busyId, setBusyId] = useState(null);

    const pending = controlActions.filter((action) => action.status === 'PENDING_ACK');
    const history = controlActions.filter((action) => action.status === 'ACKNOWLEDGED');

    async function acknowledge(action) {
        setBusyId(action.id);

        const { ok, json } = await api(`/control-actions/${action.id}/acknowledge`, { method: 'POST' });

        setBusyId(null);

        if (ok) {
            onAcknowledged(json.data);
            return;
        }

        onToast(json?.message ?? 'Konfirmasi gagal.', 'error');
    }

    return (
        <Panel
            title="Layar Supervisor — Instruksi Baru dari Direksi"
            badge={
                pending.length > 0 ? (
                    <span className="mes-pulse rounded-full bg-red-500/20 px-2 py-0.5 text-[10px] font-bold text-red-300">
                        🔔 {pending.length} MENUNGGU
                    </span>
                ) : (
                    <span className="text-[10px] text-slate-500">Shift 1</span>
                )
            }
        >
            {pending.length === 0 && <p className="rounded-md border border-dashed border-slate-700 px-3 py-4 text-center text-xs text-slate-500">Belum ada instruksi baru. Instruksi dari Direksi akan muncul di sini secara otomatis.</p>}

            <div className="space-y-3">
                {pending.map((action) => (
                    <article key={action.id} className="mes-new-row rounded-lg border border-red-500/50 bg-red-950/30 p-3">
                        <p className="text-xs font-bold text-red-200">
                            🔔 PERINTAH DIREKSI (#{action.action_code})
                        </p>
                        <p className="mt-0.5 text-[11px] text-slate-400">
                            {formatTime(action.created_at)} WIB • {action.action_label} • {action.target_reference}
                        </p>
                        <p className="mt-2 text-sm italic text-slate-100">“{action.instruction_note}”</p>
                        {action.trigger_note && <p className="mt-1 text-[11px] text-slate-400">Penyebab: {action.trigger_note}</p>}
                        <p className="mt-2 text-[11px] font-semibold text-amber-300">Status: MENUNGGU KONFIRMASI ANDA</p>
                        <button
                            type="button"
                            onClick={() => acknowledge(action)}
                            disabled={busyId === action.id}
                            className="mt-2 w-full rounded-md bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-500 disabled:opacity-50"
                        >
                            {busyId === action.id ? 'Memproses…' : '✓ SAYA TERIMA & AKAN JALANKAN (ACKNOWLEDGE)'}
                        </button>
                    </article>
                ))}
            </div>

            <h3 className="mb-2 mt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Instruksi yang sudah dikonfirmasi (Shift 1)</h3>
            <ul className="space-y-1.5 text-xs">
                {history.map((action) => (
                    <li key={action.id} className="mes-new-row rounded-md bg-slate-950/60 px-3 py-1.5 text-slate-300">
                        <span className="text-emerald-400">✓</span> #{action.action_code} {action.action_label}
                        <span className="block text-[11px] text-slate-500">
                            {action.target_reference} • Dikonfirmasi pukul {formatTime(action.acknowledged_at)} WIB
                        </span>
                    </li>
                ))}
                {history.length === 0 && <li className="text-slate-500">Belum ada riwayat.</li>}
            </ul>
        </Panel>
    );
}
