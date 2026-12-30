import EmptyState from '@/components/smokepane/EmptyState';
import React, { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import Spinner from '@/components/elements/Spinner';
import { ServerContext } from '@/state/server';
import http from '@/api/http';
import * as I from '@/components/smokepane/Icons';
import { explain } from './lib';

const keys = ['memory', 'cpu', 'disk', 'databases', 'allocations', 'backups'] as const;
type Key = typeof keys[number];
type Resources = Record<Key, number>;

const labels: Record<Key, string> = { memory: 'Memory', cpu: 'CPU', disk: 'Disk', databases: 'Databases', allocations: 'Network', backups: 'Backups' };
const inputs: Record<Key, string> = { memory: 'Memory (MiB)', cpu: 'CPU (%)', disk: 'Disk (MiB)', databases: 'Databases', allocations: 'Extra ports', backups: 'Backups' };
const icons: Record<Key, typeof I.Server> = { memory: I.Layers, cpu: I.Rocket, disk: I.Archive, databases: I.Database, allocations: I.Network, backups: I.Archive };

const show = (key: Key, v: number) => (key === 'memory' || key === 'disk' ? `${+(v / 1024).toFixed(1)} GiB` : key === 'cpu' ? `${v}%` : `${v}`);

interface Split {
    uuid: string;
    id: string;
    name: string;
    resources: Resources;
}

interface Data {
    is_split: boolean;
    limit: number;
    main: Resources;
    floor: Resources;
    minimum: Resources;
    eggs: { id: number; name: string }[];
    splits: Split[];
}

type Editing = { split?: Split; remove?: boolean };

const Modal = ({ data, editing, base, onClose, onDone }: { data: Data; editing: Editing; base: string; onClose: () => void; onDone: () => void }) => {
    const { split, remove } = editing;
    const ref = useRef<HTMLDialogElement>(null);
    const [name, setName] = useState(split?.name || '');
    const [egg, setEgg] = useState(data.eggs[0]?.id || 0);
    const [values, setValues] = useState<Record<Key, string>>(
        () => keys.reduce((a, k) => ({ ...a, [k]: String(split ? split.resources[k] : data.minimum[k]) }), {} as Record<Key, string>)
    );
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        ref.current?.showModal();
    }, []);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        setError('');
        const body = { name, egg_id: egg, ...keys.reduce((a, k) => ({ ...a, [k]: Number(values[k]) }), {}) };
        const request = remove
            ? http.delete(`${base}/${split!.uuid}`, { timeout: 120000 })
            : http.post(split ? `${base}/${split.uuid}` : base, body, { timeout: 120000 });
        request.then(onDone).catch((e) => (setError(explain(e)), setBusy(false)));
    };

    return (
        <dialog ref={ref} data-size={remove ? 'md' : 'lg'} onCancel={(e) => (e.preventDefault(), !busy && onClose())}>
            <h2>{remove ? `Delete ${split!.name}?` : split ? 'Edit split' : 'New split'}</h2>
            <form onSubmit={submit}>
                {remove ? (
                    <p>Its files, databases and backups are permanently deleted. Its resources return to the main server.</p>
                ) : (
                    <div className={'install-picks'}>
                        <label>
                            Name
                            <input value={name} onChange={(e) => setName(e.target.value)} required maxLength={191} />
                        </label>
                        {!split && (
                            <label>
                                Server type
                                <select value={egg} onChange={(e) => setEgg(Number(e.target.value))}>
                                    {data.eggs.map((e) => (
                                        <option key={e.id} value={e.id}>
                                            {e.name}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        )}
                        {keys.map((k) => {
                            // A new split also needs one port for its own address.
                            const own = !split && k === 'allocations' ? 1 : 0;
                            const max = (split?.resources[k] || 0) + Math.max(0, data.main[k] - data.floor[k] - own);
                            return (
                                <label key={k}>
                                    {inputs[k]}
                                    <input
                                        type={'number'}
                                        required
                                        min={split && values[k] === String(split.resources[k]) ? 0 : data.minimum[k]}
                                        max={Math.max(max, split?.resources[k] || 0)}
                                        value={values[k]}
                                        onChange={(e) => setValues({ ...values, [k]: e.target.value })}
                                    />
                                    <small>Up to {max}</small>
                                </label>
                            );
                        })}
                    </div>
                )}
                {error && <p role={'alert'}>{error}</p>}
                <div className={'dialog-actions'}>
                    <button type={'button'} className={'btn'} onClick={onClose} disabled={busy}>
                        Cancel
                    </button>
                    <button type={'submit'} className={'btn btn-primary'} data-danger={remove ? '' : undefined} disabled={busy}>
                        {busy ? 'Working…' : remove ? 'Delete split' : split ? 'Save split' : 'Create split'}
                    </button>
                </div>
            </form>
        </dialog>
    );
};

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const base = `/api/client/servers/${uuid}/splits`;
    const [data, setData] = useState<Data>();
    const [error, setError] = useState('');
    const [editing, setEditing] = useState<Editing>();

    const load = () =>
        http
            .get(base)
            .then((r) => (setData(r.data), setError('')))
            .catch((e) => setError(explain(e)));

    useEffect(() => {
        load();
    }, [uuid]);

    if (!data) {
        return (
            <ServerContentBlock title={'Server Splitter'}>
                {error ? <p role={'alert'}>{error}</p> : <Spinner size={'large'} centered />}
            </ServerContentBlock>
        );
    }

    const assigned = (k: Key) => data.splits.reduce((a, s) => a + s.resources[k], 0);
    const summary = (of: (k: Key) => number) => `${show('memory', of('memory'))} RAM · ${show('cpu', of('cpu'))} CPU`;
    const full = data.splits.length >= data.limit;

    return (
        <ServerContentBlock title={'Server Splitter'}>
            <div className={'-mt-5 mb-6 flex flex-wrap items-center justify-between gap-3'}>
                <p className={'text-mute'}>Manage server resource splits</p>
                {!data.is_split && (
                    <button type={'button'} className={'btn btn-primary'} disabled={full} onClick={() => setEditing({})}>
                        New split
                    </button>
                )}
            </div>
            {error && <p role={'alert'}>{error}</p>}
            {data.is_split ? (
                <EmptyState icon={'Layers'}>This server is a split. Manage it from its main server.</EmptyState>
            ) : (
                <>
                    <dl className={'split-totals'}>
                        <div>
                            <dt>Server group limits</dt>
                            <dd>{summary((k) => data.main[k] + assigned(k))}</dd>
                        </div>
                        <div>
                            <dt>Assigned to splits</dt>
                            <dd>{summary(assigned)}</dd>
                        </div>
                        <div>
                            <dt>Main server limits</dt>
                            <dd>{summary((k) => data.main[k])}</dd>
                        </div>
                    </dl>
                    <ul className={'split-stats'}>
                        {keys.map((k) => {
                            const Icon = icons[k];
                            const free = Math.max(0, data.main[k] - data.floor[k]);
                            return (
                                <li key={k}>
                                    <Icon size={20} />
                                    <span>
                                        <b>{data.main[k] + assigned(k) === 0 ? 'Disabled' : `${show(k, free)} Available`}</b>
                                        <small>{labels[k]}</small>
                                    </span>
                                </li>
                            );
                        })}
                        <li>
                            <I.Server size={20} />
                            <span>
                                <b>
                                    {data.splits.length} / {data.limit}
                                </b>
                                <small>Splits used</small>
                            </span>
                        </li>
                    </ul>
                    {!data.splits.length ? (
                        <EmptyState icon={'Layers'}>
                            {data.limit ? 'No splits yet. Create one to divide this server.' : 'No splits are assigned to this server. Ask an administrator.'}
                        </EmptyState>
                    ) : (
                        <ul className={'space-y-2'}>
                            {data.splits.map((s) => (
                                <li key={s.uuid} className={'split-row'}>
                                    <div className={'min-w-0 flex-1'}>
                                        <Link to={`/server/${s.id}`} className={'block truncate font-semibold'}>
                                            {s.name}
                                        </Link>
                                        <span className={'text-sm text-mute'}>
                                            {show('memory', s.resources.memory)} RAM · {s.resources.cpu}% CPU · {show('disk', s.resources.disk)} disk
                                        </span>
                                    </div>
                                    <button type={'button'} className={'btn btn-sm'} onClick={() => setEditing({ split: s })}>
                                        Edit
                                    </button>
                                    <button type={'button'} className={'btn btn-sm'} data-danger onClick={() => setEditing({ split: s, remove: true })}>
                                        Delete
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </>
            )}
            {editing && (
                <Modal
                    data={data}
                    editing={editing}
                    base={base}
                    onClose={() => setEditing(undefined)}
                    onDone={() => (setEditing(undefined), load())}
                />
            )}
        </ServerContentBlock>
    );
};
