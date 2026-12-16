import { Head } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import AlertBanner from '../../components/mes/AlertBanner';
import AuditTable from '../../components/mes/AuditTable';
import ControlPanel from '../../components/mes/ControlPanel';
import Header from '../../components/mes/Header';
import MachineCard from '../../components/mes/MachineCard';
import SupervisorPanel from '../../components/mes/SupervisorPanel';
import Toasts from '../../components/mes/Toasts';
import TraceabilityPanel from '../../components/mes/TraceabilityPanel';
import { TEMP_ALERT_LIMIT } from '../../lib/format';
import { deriveProblems } from '../../lib/problems';

const TABS = [
    { key: 'dashboard', label: 'Dashboard' },
    { key: 'kontrol', label: 'Keputusan' },
    { key: 'trace', label: 'Telusur Lot' },
];

/** Kartu bermasalah (QC HOLD / suhu tinggi / DOWN) tampil paling atas, sesuai slide 12. */
function sortByPriority(machines) {
    const rank = (machine) => {
        if (machine.status === 'QC_HOLD' || machine.status === 'DOWN' || machine.barrel_temp > TEMP_ALERT_LIMIT) {
            return 0;
        }

        return machine.status === 'CHANGEOVER' ? 1 : 2;
    };

    return [...machines].sort((a, b) => rank(a) - rank(b) || a.code.localeCompare(b.code));
}

export default function Dashboard({ machines: initialMachines, kpi: initialKpi, lots: initialLots, controlActions: initialActions, auditLogs: initialAudit, actionTypes, quickChips }) {
    const [machines, setMachines] = useState(initialMachines);
    const [kpi, setKpi] = useState(initialKpi);
    const [lots, setLots] = useState(initialLots);
    const [controlActions, setControlActions] = useState(initialActions);
    const [auditLogs, setAuditLogs] = useState(initialAudit);
    const [connection, setConnection] = useState('connecting');
    const [lastTickAt, setLastTickAt] = useState(null);
    const [toasts, setToasts] = useState([]);
    const [tab, setTab] = useState('dashboard');
    const [draft, setDraft] = useState(null);
    const [selectedProblemId, setSelectedProblemId] = useState(() => deriveProblems(initialLots, initialMachines, initialActions)[0]?.id ?? 'other');
    const [freshAuditIds, setFreshAuditIds] = useState(new Set());

    // Id yang sudah diproses, supaya respons POST dan siaran Reverb tidak dihitung dua kali.
    const seenActionIds = useRef(new Set(initialActions.map((action) => action.id)));
    const seenAckIds = useRef(new Set(initialActions.filter((action) => action.status === 'ACKNOWLEDGED').map((action) => action.id)));
    const seenAuditIds = useRef(new Set(initialAudit.map((log) => log.id)));

    const showToast = useCallback((message, tone = 'info') => {
        const id = crypto.randomUUID();

        setToasts((current) => [...current, { id, message, tone }]);
        setTimeout(() => setToasts((current) => current.filter((toast) => toast.id !== id)), 6000);
    }, []);

    const addAuditLog = useCallback((log) => {
        if (seenAuditIds.current.has(log.id)) {
            return;
        }

        seenAuditIds.current.add(log.id);
        setAuditLogs((current) => [log, ...current].slice(0, 20));
        setFreshAuditIds((current) => new Set(current).add(log.id));
    }, []);

    const applyDispatched = useCallback((payload) => {
        const action = payload.controlAction;

        if (seenActionIds.current.has(action.id)) {
            return;
        }

        seenActionIds.current.add(action.id);
        setControlActions((current) => [action, ...current].slice(0, 15));
        addAuditLog(payload.auditLog);

        if (payload.lot) {
            setLots((current) => current.map((lot) => (lot.id === payload.lot.id ? payload.lot : lot)));
        }

        if (payload.machine) {
            setMachines((current) => current.map((machine) => (machine.id === payload.machine.id ? { ...machine, ...payload.machine } : machine)));
        }

        showToast(payload.alertMessage ?? payload.alert_message ?? 'Alert GoWA WhatsApp terkirim ke Supervisor Shift 1', 'success');
    }, [addAuditLog, showToast]);

    const applyAcknowledged = useCallback((payload) => {
        const action = payload.controlAction;

        setControlActions((current) => current.map((item) => (item.id === action.id ? action : item)));
        addAuditLog(payload.auditLog);

        // Stop Lini yang dikonfirmasi mengubah status mesin menjadi DOWN.
        if (payload.machine) {
            setMachines((current) => current.map((machine) => (machine.id === payload.machine.id ? { ...machine, ...payload.machine } : machine)));
        }

        if (!seenAckIds.current.has(action.id)) {
            seenAckIds.current.add(action.id);
            showToast(`✓ ${action.action_code} dikonfirmasi ${action.acknowledged_by}. Loop kontrol tertutup.`, 'success');
        }
    }, [addAuditLog, showToast]);

    useEffect(() => {
        const echo = window.Echo;
        const pusherConnection = echo.connector.pusher.connection;
        const onStateChange = ({ current }) => setConnection(current);

        setConnection(pusherConnection.state);
        pusherConnection.bind('state_change', onStateChange);

        echo.channel('factory.telemetry').listen('.PlcTelemetryUpdated', (event) => {
            setMachines(event.machines);
            setKpi(event.kpi);
            setLastTickAt(new Date());
        });

        echo.channel('supervisor.shift.1')
            .listen('.ControlActionDispatched', applyDispatched)
            .listen('.ControlActionAcknowledged', applyAcknowledged);

        return () => {
            pusherConnection.unbind('state_change', onStateChange);
            echo.leave('factory.telemetry');
            echo.leave('supervisor.shift.1');
        };
    }, [applyDispatched, applyAcknowledged]);

    const problems = useMemo(() => deriveProblems(lots, machines, controlActions), [lots, machines, controlActions]);

    function openProblem(problemId) {
        setSelectedProblemId(problemId);
        setTab('kontrol');
    }

    // Dari hasil penelusuran lot: siapkan keputusan menahan lot tertentu.
    function prepareHold(lotNumber) {
        setDraft({ actionType: 'HOLD_LOT', lotNumber, at: Date.now() });
        setSelectedProblemId('other');
        setTab('kontrol');
    }

    // Setelah perintah terkirim, pindah ke masalah berikutnya yang masih perlu keputusan.
    function handleSent(data) {
        applyDispatched(data);

        const next = problems.find((problem) => problem.state === 'open' && problem.id !== selectedProblemId);
        if (next) {
            setSelectedProblemId(next.id);
        }
    }

    const sortedMachines = useMemo(() => sortByPriority(machines), [machines]);
    const visible = (key) => (tab === key ? 'block' : 'hidden') + ' lg:block';

    return (
        <>
            <Head title="MES Live Control — PT Warna Polimer Nusantara" />
            <Toasts toasts={toasts} />

            <div className="flex min-h-screen w-full min-w-0 flex-col overflow-x-hidden pb-14 lg:h-screen lg:pb-0">
                <Header kpi={kpi} connection={connection} lastTickAt={lastTickAt} />
                <AlertBanner problems={problems} onOpenProblem={openProblem} />

                <main className="grid min-h-0 min-w-0 flex-1 gap-3 p-3 lg:grid-rows-[auto_minmax(0,1.45fr)_minmax(0,1fr)]">
                    <section className={visible('dashboard')}>
                        <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            {sortedMachines.map((machine) => (
                                <MachineCard key={machine.code} machine={machine} />
                            ))}
                        </div>
                    </section>

                    <section className="grid min-h-0 gap-3 lg:grid-cols-2 lg:[&>*]:h-full">
                        <div className={`h-full min-h-0 ${visible('kontrol')}`}>
                            <ControlPanel
                                problems={problems}
                                selectedId={selectedProblemId}
                                onSelect={setSelectedProblemId}
                                actionTypes={actionTypes}
                                lots={lots}
                                machines={machines}
                                draft={draft}
                                onSent={handleSent}
                                onToast={showToast}
                            />
                        </div>
                        <div className={`h-full min-h-0 ${visible('kontrol')}`}>
                            <SupervisorPanel controlActions={controlActions} onAcknowledged={applyAcknowledged} onToast={showToast} />
                        </div>
                    </section>

                    <section className="grid min-h-0 gap-3 lg:grid-cols-2 lg:[&>*]:h-full">
                        <div className={`h-full min-h-0 ${visible('trace')}`}>
                            <TraceabilityPanel quickChips={quickChips} onPrepareHold={prepareHold} />
                        </div>
                        <div className={`h-full min-h-0 ${visible('trace')}`}>
                            <AuditTable auditLogs={auditLogs} freshIds={freshAuditIds} />
                        </div>
                    </section>
                </main>

                <nav className="fixed inset-x-0 bottom-0 z-40 grid grid-cols-3 border-t border-slate-800 bg-slate-900 lg:hidden">
                    {TABS.map((item) => (
                        <button
                            key={item.key}
                            type="button"
                            onClick={() => setTab(item.key)}
                            className={`py-3 text-xs font-semibold ${tab === item.key ? 'text-sky-300' : 'text-slate-400'}`}
                        >
                            {item.label}
                        </button>
                    ))}
                </nav>
            </div>
        </>
    );
}
