import { TEMP_ALERT_LIMIT, formatNumber } from '../../lib/format';

/**
 * Banner untuk masalah yang belum ditangani Direksi. Klik membuka masalah itu di panel kontrol.
 */
export default function AlertBanner({ problems, onOpenProblem }) {
    const open = problems.filter((problem) => problem.state === 'open');

    if (open.length === 0) {
        return null;
    }

    return (
        <div className="space-y-1 px-3 pt-3">
            {open.map((problem) =>
                problem.kind === 'quality' ? (
                    <button
                        key={problem.id}
                        type="button"
                        onClick={() => onOpenProblem(problem.id)}
                        className="flex w-full flex-col items-start gap-1 rounded-lg border border-red-500/60 bg-red-950/60 px-4 py-2 text-left text-sm text-red-100 hover:bg-red-950 sm:flex-row sm:items-center sm:justify-between sm:gap-3"
                    >
                        <span>
                            ⚠️ <strong>MASALAH 1:</strong> Warna produk Lot #{problem.lot.lot_number} (Line {Number(problem.lot.machine_code.slice(-2))}) tidak
                            sesuai standar dan belum ditahan.
                        </span>
                        <span className="text-xs text-red-300 sm:shrink-0">Tap untuk ambil keputusan →</span>
                    </button>
                ) : (
                    <button
                        key={problem.id}
                        type="button"
                        onClick={() => onOpenProblem(problem.id)}
                        className="mes-pulse flex w-full flex-col items-start gap-1 rounded-lg border border-amber-500/60 bg-amber-950/50 px-4 py-2 text-left text-sm text-amber-100 hover:bg-amber-950 sm:flex-row sm:items-center sm:justify-between sm:gap-3"
                    >
                        <span>
                            🌡️ <strong>MASALAH 2:</strong> Mesin {problem.machine.code} terlalu panas ({formatNumber(problem.machine.barrel_temp)}°C, batas aman{' '}
                            {TEMP_ALERT_LIMIT}°C).
                        </span>
                        <span className="text-xs text-amber-300 sm:shrink-0">Tap untuk ambil keputusan →</span>
                    </button>
                ),
            )}
        </div>
    );
}
