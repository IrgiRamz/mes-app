import { useState } from 'react';
import { api } from '../../lib/api';
import { formatNumber } from '../../lib/format';
import Panel from './Panel';

function StatusBadge({ lot }) {
    return (
        <span
            className={`rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ${
                lot.is_shippable ? 'bg-emerald-500/15 text-emerald-300 ring-emerald-500/40' : 'bg-red-500/15 text-red-300 ring-red-500/40'
            }`}
        >
            {lot.qc_status} • {lot.is_shippable ? 'BOLEH KIRIM' : 'TIDAK BOLEH KIRIM'}
        </span>
    );
}

export default function TraceabilityPanel({ quickChips, onPrepareHold }) {
    const [query, setQuery] = useState('');
    const [result, setResult] = useState(null);
    const [error, setError] = useState(null);
    const [loading, setLoading] = useState(false);

    async function search(keyword) {
        const term = keyword.trim();

        if (!term) {
            return;
        }

        setQuery(term);
        setLoading(true);
        setError(null);

        const { ok, json } = await api(`/traceability/search?q=${encodeURIComponent(term)}`);

        setLoading(false);

        if (ok) {
            setResult(json.data);
        } else {
            setResult(null);
            setError(json?.message ?? 'Pencarian gagal.');
        }
    }

    return (
        <Panel title="Telusur Asal-Usul Lot" badge={<span className="text-[10px] text-slate-500">Dua arah</span>}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    search(query);
                }}
                className="flex gap-2"
            >
                <input
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                    placeholder="Ketik nomor lot, contoh: FG-20261213-08"
                    className="min-w-0 flex-1 rounded-md border border-slate-700 bg-slate-950 px-3 py-1.5 font-mono text-sm text-slate-100"
                />
                <button type="submit" disabled={loading} className="rounded-md bg-sky-600 px-4 py-1.5 text-sm font-bold text-white hover:bg-sky-500 disabled:opacity-50">
                    Cari
                </button>
            </form>

            <div className="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-slate-500">
                Coba klik:
                {quickChips.map((chip) => (
                    <button
                        key={chip}
                        type="button"
                        onClick={() => search(chip)}
                        className="rounded-full border border-slate-600 px-2.5 py-0.5 font-mono text-slate-200 hover:border-sky-400 hover:text-sky-300"
                    >
                        {chip}
                    </button>
                ))}
            </div>

            <p className="mt-2 text-[11px] leading-snug text-slate-500">
                <strong className="text-slate-400">FG-…</strong> = lot produk jadi (lihat bahan apa saja yang dipakai).{' '}
                <strong className="text-slate-400">PIG-… / RM-…</strong> = lot bahan baku (lihat produk mana saja yang memakainya).
            </p>

            {error && <p className="mt-3 rounded-md border border-red-500/40 bg-red-950/40 px-3 py-2 text-sm text-red-200">{error}</p>}

            {result?.direction === 'BACKWARD' && (
                <div className="mes-new-row mt-3 space-y-3 text-sm">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="font-mono text-base font-bold text-white">⬅️ Dari produk jadi: {result.lot.lot_number}</p>
                        <span className="text-[11px] text-emerald-400">⚡ {formatNumber(result.query_ms, 2)} ms</span>
                    </div>
                    <StatusBadge lot={result.lot} />
                    <dl className="grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-slate-300">
                        <div><dt className="inline text-slate-500">Mesin: </dt><dd className="inline">{result.lot.machine_code} ({result.lot.machine_name})</dd></div>
                        <div><dt className="inline text-slate-500">Shift: </dt><dd className="inline">{result.lot.shift}</dd></div>
                        <div><dt className="inline text-slate-500">Batch order: </dt><dd className="inline">{result.lot.batch_order_no}</dd></div>
                        <div><dt className="inline text-slate-500">Formula: </dt><dd className="inline font-mono">{result.lot.formula_code}</dd></div>
                        <div>
                            <dt className="inline text-slate-500">Selisih warna: </dt>
                            <dd className={`inline font-mono ${result.lot.delta_e > result.lot.delta_e_limit ? 'font-bold text-red-400' : ''}`}>
                                {formatNumber(result.lot.delta_e)} <span className="text-slate-500">(batas aman {formatNumber(result.lot.delta_e_limit)})</span>
                            </dd>
                        </div>
                        <div><dt className="inline text-slate-500">Kekentalan leleh (MFI): </dt><dd className="inline font-mono">{formatNumber(result.lot.mfi)}</dd></div>
                    </dl>
                    <table className="w-full text-left text-xs">
                        <thead className="text-[10px] uppercase text-slate-500">
                            <tr><th className="py-1">Bahan baku yang dipakai</th><th>Jenis</th><th className="text-right">Berat (kg)</th></tr>
                        </thead>
                        <tbody>
                            {result.materials.map((material) => (
                                <tr key={material.lot_number} className="border-t border-slate-800">
                                    <td className="py-1 font-mono text-slate-100">{material.lot_number}</td>
                                    <td className="text-slate-400">{material.material_name}</td>
                                    <td className="text-right font-mono">{formatNumber(material.actual_kg, 2)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {result?.direction === 'FORWARD' && (
                <div className="mes-new-row mt-3 space-y-3 text-sm">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="font-mono text-base font-bold text-white">➡️ Dari bahan baku: {result.material.lot_number}</p>
                        <span className="text-[11px] text-emerald-400">⚡ {formatNumber(result.query_ms, 2)} ms</span>
                    </div>
                    <p className="text-xs text-slate-300">
                        {result.material.material_name} ({result.material.material_type}) • lot supplier {result.material.supplier_lot_no}
                    </p>
                    <p className={`rounded-md px-3 py-2 text-xs ${result.need_hold_count > 0 ? 'bg-amber-950/60 text-amber-200' : 'bg-emerald-950/40 text-emerald-200'}`}>
                        {result.affected_lots.length} lot produk jadi memakai bahan ini.{' '}
                        {result.need_hold_count > 0
                            ? `${result.need_hold_count} lot masih boleh dikirim — sebaiknya segera ditahan.`
                            : 'Semua lot tersebut sudah ditahan.'}
                    </p>
                    <ul className="space-y-1.5">
                        {result.affected_lots.map((lot) => (
                            <li key={lot.lot_number} className="flex flex-wrap items-center justify-between gap-2 rounded-md bg-slate-950/60 px-3 py-1.5 text-xs">
                                <span>
                                    <span className="font-mono text-slate-100">{lot.lot_number}</span>
                                    <span className="ml-2 text-slate-500">{lot.machine_code} • {lot.shift} • selisih warna {formatNumber(lot.delta_e)}</span>
                                </span>
                                <span className="flex items-center gap-2">
                                    <StatusBadge lot={lot} />
                                    {lot.is_shippable && (
                                        <button
                                            type="button"
                                            onClick={() => onPrepareHold(lot.lot_number)}
                                            className="rounded border border-red-500/60 px-2 py-0.5 text-[10px] font-bold text-red-300 hover:bg-red-500/10"
                                        >
                                            Tahan lot ini
                                        </button>
                                    )}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {!result && !error && <p className="mt-6 text-center text-xs text-slate-500">Klik salah satu nomor di atas untuk melihat hasilnya dalam sekejap.</p>}
        </Panel>
    );
}
