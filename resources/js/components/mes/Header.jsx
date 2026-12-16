import { formatNumber } from '../../lib/format';

const CONNECTION = {
    connected: { label: 'REVERB LIVE STREAMING', color: 'text-emerald-400', pulse: true },
    connecting: { label: 'MENGHUBUNGKAN KE REVERB…', color: 'text-amber-400', pulse: true },
    unavailable: { label: 'REVERB TERPUTUS', color: 'text-red-400', pulse: false },
    disconnected: { label: 'REVERB TERPUTUS', color: 'text-red-400', pulse: false },
    failed: { label: 'REVERB TERPUTUS', color: 'text-red-400', pulse: false },
};

export default function Header({ kpi, connection, lastTickAt }) {
    const state = CONNECTION[connection] ?? CONNECTION.connecting;

    return (
        <header className="flex flex-col gap-2 border-b border-slate-800 bg-slate-900 px-4 py-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 className="text-sm font-bold tracking-wide text-white sm:text-base">
                    PT WARNA POLIMER NUSANTARA — MES LIVE CONTROL
                </h1>
                <p className="text-[11px] text-slate-400">
                    Prototipe demo • data dari simulator PLC, bukan mesin sungguhan
                </p>
            </div>

            <div className="flex flex-wrap items-center gap-x-6 gap-y-1 text-xs">
                <span className={`font-semibold ${state.color}`}>
                    <span className={state.pulse ? 'mes-pulse' : ''}>●</span> {state.label}
                    {lastTickAt && connection === 'connected' && (
                        <span className="ml-2 font-normal text-slate-500">
                            update {lastTickAt.toLocaleTimeString('id-ID', { hour12: false })}
                        </span>
                    )}
                </span>
                <span className="font-semibold text-slate-100">
                    SHIFT 1: {formatNumber(kpi.actual_ton)} / {formatNumber(kpi.target_ton)} Ton ({formatNumber(kpi.percent)}%)
                </span>
                <span className="font-semibold text-slate-100">OEE: {formatNumber(kpi.oee_percent)}%</span>
            </div>
        </header>
    );
}
