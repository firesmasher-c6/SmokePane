import ask from '@/components/smokepane/dialog';
import React, { useEffect, useState } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faCheck, faSearch, faTimes, faTrashAlt, faTrashRestore } from '@fortawesome/free-solid-svg-icons';
import http, { httpErrorToHuman } from '@/api/http';
import Spinner from '@/components/elements/Spinner';

interface Item {
    id: string;
    path: string;
    deleted: string;
    expires: string;
}

interface Props {
    uuid: string;
    canRestore: boolean;
    canDelete: boolean;
    onRestored: () => void;
    onClose: () => void;
}

const left = (expires: string) => {
    const hours = Math.ceil((new Date(expires).getTime() - Date.now()) / 3600000);
    return hours <= 0 ? 'Expiring' : hours < 24 ? `${hours}h left` : `${Math.ceil(hours / 24)}d left`;
};

export default ({ uuid, canRestore, canDelete, onRestored, onClose }: Props) => {
    const url = `/api/client/servers/${uuid}/bin`;
    const [items, setItems] = useState<Item[]>();
    const [ready, setReady] = useState(true);
    const [sel, setSel] = useState<string[]>([]);
    const [query, setQuery] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    const load = () =>
        http.get(url).then(({ data }) => {
            setItems(data.items);
            setReady(data.ready);
        });

    useEffect(() => {
        load().catch((e) => {
            setItems([]);
            setError(httpErrorToHuman(e));
        });
    }, []);

    const view = (items || []).filter((i) => i.path.toLowerCase().includes(query.trim().toLowerCase()));
    const picked = view.filter((i) => sel.includes(i.id)).map((i) => i.id);
    const all = view.length > 0 && picked.length === view.length;
    const toggle = (id: string) => {
        setSel((s) => (s.includes(id) ? s.filter((x) => x !== id) : [...s, id]));
    };

    const run = (action: 'restore' | 'delete', ids: string[]) => {
        setBusy(true);
        setError('');
        http.post(`${url}/${action}`, { items: ids })
            .then(({ data }) => {
                if (data.failed.length) {
                    setError(
                        action === 'restore'
                            ? `Could not restore ${data.failed.join(', ')}. Something with that name may already exist.`
                            : `Could not delete ${data.failed.join(', ')}.`
                    );
                }
            })
            .catch((e) => setError(httpErrorToHuman(e)))
            .then(() => {
                setSel([]);
                if (action === 'restore') onRestored();
                return load();
            })
            .catch((e) => setError(httpErrorToHuman(e)))
            .then(() => setBusy(false));
    };

    return (
        <div className={'bin'}>
            <header className={'flex items-center gap-3'}>
                <h2 className={'mr-auto'}>Trash bin</h2>
                <label className={'fm-search'}>
                    <span className={'sr-only'}>Search deleted items</span>
                    <FontAwesomeIcon icon={faSearch} />
                    <input value={query} onChange={(e) => setQuery(e.target.value)} placeholder={'Search…'} />
                </label>
                <button type={'button'} className={'sp-x'} aria-label={'Close'} onClick={onClose}>
                    <FontAwesomeIcon icon={faTimes} />
                </button>
            </header>
            {!ready && (
                <p className={'text-sm text-yellow-300'}>
                    This node is not protecting the trash bin yet, so new deletions are permanent. An administrator needs to restart Wings.
                </p>
            )}
            {error && (
                <p role={'alert'} className={'break-words text-sm text-red-300'}>
                    {error}
                </p>
            )}
            <div className={'bin-row text-xs text-mute'}>
                <button type={'button'} className={'fm-check'} data-on={all} aria-label={'Select all'} onClick={() => setSel(all ? [] : view.map((i) => i.id))}>
                    {all && <FontAwesomeIcon icon={faCheck} />}
                </button>
                <span>Original location</span>
                <span className={'bin-date'}>Deleted</span>
                <span>Time left</span>
            </div>
            <div className={'bin-list'}>
                {!items ? (
                    <Spinner centered />
                ) : !view.length ? (
                    <p className={'px-4 py-14 text-center text-mute'}>{query ? 'Nothing matches your search.' : 'The trash bin is empty.'}</p>
                ) : (
                    view.map((i) => (
                        <div key={i.id} className={'bin-row'} onClick={() => toggle(i.id)}>
                            <button type={'button'} className={'fm-check'} data-on={sel.includes(i.id)} aria-pressed={sel.includes(i.id)} aria-label={`Select ${i.path}`}>
                                {sel.includes(i.id) && <FontAwesomeIcon icon={faCheck} />}
                            </button>
                            <span className={'min-w-0 break-all'}>/{i.path}</span>
                            <span className={'bin-date text-mute'}>{new Date(i.deleted).toLocaleString()}</span>
                            <span className={'text-mute'}>{left(i.expires)}</span>
                        </div>
                    ))
                )}
            </div>
            <footer className={'flex flex-wrap items-center gap-2'}>
                <span className={'mr-auto text-sm text-mute'}>{picked.length} selected</span>
                {canDelete && (
                    <button
                        type={'button'}
                        className={'btn btn-ghost'}
                        data-danger
                        disabled={busy || !picked.length}
                        onClick={() => {
                            const one = picked.length === 1 && view.find((i) => i.id === picked[0]);
                            const name = one ? one.path.split('/').pop()! : `delete ${picked.length} items`;
                            ask({
                                title: one ? `Delete ${name} forever?` : `Delete ${picked.length} items forever?`,
                                message: 'This cannot be undone.',
                                confirm: 'Delete forever',
                                danger: true,
                                type: name,
                            }).then((ok) => ok && run('delete', picked));
                        }}
                    >
                        <FontAwesomeIcon icon={faTrashAlt} /> Delete forever
                    </button>
                )}
                {canRestore && (
                    <button type={'button'} className={'btn btn-primary'} disabled={busy || !picked.length} onClick={() => run('restore', picked)}>
                        <FontAwesomeIcon icon={faTrashRestore} /> {busy ? 'Working…' : 'Restore'}
                    </button>
                )}
            </footer>
        </div>
    );
};
