const WIB = 'Asia/Jakarta';

export function formatNumber(value, digits = 1) {
    return Number(value ?? 0).toLocaleString('id-ID', {
        minimumFractionDigits: digits,
        maximumFractionDigits: digits,
    });
}

export function formatTime(iso) {
    if (!iso) {
        return '-';
    }

    return new Date(iso).toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
        timeZone: WIB,
    }).replace(':', '.');
}

export function formatDateTime(iso) {
    if (!iso) {
        return '-';
    }

    return new Date(iso).toLocaleString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
        timeZone: WIB,
    });
}

/** Suhu di atas batas ini ditampilkan merah (spesifikasi UI). */
export const TEMP_ALERT_LIMIT = 220;
