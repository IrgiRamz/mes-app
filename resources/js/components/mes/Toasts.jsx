const TONE = {
    success: 'border-emerald-500/60 bg-emerald-950 text-emerald-100',
    info: 'border-sky-500/60 bg-sky-950 text-sky-100',
    error: 'border-red-500/60 bg-red-950 text-red-100',
};

export default function Toasts({ toasts }) {
    return (
        <div className="pointer-events-none fixed right-3 top-3 z-50 flex w-80 max-w-[calc(100vw-1.5rem)] flex-col gap-2">
            {toasts.map((toast) => (
                <div
                    key={toast.id}
                    className={`mes-new-row rounded-lg border px-4 py-3 text-sm shadow-lg ${TONE[toast.tone] ?? TONE.info}`}
                >
                    {toast.message}
                </div>
            ))}
        </div>
    );
}
