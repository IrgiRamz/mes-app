/**
 * Kartu panel generik: judul + isi yang bisa di-scroll.
 */
export default function Panel({ title, badge, className = '', children }) {
    return (
        <section className={`flex h-full min-h-0 flex-col rounded-xl border border-slate-800 bg-slate-900/70 ${className}`}>
            <header className="flex items-center justify-between gap-2 border-b border-slate-800 px-4 py-2.5">
                <h2 className="text-xs font-semibold uppercase tracking-wider text-slate-300">{title}</h2>
                {badge}
            </header>
            <div className="min-h-0 flex-1 overflow-y-auto p-4">{children}</div>
        </section>
    );
}
