import { formatDateTime } from '../../lib/format';
import { AUDIT_LABEL } from '../../lib/problems';
import Panel from './Panel';

const EVENT_TONE = {
    CONTROL_ACTION_ISSUED: 'text-sky-300',
    CONTROL_ACTION_ACKNOWLEDGED: 'text-emerald-300',
};

export default function AuditTable({ auditLogs, freshIds }) {
    return (
        <Panel
            title="Catatan Aktivitas (Audit Trail)"
            badge={<span className="rounded-full bg-slate-800 px-2 py-0.5 text-[10px] font-semibold text-slate-300">🔒 Tidak bisa diubah / dihapus</span>}
        >
            <table className="w-full text-left text-xs">
                <thead className="sticky top-0 bg-slate-900 text-[10px] uppercase text-slate-500">
                    <tr>
                        <th className="py-1 pr-2">Kapan</th>
                        <th className="pr-2">Siapa</th>
                        <th className="pr-2">Kejadian</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    {auditLogs.map((log) => (
                        <tr key={log.id} className={`border-t border-slate-800 align-top ${freshIds.has(log.id) ? 'mes-new-row bg-sky-500/5' : ''}`}>
                            <td className="whitespace-nowrap py-1.5 pr-2 font-mono text-slate-400">{formatDateTime(log.created_at)}</td>
                            <td className="pr-2 text-slate-200">
                                {log.actor_name}
                                <span className="block text-[10px] text-slate-500">{log.actor_role} • {log.ip_address}</span>
                            </td>
                            <td className={`pr-2 text-xs font-semibold ${EVENT_TONE[log.event_type] ?? 'text-slate-300'}`}>
                                {AUDIT_LABEL[log.event_type] ?? log.event_type}
                                <span className="block font-mono text-[9px] font-normal text-slate-600">{log.event_type}</span>
                            </td>
                            <td className="text-slate-300">{log.description}</td>
                        </tr>
                    ))}
                    {auditLogs.length === 0 && (
                        <tr><td colSpan={4} className="py-4 text-center text-slate-500">Belum ada catatan. Setiap perintah dan konfirmasi akan tercatat di sini.</td></tr>
                    )}
                </tbody>
            </table>
        </Panel>
    );
}
