import EmptyState from '@/components/smokepane/EmptyState';
import React, { useEffect, useMemo, useState } from 'react';
import * as I from '@/components/smokepane/Icons';
import InstallModal, { Build } from './InstallModal';
import { explain } from './lib';

export interface Project {
    id: string;
    title: string;
    text: string;
    icon?: string;
    downloads: number;
}

export interface Release {
    games: string[];
    label: string;
    value: any;
}

const picker = (load: () => Promise<Release[]>) => {
    let cache: Promise<Release[]> | undefined;
    const all = () => (cache = cache || load());
    return {
        versions: async () =>
            Array.from(new Set((await all()).reduce<string[]>((a, r) => a.concat(r.games), []))).sort((a, b) =>
                b.localeCompare(a, undefined, { numeric: true })
            ),
        builds: async (v: string) => (await all()).filter((r) => r.games.includes(v)),
    };
};

interface Props {
    releases: (p: Project, source: string) => Promise<Release[]>;
    sources: Record<string, (query: string) => Promise<Project[]>>;
    kind: 'plugin' | 'modpack';
    install: (p: Project, build: Build, progress: (s: string) => void, version: string, key: string) => Promise<string>;
    installed: string[];
    uninstall: (key: string) => Promise<void>;
}

export default ({ sources, releases, install, installed, uninstall, kind }: Props) => {
    const [confirm, setConfirm] = useState('');
    const [removing, setRemoving] = useState('');
    const [failed, setFailed] = useState('');
    const [source, setSource] = useState(Object.keys(sources)[0]);
    const [query, setQuery] = useState('');
    const [items, setItems] = useState<Project[]>();
    const [picked, setPicked] = useState<Project>();
    const [error, setError] = useState('');
    const [attempt, setAttempt] = useState(0);
    // One release list per opened project, kept across re-renders.
    const releaseList = useMemo(() => picked && picker(() => releases(picked, source)), [picked]);
    const Kind = kind === 'plugin' ? I.Puzzle : I.Package;

    const remove = (key: string) => {
        if (confirm !== key) return setConfirm(key);
        setConfirm('');
        setFailed('');
        setRemoving(key);
        uninstall(key)
            .catch((e) => setFailed(explain(e)))
            .then(() => setRemoving(''));
    };

    useEffect(() => {
        let live = true;
        setItems(undefined);
        setError('');
        const timer = setTimeout(() => {
            sources[source](query)
                .then((r) => live && setItems(r))
                .catch((e) => live && (setItems([]), setError(explain(e))));
        }, 350);
        return () => {
            live = false;
            clearTimeout(timer);
        };
    }, [source, query, attempt]);

    return (
        <>
            <div className={'mb-4 flex flex-wrap items-center gap-3'}>
                {Object.keys(sources).length > 1 &&
                    Object.keys(sources).map((s) => (
                        <button key={s} type={'button'} className={'filter-chip'} aria-pressed={source === s} onClick={() => setSource(s)}>
                            {s}
                        </button>
                    ))}
                <input aria-label={'Search'} placeholder={`Search ${source}`} value={query} onChange={(e) => setQuery(e.target.value)} className={'max-w-xs'} />
            </div>
            {failed && <p role={'alert'}>Uninstall failed: {failed}</p>}
            {error ? (
                <div role={'alert'} className={'flex flex-wrap items-center justify-between gap-3'}>
                    <span>{error}</span>
                    <button type={'button'} className={'btn btn-sm addon-btn'} onClick={() => setAttempt(attempt + 1)}>
                        <I.Restart /> Retry
                    </button>
                </div>
            ) : !items ? (
                <div className={'space-y-2'} aria-label={'Searching'}>
                    {[0, 1, 2, 3].map((n) => (
                        <div key={n} className={'addon-skeleton'} />
                    ))}
                </div>
            ) : !items.length ? (
                <EmptyState icon={'Search'}>Nothing found. Try another search.</EmptyState>
            ) : (
                <ul className={'addon-list glass divide-y divide-white/[0.07] overflow-hidden rounded-panel'}>
                    {items.map((p) => (
                        <li key={p.id} className={'flex items-center gap-4 px-4 py-4'}>
                            {p.icon ? (
                                <img src={p.icon} alt={''} loading={'lazy'} className={'addon-icon'} />
                            ) : (
                                <span className={'addon-icon'}>
                                    <Kind size={22} />
                                </span>
                            )}
                            <div className={'min-w-0 flex-1'}>
                                <div className={'flex items-center gap-2'}>
                                    <h3 className={'truncate'}>{p.title}</h3>
                                    {installed.includes(`${source}:${p.id}`) && (
                                        <span className={'flex shrink-0 items-center gap-1 text-xs font-medium text-green-400'}>
                                            <I.Check size={12} /> Installed
                                        </span>
                                    )}
                                </div>
                                <p className={'truncate text-sm text-mute'}>{p.text}</p>
                                <small className={'flex items-center gap-1 text-mute'}>
                                    <I.Download size={12} /> {p.downloads.toLocaleString()}
                                </small>
                            </div>
                            {installed.includes(`${source}:${p.id}`) ? (
                                <button
                                    type={'button'}
                                    className={'btn btn-sm addon-btn text-red-300'}
                                    disabled={!!removing}
                                    onClick={() => remove(`${source}:${p.id}`)}
                                    onBlur={() => setConfirm('')}
                                >
                                    {removing === `${source}:${p.id}`
                                        ? 'Removing…'
                                        : confirm === `${source}:${p.id}`
                                        ? 'Confirm uninstall'
                                        : 'Uninstall'}
                                </button>
                            ) : (
                                <button type={'button'} className={'btn btn-sm addon-btn'} onClick={() => setPicked(p)}>
                                    <I.Download size={14} /> Install
                                </button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
            {picked && (
                <InstallModal
                    title={picked.title}
                    icon={picked.icon ? <img src={picked.icon} alt={''} /> : <Kind size={22} />}
                    body={
                        <p>
                            {kind === 'plugin'
                                ? `Download this plugin from ${source} into /plugins.`
                                : 'Install this modpack? Files with the same names are overwritten, so back up first.'}
                        </p>
                    }
                    picker={releaseList!}
                    run={(progress, version, build) => install(picked, build, progress, version, `${source}:${picked.id}`)}
                    onClose={() => setPicked(undefined)}
                />
            )}
        </>
    );
};
