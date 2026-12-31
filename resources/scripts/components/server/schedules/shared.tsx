import React, { useEffect, useRef, useState } from 'react';
import http, { httpErrorToHuman } from '@/api/http';

export interface Task {
    id: number;
    sequence_id: number;
    action: 'command' | 'power' | 'backup';
    payload: string;
    time_offset: number;
    continue_on_failure: boolean;
}

export interface Schedule {
    id: number;
    name: string;
    cron: { minute: string; hour: string; day_of_month: string; month: string; day_of_week: string };
    is_active: boolean;
    is_processing: boolean;
    only_when_online: boolean;
    last_run_at: string | null;
    next_run_at: string | null;
    relationships?: { tasks: { data: { attributes: Task }[] } };
}

export const when = (value: string | null) => (value ? new Date(value).toLocaleString() : 'Never');
export const cronText = (c: Schedule['cron']) => `${c.minute} ${c.hour} ${c.day_of_month} ${c.month} ${c.day_of_week}`;
export const state = (s: Schedule) => (s.is_processing ? 'Processing' : s.is_active ? 'Active' : 'Inactive');

export const Modal = ({ title, onClose, onSubmit, submit, children }: {
    title: string;
    submit: string;
    onClose: () => void;
    onSubmit: () => Promise<unknown>;
    children: React.ReactNode;
}) => {
    const ref = useRef<HTMLDialogElement>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        (ref.current as any)?.showModal();
    }, []);

    return (
        <dialog ref={ref} className={'sp-form'} onCancel={(e) => (e.preventDefault(), onClose())} aria-label={title}>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    setBusy(true);
                    setError('');
                    onSubmit()
                        .then(onClose)
                        .catch((err) => {
                            setError(httpErrorToHuman(err));
                            setBusy(false);
                        });
                }}
            >
                <h2>{title}</h2>
                {error && (
                    <p role={'alert'} className={'text-sm text-red-300'}>
                        {error}
                    </p>
                )}
                {children}
                <footer className={'flex justify-end gap-2'}>
                    <button type={'button'} className={'btn btn-ghost'} onClick={onClose}>
                        Cancel
                    </button>
                    <button type={'submit'} className={'btn btn-primary'} disabled={busy}>
                        {submit}
                    </button>
                </footer>
            </form>
        </dialog>
    );
};

const Check = ({ label, checked, onChange }: { label: string; checked: boolean; onChange: (v: boolean) => void }) => (
    <label className={'sp-check'}>
        <input type={'checkbox'} checked={checked} onChange={(e) => onChange(e.target.checked)} />
        {label}
    </label>
);

export const ScheduleForm = ({ url, schedule, onClose, onSaved }: {
    url: string;
    schedule?: Schedule;
    onClose: () => void;
    onSaved: () => void;
}) => {
    const [form, setForm] = useState({
        name: schedule?.name || '',
        ...(schedule?.cron || { minute: '*/5', hour: '*', day_of_month: '*', month: '*', day_of_week: '*' }),
        only_when_online: schedule ? schedule.only_when_online : true,
        is_active: schedule ? schedule.is_active : true,
    });
    const set = (key: string, value: string | boolean) => setForm((f) => ({ ...f, [key]: value }));
    const fields = [['minute', 'Minute'], ['hour', 'Hour'], ['day_of_month', 'Day of month'], ['month', 'Month'], ['day_of_week', 'Day of week']] as const;

    return (
        <Modal
            title={schedule ? 'Edit schedule' : 'Create schedule'}
            submit={'Save'}
            onClose={onClose}
            onSubmit={() => http.post(schedule ? `${url}/${schedule.id}` : url, form).then(onSaved)}
        >
            <label>
                Name
                <input required value={form.name} onChange={(e) => set('name', e.target.value)} />
            </label>
            <div className={'sp-cron'}>
                {fields.map(([key, label]) => (
                    <label key={key}>
                        {label}
                        <input required value={form[key]} onChange={(e) => set(key, e.target.value)} />
                    </label>
                ))}
            </div>
            <p className={'text-sm text-mute'}>Cron syntax: * means every, */5 every fifth, 1,15 a list, 1-5 a range.</p>
            <Check label={'Only run when the server is online'} checked={form.only_when_online} onChange={(v) => set('only_when_online', v)} />
            <Check label={'Schedule enabled'} checked={form.is_active} onChange={(v) => set('is_active', v)} />
        </Modal>
    );
};

export const TaskForm = ({ url, task, onClose, onSaved }: { url: string; task?: Task; onClose: () => void; onSaved: () => void }) => {
    const [action, setAction] = useState<Task['action']>(task?.action || 'command');
    const [payload, setPayload] = useState(task?.payload || '');
    const [offset, setOffset] = useState(task?.time_offset || 0);
    const [keepGoing, setKeepGoing] = useState(task?.continue_on_failure || false);

    return (
        <Modal
            title={task ? 'Edit task' : 'New task'}
            submit={'Save'}
            onClose={onClose}
            onSubmit={() =>
                http
                    .post(`${url}/tasks${task ? `/${task.id}` : ''}`, {
                        action,
                        payload,
                        time_offset: offset,
                        continue_on_failure: keepGoing,
                    })
                    .then(onSaved)
            }
        >
            <label>
                Action
                <select
                    value={action}
                    onChange={(e) => {
                        const next = e.target.value as Task['action'];
                        setAction(next);
                        setPayload(next === 'power' ? 'start' : '');
                    }}
                >
                    <option value={'command'}>Send command</option>
                    <option value={'power'}>Power action</option>
                    <option value={'backup'}>Create backup</option>
                </select>
            </label>
            {action === 'power' ? (
                <label>
                    Power action
                    <select value={payload} onChange={(e) => setPayload(e.target.value)}>
                        <option value={'start'}>Start</option>
                        <option value={'restart'}>Restart</option>
                        <option value={'stop'}>Stop</option>
                        <option value={'kill'}>Kill</option>
                    </select>
                </label>
            ) : (
                <label>
                    {action === 'command' ? 'Command' : 'Ignored files (one per line, optional)'}
                    <textarea rows={action === 'command' ? 2 : 4} required={action === 'command'} value={payload} onChange={(e) => setPayload(e.target.value)} />
                </label>
            )}
            <label>
                Delay after the previous task (seconds)
                <input type={'number'} min={0} max={900} required value={offset} onChange={(e) => setOffset(Number(e.target.value))} />
            </label>
            <Check label={'Continue if this task fails'} checked={keepGoing} onChange={setKeepGoing} />
        </Modal>
    );
};
