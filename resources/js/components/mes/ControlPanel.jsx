import { useEffect, useState } from 'react';
import { api } from '../../lib/api';
import { TEMP_ALERT_LIMIT, formatNumber, formatTime } from '../../lib/format';
import { ACTION_HINT, PROBLEM_OPTIONS } from '../../lib/problems';
import Panel from './Panel';

/** Aksi yang wajib menunjuk satu lot produk (sama dengan ControlActionController::LOT_ACTIONS). */
const LOT_ACTIONS = ['HOLD_LOT', 'RELEASE_LOT', 'APPROVE_REWORK'];

const STATE_CHIP = {
    open: { label: 'PERLU KEPUTUSAN', style: 'bg-red-500/20 text-red-200 ring-red-500/50' },
    pending: { label: 'MENUNGGU KONFIRMASI SUPERVISOR', style: 'bg-amber-500/20 text-amber-200 ring-amber-500/50' },
    done: { label: 'SELESAI ✓', style: 'bg-emerald-500/20 text-emerald-200 ring-emerald-500/50' },
};

function lineName(code) {
    return `Line ${Number(code.slice(-2))}`;
}

/** Pesan awal untuk Supervisor. Boleh diubah Direksi. */
function defaultNote(actionType, lot, machine) {
    const lotText = lot ? `Lot ${lot.lot_number}` : 'lot ini';
    const where = lot ? lineName(lot.machine_code) : machine ? machine.code : 'lini terkait';

    return {
        HOLD_LOT: `Tahan pengiriman ${lotText} dan siapkan proses perbaikan di ${where}.`,
        RELEASE_LOT: `${lotText} sudah dicek ulang dan aman. Izinkan pengiriman.`,
        APPROVE_REWORK: `Proses ulang (rework) ${lotText} di ${where}.`,
        STOP_LINE: machine ? `Hentikan ${machine.code} sementara, periksa pemanas, dan lapor setelah suhu kembali normal.` : '',
        PRIORITY_CHANGE: machine ? `Pindahkan pekerjaan yang sedang berjalan di ${machine.code} ke mesin lain.` : '',
        APPROVE_OVERTIME: '',
    }[actionType] ?? '';
}

function ProblemCard({ problem, selected, onSelect }) {
    const chip = STATE_CHIP[problem.state];
    const isQuality = problem.kind === 'quality';

    return (
        <button
            type="button"
            onClick={onSelect}
            className={`rounded-lg border p-3 text-left transition-colors ${
                selected ? 'border-sky-400 bg-sky-500/10' : 'border-slate-700 bg-slate-950/40 hover:border-slate-500'
            }`}
        >
            <span className={`inline-block rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ${chip.style}`}>{chip.label}</span>
            <span className="mt-1.5 block text-sm font-bold text-white">
                {isQuality ? 'Masalah 1 — Warna produk tidak sesuai standar' : 'Masalah 2 — Mesin terlalu panas'}
            </span>
            <span className="mt-0.5 block text-xs leading-snug text-slate-300">
                {isQuality
                    ? `Lot ${problem.lot.lot_number} (${lineName(problem.lot.machine_code)}). Selisih warna ${formatNumber(problem.lot.delta_e)}, batas aman ${formatNumber(problem.lot.delta_e_limit)}.${
                          problem.lot.is_shippable ? ' Produk masih bisa terkirim ke pelanggan.' : ''
                      }`
                    : `${problem.machine.code} sekarang ${formatNumber(problem.machine.barrel_temp)}°C, batas aman ${TEMP_ALERT_LIMIT}°C. Bisa merusak mesin dan warna produk.`}
            </span>
        </button>
    );
}

export default function ControlPanel({ problems, selectedId, onSelect, actionTypes, lots, machines, draft, onSent, onToast }) {
    const problem = problems.find((item) => item.id === selectedId) ?? null;
    const isOther = problem === null;
    const options = problem ? PROBLEM_OPTIONS[problem.kind] : null;

    const [actionType, setActionType] = useState('HOLD_LOT');
    const [lotNumber, setLotNumber] = useState(lots[0]?.lot_number ?? '');
    const [machineCode, setMachineCode] = useState(machines[0]?.code ?? '');
    const [targetReference, setTargetReference] = useState('');
    const [note, setNote] = useState('');
    const [noteEdited, setNoteEdited] = useState(false);
    const [pin, setPin] = useState('');
    const [errors, setErrors] = useState({});
    const [sending, setSending] = useState(false);

    // Ganti masalah: pilih tindakan rekomendasi dan kosongkan isian.
    useEffect(() => {
        setActionType(options ? options[0].code : 'HOLD_LOT');
        setNoteEdited(false);
        setPin('');
        setErrors({});
    }, [selectedId]);

    // "Siapkan HOLD" dari hasil penelusuran lot.
    useEffect(() => {
        if (draft) {
            setActionType(draft.actionType);
            setLotNumber(draft.lotNumber);
            setNoteEdited(false);
        }
    }, [draft]);

    const activeLot = problem?.lot ?? lots.find((lot) => lot.lot_number === lotNumber);
    const activeMachine = problem?.machine ?? machines.find((machine) => machine.code === machineCode);
    const needsLot = LOT_ACTIONS.includes(actionType);
    const needsMachine = actionType === 'STOP_LINE';

    // Pesan otomatis untuk Supervisor, selama belum diketik manual.
    useEffect(() => {
        if (!noteEdited) {
            setNote(defaultNote(actionType, needsLot ? activeLot : null, needsMachine || actionType === 'PRIORITY_CHANGE' ? activeMachine : null));
        }
    }, [actionType, noteEdited, activeLot?.lot_number, activeMachine?.code]);

    const needsTypedTarget = isOther && !needsLot && !needsMachine;
    const canSend = pin.length === 6 && note.trim() !== '' && !sending && (!needsTypedTarget || targetReference.trim() !== '');

    async function submit(event) {
        event.preventDefault();
        setSending(true);
        setErrors({});

        let triggerNote = null;
        if (problem?.kind === 'quality') {
            triggerNote = `Hasil Lab QC HOLD (ΔE = ${problem.lot.delta_e})`;
        } else if (problem?.kind === 'process') {
            triggerNote = `Suhu barrel ${problem.machine.code} ${formatNumber(problem.machine.barrel_temp)}°C > ${TEMP_ALERT_LIMIT}°C`;
        }

        const { ok, json } = await api('/control-actions', {
            method: 'POST',
            body: {
                action_type: actionType,
                lot_number: needsLot ? activeLot?.lot_number : null,
                machine_code: needsMachine ? activeMachine?.code : null,
                target_reference: needsLot || needsMachine ? null : problem ? `Batch yang berjalan di ${problem.machine.code}` : targetReference,
                instruction_note: note,
                trigger_note: triggerNote,
                pin,
            },
        });

        setSending(false);

        if (ok) {
            setPin('');
            setNoteEdited(false);
            onSent(json.data);
            return;
        }

        setErrors(json?.errors ?? {});
        onToast(json?.errors?.pin ? 'PIN salah. Coba lagi.' : (json?.message ?? 'Perintah gagal dikirim.'), 'error');
        if (json?.errors?.pin) {
            setPin('');
        }
    }

    const inputClass = 'mt-1 block w-full rounded-md border border-slate-700 bg-slate-950 px-2 py-1.5 text-sm text-slate-100';

    return (
        <Panel title="Keputusan Direksi" badge={<span className="text-[10px] text-slate-500">Pilih masalah → pilih tindakan → masukkan PIN</span>}>
            <p className="mb-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Langkah 1 — Pilih masalah yang mau ditangani</p>
            <div className="grid gap-2 sm:grid-cols-2">
                {problems.map((item) => (
                    <ProblemCard key={item.id} problem={item} selected={item.id === selectedId} onSelect={() => onSelect(item.id)} />
                ))}
            </div>
            <button
                type="button"
                onClick={() => onSelect('other')}
                className={`mt-2 w-full rounded-md border border-dashed px-3 py-1.5 text-xs ${
                    isOther ? 'border-sky-400 text-sky-200' : 'border-slate-700 text-slate-400 hover:border-slate-500'
                }`}
            >
                Keputusan lain (lepas produk, lembur, atur prioritas, dll.)
            </button>

            {problem && problem.state !== 'open' && (
                <div className={`mt-4 rounded-lg px-4 py-3 text-sm ${problem.state === 'pending' ? 'bg-amber-950/40 text-amber-100' : 'bg-emerald-950/40 text-emerald-100'}`}>
                    {problem.state === 'pending' && (
                        <>
                            Perintah <strong>{problem.action.action_code}</strong> sudah terkirim ke Supervisor. Tinggal menunggu Supervisor menekan tombol
                            konfirmasi di panel sebelah.
                        </>
                    )}
                    {problem.state === 'done' && (
                        <>
                            Selesai. {problem.action ? <>Supervisor mengonfirmasi perintah <strong>{problem.action.action_code}</strong> pukul {formatTime(problem.action.acknowledged_at)} WIB.</> : 'Produk sudah ditahan.'}
                            {problem.kind === 'process' && ' Mesin sudah dihentikan dan mulai mendingin.'}
                            {problem.kind === 'quality' && ' Produk terkunci dan tidak bisa dikirim.'}
                        </>
                    )}
                </div>
            )}

            {(isOther || problem.state === 'open') && (
                <form onSubmit={submit} className="mt-4 space-y-3 text-sm">
                    <p className="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Langkah 2 — Pilih tindakan</p>

                    {isOther ? (
                        <>
                            <select value={actionType} onChange={(event) => { setActionType(event.target.value); setNoteEdited(false); }} className={inputClass}>
                                {Object.entries(actionTypes).map(([code, label]) => (
                                    <option key={code} value={code}>{label}</option>
                                ))}
                            </select>

                            {needsLot && (
                                <label className="block text-xs text-slate-400">
                                    Produk (lot) yang dimaksud
                                    <select value={lotNumber} onChange={(event) => setLotNumber(event.target.value)} className={inputClass}>
                                        {lots.map((lot) => (
                                            <option key={lot.lot_number} value={lot.lot_number}>
                                                {lot.lot_number} ({lot.machine_code}) — {lot.is_shippable ? 'boleh dikirim' : 'sedang ditahan'}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.lot_number && <span className="text-xs text-red-400">{errors.lot_number[0]}</span>}
                                </label>
                            )}

                            {needsMachine && (
                                <label className="block text-xs text-slate-400">
                                    Mesin yang dimaksud
                                    <select value={machineCode} onChange={(event) => setMachineCode(event.target.value)} className={inputClass}>
                                        {machines.map((machine) => (
                                            <option key={machine.code} value={machine.code}>{machine.code} — {machine.name}</option>
                                        ))}
                                    </select>
                                    {errors.machine_code && <span className="text-xs text-red-400">{errors.machine_code[0]}</span>}
                                </label>
                            )}

                            {needsTypedTarget && (
                                <label className="block text-xs text-slate-400">
                                    Untuk apa / siapa?
                                    <input
                                        value={targetReference}
                                        onChange={(event) => setTargetReference(event.target.value)}
                                        placeholder="Contoh: Lembur Line 1, atau Batch Order #BO-1205"
                                        className={inputClass}
                                    />
                                    {errors.target_reference && <span className="text-xs text-red-400">{errors.target_reference[0]}</span>}
                                </label>
                            )}
                        </>
                    ) : (
                        <div className="grid gap-1.5 sm:grid-cols-2">
                            {options.map((option) => (
                                <label
                                    key={option.code}
                                    className={`flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm ${
                                        actionType === option.code ? 'border-sky-500 bg-sky-500/10 text-white' : 'border-slate-700 text-slate-300 hover:border-slate-500'
                                    }`}
                                >
                                    <input
                                        type="radio"
                                        name="action_type"
                                        checked={actionType === option.code}
                                        onChange={() => { setActionType(option.code); setNoteEdited(false); }}
                                        className="accent-sky-500"
                                    />
                                    <span>
                                        {option.label}
                                        {option.recommended && <span className="ml-1.5 rounded bg-emerald-500/20 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-300">DISARANKAN</span>}
                                    </span>
                                </label>
                            ))}
                        </div>
                    )}

                    <p className="rounded-md bg-slate-950/70 px-3 py-2 text-xs leading-relaxed text-slate-300">
                        💡 <strong>Yang akan terjadi:</strong> {ACTION_HINT[actionType]}
                    </p>

                    <label className="block text-xs text-slate-400">
                        Pesan untuk Supervisor (sudah terisi, boleh diubah)
                        <textarea
                            value={note}
                            onChange={(event) => { setNote(event.target.value); setNoteEdited(true); }}
                            rows={2}
                            className={`${inputClass} resize-none`}
                        />
                        {errors.instruction_note && <span className="text-xs text-red-400">{errors.instruction_note[0]}</span>}
                    </label>

                    <p className="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Langkah 3 — Masukkan PIN Anda lalu kirim</p>
                    <div className="flex flex-wrap items-end gap-3">
                        <label className="text-xs text-slate-400">
                            PIN (6 angka)
                            <input
                                type="password"
                                inputMode="numeric"
                                autoComplete="off"
                                maxLength={6}
                                value={pin}
                                onChange={(event) => setPin(event.target.value.replace(/\D/g, ''))}
                                placeholder="••••••"
                                className={`mt-1 block w-36 rounded-md border bg-slate-950 px-3 py-1.5 text-center font-mono text-lg tracking-[0.4em] text-slate-100 ${
                                    errors.pin ? 'border-red-500' : 'border-slate-700'
                                }`}
                            />
                        </label>
                        <button
                            type="submit"
                            disabled={!canSend}
                            className="flex-1 rounded-md bg-sky-600 px-4 py-2 text-sm font-bold text-white hover:bg-sky-500 disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            {sending ? 'Mengirim…' : '🔒 KIRIM PERINTAH KE SUPERVISOR'}
                        </button>
                    </div>
                    {errors.pin && <p className="text-xs text-red-400">PIN salah. Silakan coba lagi.</p>}
                    <p className="text-[11px] text-slate-500">PIN demo: 123456. Perintah yang terkirim tercatat permanen dan tidak bisa dihapus.</p>
                </form>
            )}
        </Panel>
    );
}
