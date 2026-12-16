import { TEMP_ALERT_LIMIT, formatNumber } from '../../lib/format';
import { MACHINE_STATUS_LABEL } from '../../lib/problems';

const STATUS_STYLE = {
    RUN: { badge: 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/40', border: 'border-slate-800', bar: 'bg-emerald-500' },
    CHANGEOVER: { badge: 'bg-amber-500/15 text-amber-300 ring-amber-500/40', border: 'border-amber-700/50', bar: 'bg-amber-500' },
    QC_HOLD: { badge: 'bg-red-500/15 text-red-300 ring-red-500/40', border: 'border-red-600/70', bar: 'bg-red-500' },
    DOWN: { badge: 'bg-slate-500/20 text-slate-300 ring-slate-500/40', border: 'border-slate-600', bar: 'bg-slate-500' },
};

export default function MachineCard({ machine }) {
    const style = STATUS_STYLE[machine.status] ?? STATUS_STYLE.DOWN;
    const isHot = machine.barrel_temp > TEMP_ALERT_LIMIT;
    const lineNumber = Number(machine.code.slice(-2));

    return (
        <article className={`rounded-xl border bg-slate-900/70 p-4 transition-colors ${isHot ? 'border-red-500' : style.border}`}>
            <div className="flex items-start justify-between gap-2">
                <div>
                    <p className="text-xs font-semibold uppercase tracking-wide text-slate-400">
                        Line {String(lineNumber).padStart(2, '0')} — {machine.name}
                    </p>
                    <p className="font-mono text-[11px] text-slate-500">{machine.formula_code}</p>
                </div>
                <span className={`rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1 ${style.badge}`}>
                    {MACHINE_STATUS_LABEL[machine.status] ?? machine.status}
                </span>
            </div>

            <dl className="mt-3 grid grid-cols-3 gap-2 text-center">
                <div>
                    <dt className="text-[10px] uppercase text-slate-500">Suhu barrel</dt>
                    <dd className={`font-mono text-lg font-bold ${isHot ? 'mes-pulse text-red-400' : 'text-slate-100'}`}>
                        {formatNumber(machine.barrel_temp)}°C
                    </dd>
                </div>
                <div>
                    <dt className="text-[10px] uppercase text-slate-500">Tekanan</dt>
                    <dd className="font-mono text-lg font-bold text-slate-100">{formatNumber(machine.melt_pressure)}</dd>
                    <span className="text-[10px] text-slate-500">bar</span>
                </div>
                <div>
                    <dt className="text-[10px] uppercase text-slate-500">Hasil produksi</dt>
                    <dd className="font-mono text-lg font-bold text-slate-100">{formatNumber(machine.output_rate_kgh, 0)}</dd>
                    <span className="text-[10px] text-slate-500">kg/jam</span>
                </div>
            </dl>

            <p className="mt-2 min-h-4 truncate text-[11px] text-slate-400">
                {isHot ? `⚠ Suhu melewati batas aman ${TEMP_ALERT_LIMIT}°C` : (machine.status_note ?? '')}
            </p>

            <div className="mt-1">
                <div className="flex justify-between text-[10px] text-slate-400">
                    <span>Capaian target shift</span>
                    <span className="font-mono">
                        {formatNumber(machine.actual_shift_kg, 0)} / {formatNumber(machine.target_shift_kg, 0)} kg ({formatNumber(machine.progress_percent)}%)
                    </span>
                </div>
                <div className="mt-1 h-2 overflow-hidden rounded-full bg-slate-800">
                    <div
                        className={`h-full rounded-full transition-all duration-1000 ease-linear ${style.bar}`}
                        style={{ width: `${machine.progress_percent}%` }}
                    />
                </div>
            </div>
        </article>
    );
}
