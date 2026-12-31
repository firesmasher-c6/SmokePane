import ask from '@/components/smokepane/dialog';
import React, { useEffect, useMemo, useRef, useState } from 'react';
import { ServerContext } from '@/state/server';
import { usePermissions } from '@/plugins/usePermissions';
import loadDirectory from '@/api/server/files/loadDirectory';
import getFileContents from '@/api/server/files/getFileContents';
import saveFileContents from '@/api/server/files/saveFileContents';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import Spinner from '@/components/elements/Spinner';
import * as I from '@/components/smokepane/Icons';
import { Blank, PageHead, SearchBox } from './PageHead';
import { explain } from './lib';
import { Field, parse, quote, unquote, update } from './configParser';

const CONFIG = /\.(properties|ya?ml|toml|json|conf|cfg|ini|txt)$/i;
// Player data and logs are not settings.
const SKIP = /^(usercache|usernamecache|ops|whitelist|banned-players|banned-ips|version_history)\.|\.log\./i;

const Motd = ({ text }: { text: string }) => {
    const colors = '000000 0000aa 00aa00 00aaaa aa0000 aa00aa ffaa00 aaaaaa 555555 5555ff 55ff55 55ffff ff5555 ff55ff ffff55 ffffff'.split(' ');
    let color = 'aaaaaa';
    let bold = false;
    const decoded = text.replace(/\\u00a7/gi, '§').replace(/\\n/g, '\n');
    return (
        <pre className={'motd-preview'} aria-label={'MOTD preview'}>
            {decoded.split(/(§.|\n)/).map((part, i) => {
                if (part === '\n') {
                    color = 'aaaaaa';
                    bold = false;
                    return '\n';
                }
                if (part[0] === '§') {
                    const code = part[1].toLowerCase();
                    const index = '0123456789abcdef'.indexOf(code);
                    if (index >= 0) {
                        color = colors[index];
                        bold = false;
                    } else if (code === 'l') bold = true;
                    else if (code === 'r') {
                        color = 'aaaaaa';
                        bold = false;
                    }
                    return null;
                }
                return (
                    <span key={i} style={{ color: `#${color}`, fontWeight: bold ? 700 : 400 }}>
                        {part}
                    </span>
                );
            })}
        </pre>
    );
};

const Row = ({ field, disabled, onChange }: { field: Field; disabled: boolean; onChange: (v: string) => void }) => {
    const { text, quote: mark } = unquote(field.value);
    const bool = /^(true|false)$/i.test(text) && !mark;
    const on = text.toLowerCase() === 'true';
    return (
        <label className={'config-row'}>
            <span className={'break-all font-mono text-[13px]'}>{field.path}</span>
            {bool ? (
                <button
                    type={'button'}
                    role={'switch'}
                    aria-checked={on}
                    aria-label={field.path}
                    className={'sp-switch'}
                    disabled={disabled}
                    onClick={() => onChange(on ? 'false' : 'true')}
                >
                    <i />
                    {on ? 'true' : 'false'}
                </button>
            ) : (
                <input value={text} disabled={disabled} onChange={(e) => onChange(quote(e.target.value, mark))} />
            )}
        </label>
    );
};

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const [canSave] = usePermissions(['file.update']);
    const [files, setFiles] = useState<string[]>();
    const [file, setFile] = useState('');
    const [path, setPath] = useState('');
    const [saved, setSaved] = useState<string>();
    const [text, setText] = useState('');
    const [raw, setRaw] = useState(false);
    const [search, setSearch] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [done, setDone] = useState(false);

    const [filter, setFilter] = useState('');
    const latest = useRef('');

    useEffect(() => {
        const list = (dir: string) =>
            loadDirectory(uuid, dir)
                .then((all) => all.map((f) => ({ ...f, path: `${dir}/${f.name}`.replace(/^\/+/, '') })))
                .catch(() => []);
        (async () => {
            const root = await list('/');
            const found = [...root];
            const plugins = await list('/plugins');
            found.push(...(await list('/config')), ...plugins);
            // One level inside each plugin folder, a few at a time to stay under the rate limit.
            const folders = plugins.filter((f) => !f.isFile).slice(0, 60);
            for (let i = 0; i < folders.length; i += 4) {
                (await Promise.all(folders.slice(i, i + 4).map((f) => list(`/${f.path}`)))).forEach((x) => found.push(...x));
            }
            const names = found.filter((f) => f.isFile && f.size < 512 * 1024 && CONFIG.test(f.name) && !SKIP.test(f.name)).map((f) => f.path);
            setFiles(names);
            if (names.includes('server.properties')) open('server.properties');
        })();
    }, [uuid]);

    const dirty = saved !== undefined && text !== saved;

    function open(name: string) {
        latest.current = name;
        setFile(name);
        setSaved(undefined);
        setError('');
        setSearch('');
        setRaw(false);
        setDone(false);
        setBusy(true);
        getFileContents(uuid, `/${name}`)
            .then((content) => {
                if (latest.current !== name) return;
                const value = typeof content === 'string' ? content : JSON.stringify(content, null, 2);
                setSaved(value);
                setText(value);
            })
            .catch((e) => latest.current === name && setError(explain(e)))
            .then(() => latest.current === name && setBusy(false));
    }

    const choose = (name: string) => {
        if (!name) return;
        if (!dirty) return void open(name);
        ask({ title: 'Discard your unsaved changes?', confirm: 'Discard', danger: true }).then((ok) => ok && open(name));
    };

    const save = () => {
        setBusy(true);
        setError('');
        saveFileContents(uuid, `/${file}`, text)
            .then(() => {
                setSaved(text);
                setDone(true);
            })
            .catch((e) => setError(explain(e)))
            .then(() => setBusy(false));
    };

    const fields = useMemo(() => (saved === undefined ? [] : parse(file, text)), [file, text, saved]);
    const shown = fields.filter((f) => f.path.toLowerCase().includes(search.toLowerCase()));
    const motd = file === 'server.properties' ? fields.find((f) => f.path === 'motd') : undefined;
    const asRaw = raw || !fields.length;

    useEffect(() => {
        if (!dirty) return;
        const warn = (e: BeforeUnloadEvent) => {
            e.preventDefault();
            e.returnValue = '';
        };
        window.addEventListener('beforeunload', warn);
        return () => window.removeEventListener('beforeunload', warn);
    }, [dirty]);

    const groups: Record<string, string[]> = {};
    (files || [])
        .filter((f) => f.toLowerCase().includes(filter.trim().toLowerCase()))
        .forEach((f) => {
            const dir = f.slice(0, f.lastIndexOf('/') + 1) || '/';
            (groups[dir] = groups[dir] || []).push(f);
        });

    return (
        <ServerContentBlock title={'Configs'}>
            {error && <p role={'alert'}>{error}</p>}
            <div className={'sp-split sp-split-left'}>
                <aside className={'panel sp-sticky min-w-0 space-y-3'}>
                    <h3 className={'sp-title'}>
                        <I.Folder />
                        Config files
                    </h3>
                    {!files ? (
                        <Spinner centered />
                    ) : (
                        <>
                            <SearchBox value={filter} label={'Search files'} onChange={setFilter} />
                            <div className={'sp-list'}>
                                {Object.entries(groups).map(([dir, list]) => (
                                    <div key={dir}>
                                        <p className={'sp-group'}>
                                            <I.Folder size={13} />
                                            {dir}
                                        </p>
                                        {list.map((f) => (
                                            <button key={f} type={'button'} title={f} className={'palette-row'} aria-selected={file === f} onClick={() => choose(f)}>
                                                <I.FileText className={'flex-none text-mute'} />
                                                <span className={'min-w-0 truncate'}>{f.slice(f.lastIndexOf('/') + 1)}</span>
                                            </button>
                                        ))}
                                    </div>
                                ))}
                                {!Object.keys(groups).length && <p className={'text-sm text-mute'}>No files found.</p>}
                            </div>
                            <form
                                className={'flex gap-2'}
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    choose(path.trim().replace(/^\/+/, ''));
                                }}
                            >
                                <input aria-label={'File path'} placeholder={'world/serverconfig/mod.toml'} value={path} onChange={(e) => setPath(e.target.value)} />
                                <button type={'submit'} className={'btn sp-icon'} title={'Open path'} aria-label={'Open path'}>
                                    <I.Plus />
                                </button>
                            </form>
                        </>
                    )}
                </aside>
                <section
                    className={'panel min-w-0 space-y-4'}
                    onKeyDown={(e) => {
                        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                            e.preventDefault();
                            if (canSave && dirty && !busy) save();
                        }
                    }}
                >
                    <PageHead
                        icon={'Settings'}
                        title={file || 'Server configs'}
                        sub={done ? 'Saved. Restart the server to apply it.' : dirty ? 'Unsaved changes.' : 'Edit settings, then save and restart.'}
                    >
                        {saved !== undefined && (
                            <div className={'flex flex-wrap gap-2'}>
                                {!!fields.length && (
                                    <button type={'button'} className={'btn'} onClick={() => setRaw(!raw)}>
                                        {raw ? <I.List /> : <I.Code />}
                                        {raw ? 'Show as form' : 'Edit as text'}
                                    </button>
                                )}
                                {canSave && (
                                    <button type={'button'} className={'btn btn-primary'} disabled={!dirty || busy} onClick={save}>
                                        <I.Save />
                                        {busy ? 'Saving…' : 'Save file'}
                                    </button>
                                )}
                            </div>
                        )}
                    </PageHead>
                    {saved === undefined ? (
                        busy ? (
                            <Spinner centered />
                        ) : (
                            <Blank icon={'FileText'}>Choose a config file to edit it.</Blank>
                        )
                    ) : (
                        <>
                            {motd && <Motd text={unquote(motd.value).text} />}
                            {asRaw ? (
                                <textarea
                                    aria-label={file}
                                    className={'config-raw'}
                                    spellCheck={false}
                                    readOnly={!canSave}
                                    value={text}
                                    onChange={(e) => {
                                        setText(e.target.value);
                                        setDone(false);
                                    }}
                                />
                            ) : (
                                <>
                                    <SearchBox value={search} label={'Search settings'} onChange={setSearch} />
                                    <div className={'config-grid'}>
                                        {shown.map((f) => (
                                            <Row
                                                key={`${file}:${f.line}`}
                                                field={f}
                                                disabled={!canSave}
                                                onChange={(v) => {
                                                    setText(update(file, text, f, v));
                                                    setDone(false);
                                                }}
                                            />
                                        ))}
                                    </div>
                                    {!shown.length && <Blank icon={'Search'}>No settings match.</Blank>}
                                    <p className={'text-sm text-mute'}>Lists and multi-line values are under Edit as text.</p>
                                </>
                            )}
                        </>
                    )}
                </section>
            </div>
        </ServerContentBlock>
    );
};
