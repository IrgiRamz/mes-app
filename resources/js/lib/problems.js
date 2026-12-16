import { TEMP_ALERT_LIMIT } from './format';

/**
 * Aksi yang ditawarkan untuk tiap jenis masalah. Yang pertama = rekomendasi (terpilih otomatis).
 * Masalah kualitas melindungi produk jadi. Masalah proses melindungi mesin yang sedang berjalan.
 */
export const PROBLEM_OPTIONS = {
    quality: [
        { code: 'HOLD_LOT', label: 'Tahan pengiriman produk', recommended: true },
        { code: 'APPROVE_REWORK', label: 'Setujui diolah ulang (rework)' },
    ],
    process: [
        { code: 'STOP_LINE', label: 'Hentikan mesin sementara', recommended: true },
        { code: 'PRIORITY_CHANGE', label: 'Pindahkan pekerjaan ke mesin lain' },
    ],
};

/** Penjelasan singkat "apa yang akan terjadi" untuk tiap tindakan, dalam bahasa awam. */
export const ACTION_HINT = {
    HOLD_LOT: 'Produk ini dikunci. Gudang tidak bisa mengirimnya ke pelanggan sampai Anda melepasnya. Supervisor diminta menyiapkan perbaikan.',
    RELEASE_LOT: 'Produk dilepas dan boleh dikirim ke pelanggan lagi.',
    APPROVE_REWORK: 'Produk diproses ulang agar warnanya sesuai. Supervisor akan menjalankannya di lini.',
    PRIORITY_CHANGE: 'Supervisor diminta mengubah urutan atau memindahkan pekerjaan ke mesin lain.',
    STOP_LINE: 'Supervisor diminta mematikan mesin sementara dan memeriksa pemanasnya. Aplikasi ini tidak mengendalikan mesin langsung; yang menjalankan adalah orang di lapangan.',
    APPROVE_OVERTIME: 'Supervisor diminta menjalankan lembur pada shift ini.',
};

/** Nama kejadian audit dalam bahasa awam. */
export const AUDIT_LABEL = {
    CONTROL_ACTION_ISSUED: 'Perintah dikirim',
    CONTROL_ACTION_ACKNOWLEDGED: 'Perintah dikonfirmasi',
};

/** Label status mesin: kode asli + arti dalam bahasa awam. */
export const MACHINE_STATUS_LABEL = {
    RUN: 'RUN • Berjalan',
    CHANGEOVER: 'CHANGEOVER • Ganti warna',
    QC_HOLD: 'QC HOLD • Ditahan QC',
    DOWN: 'DOWN • Berhenti',
};

/** Perintah terbaru (daftar sudah terurut terbaru dulu) dengan jenis dan target tertentu. */
function findAction(actions, type, needle) {
    return actions.find((action) => action.action_type === type && action.target_reference.includes(needle));
}

function stateOf(action) {
    if (!action) {
        return 'open';
    }

    return action.status === 'PENDING_ACK' ? 'pending' : 'done';
}

/**
 * Daftar masalah aktif, dihitung dari data lot, mesin, dan perintah yang ada.
 * state: open (belum ditangani) | pending (menunggu ACKNOWLEDGE) | done (selesai).
 */
export function deriveProblems(lots, machines, controlActions) {
    const problems = [];

    lots
        .filter((lot) => lot.qc_status === 'HOLD' && lot.delta_e > lot.delta_e_limit)
        .forEach((lot) => {
            const action = findAction(controlActions, 'HOLD_LOT', lot.lot_number);

            problems.push({
                id: `quality:${lot.lot_number}`,
                kind: 'quality',
                state: action ? stateOf(action) : lot.is_shippable ? 'open' : 'done',
                lot,
                action,
            });
        });

    machines.forEach((machine) => {
        const action = findAction(controlActions, 'STOP_LINE', machine.code);

        if (machine.barrel_temp > TEMP_ALERT_LIMIT || action) {
            problems.push({
                id: `process:${machine.code}`,
                kind: 'process',
                state: stateOf(action),
                machine,
                action,
            });
        }
    });

    const rank = { open: 0, pending: 1, done: 2 };

    return problems.sort((a, b) => rank[a.state] - rank[b.state]);
}
