import React, { useEffect, useMemo, useRef, useState } from 'react';
import copyText from 'copy-to-clipboard';
import { ServerContext } from '@/state/server';
import { usePermissions } from '@/plugins/usePermissions';
import { usePersistedState } from '@/plugins/usePersistedState';
import { SocketEvent, SocketRequest } from '@/components/server/events';
import { capitalize } from '@/lib/strings';
import { Copy, Download, Link2, Search, X } from '@/components/smokepane/Icons';
import ask from '@/components/smokepane/dialog';

const MAX_LINES = 1500;
const COLORS: Record<number, string> = {
    30: '#71717a', 31: '#f87171', 32: '#4ade80', 33: '#fbbf24', 34: '#60a5fa', 35: '#c084fc', 36: '#22d3ee', 37: '#e4e4e7',
    90: '#a1a1aa', 91: '#fca5a5', 92: '#86efac', 93: '#fde047', 94: '#93c5fd', 95: '#d8b4fe', 96: '#67e8f9', 97: '#ffffff',
};

const escapeHtml = (v: string) => v.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
// eslint-disable-next-line no-control-regex
const plain = (v: string) => v.replace(/\x1b\[[0-9;?]*[A-Za-z]/g, '');

/** Escapes a line and turns its ANSI colour codes into spans. Other escape sequences are dropped. */
const toHtml = (line: string) => {
    let color = '';
    let bold = false;
    // eslint-disable-next-line no-control-regex
    return line.split(/(\x1b\[[0-9;?]*[A-Za-z])/).reduce((html, part) => {
        if (part.startsWith('\x1b[')) {
            if (part.endsWith('m')) {
                const codes = part.slice(2, -1).split(';').map(Number);
                for (let i = 0; i < codes.length; i++) {
                    const c = codes[i];
                    if (c === 0) [color, bold] = ['', false];
                    else if (c === 1) bold = true;
                    else if (c === 22) bold = false;
                    else if (c === 39) color = '';
                    else if (COLORS[c]) color = COLORS[c];
                    else if (c === 38 || c === 48) {
                        if (c === 38 && codes[i + 1] === 2) color = `rgb(${codes[i + 2] | 0},${codes[i + 3] | 0},${codes[i + 4] | 0})`;
                        i += codes[i + 1] === 2 ? 4 : 2;
                    }
                }
            }
            return html;
        }
        if (!part) return html;
        const style = (color ? `color:${color};` : '') + (bold ? 'font-weight:600;' : '');
        return html + (style ? `<span style="${style}">${escapeHtml(part)}</span>` : escapeHtml(part));
    }, '');
};

export default () => {
    const [lines, setLines] = useState<string[]>([]);
    const [filter, setFilter] = useState('');
    const [copied, setCopied] = useState(false);
    const [stuck, setStuck] = useState(true);
    const [input, setInput] = useState('');
    const log = useRef<HTMLPreElement>(null);
    const queue = useRef<string[]>([]);
    const frame = useRef(0);
    const { connected, instance } = ServerContext.useStoreState((state) => state.socket);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const [canSend] = usePermissions(['control.console']);
    const serverId = ServerContext.useStoreState((state) => state.server.data!.id);
    const isTransferring = ServerContext.useStoreState((state) => state.server.data!.isTransferring);
    const [history, setHistory] = usePersistedState<string[]>(`${serverId}:command_history`, []);
    const [index, setIndex] = useState(-1);

    // Batch output so a busy server does not re-render once per line.
    const push = (line: string) => {
        queue.current.push(line.replace(/[\r\n]+$/, ''));
        if (!frame.current) {
            frame.current = window.requestAnimationFrame(() => {
                frame.current = 0;
                const batch = queue.current.splice(0);
                setLines((all) => all.concat(batch).slice(-MAX_LINES));
            });
        }
    };
    const system = (line: string) => push('\x1b[1m\x1b[33mcontainer@pterodactyl~ \x1b[0m' + line);

    useEffect(() => () => window.cancelAnimationFrame(frame.current), []);

    useEffect(() => {
        if (!connected || !instance) return;
        const listeners: Record<string, (s: string) => void> = {
            [SocketEvent.STATUS]: (s) => system(`Server marked as ${s}...`),
            [SocketEvent.CONSOLE_OUTPUT]: push,
            [SocketEvent.INSTALL_OUTPUT]: push,
            [SocketEvent.TRANSFER_LOGS]: push,
            [SocketEvent.TRANSFER_STATUS]: (s) => s === 'failure' && system('Transfer has failed.'),
            [SocketEvent.DAEMON_MESSAGE]: system,
            [SocketEvent.DAEMON_ERROR]: (s) => system('\x1b[31m' + s),
        };
        if (!isTransferring) {
            queue.current = [];
            setLines([]);
        }
        Object.keys(listeners).forEach((key) => instance.addListener(key, listeners[key]));
        instance.send(SocketRequest.SEND_LOGS);

        return () => {
            Object.keys(listeners).forEach((key) => instance.removeListener(key, listeners[key]));
        };
    }, [connected, instance]);

    const needle = filter.trim().toLowerCase();
    const shown = needle ? lines.filter((l) => plain(l).toLowerCase().includes(needle)) : lines;
    const html = useMemo(() => shown.map(toHtml).join('\n'), [lines, needle]);

    const jump = () => {
        if (log.current) log.current.scrollTop = log.current.scrollHeight;
        setStuck(true);
    };

    useEffect(() => {
        if (stuck && log.current) log.current.scrollTop = log.current.scrollHeight;
    }, [html]);

    const text = () => lines.map(plain).join('\n');
    const copy = () => {
        copyText(text());
        setCopied(true);
        setTimeout(() => setCopied(false), 1500);
    };
    const download = () => {
        const url = URL.createObjectURL(new Blob([text()], { type: 'text/plain' }));
        const a = document.createElement('a');
        a.href = url;
        a.download = 'console.log';
        a.click();
        URL.revokeObjectURL(url);
    };

    const [sharing, setSharing] = useState(false);
    const [shared, setShared] = useState<{ url?: string; error?: string }>({});
    const share = () =>
        ask({
            title: 'Share console logs?',
            message:
                'The console output is uploaded to mclo.gs. Anyone with the link can read it. Check it for passwords, tokens and other private data first.',
            confirm: 'Upload',
        }).then((ok) => {
            if (!ok) return;
            setSharing(true);
            setShared({});
            fetch('https://api.mclo.gs/1/log', { method: 'POST', body: new URLSearchParams({ content: text() }) })
                .then((r) => r.json())
                .then((r) => {
                    if (!r.success) throw new Error(r.error || 'mclo.gs refused the upload.');
                    setShared({ url: r.url });
                })
                .catch((e) => setShared({ error: e.message }))
                .then(() => setSharing(false));
        });

    const running = status === 'running' || status === 'starting';

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!input || !instance) return;
        setHistory((prev) => [input, ...prev!].slice(0, 32));
        setIndex(-1);
        instance.send('send command', input);
        setInput('');
    };

    const arrows = (e: React.KeyboardEvent<HTMLInputElement>) => {
        if (e.key !== 'ArrowUp' && e.key !== 'ArrowDown') return;
        e.preventDefault();
        const next = e.key === 'ArrowUp' ? Math.min(index + 1, history!.length - 1) : Math.max(index - 1, -1);
        setIndex(next);
        setInput(history![next] || '');
    };

    return (
        <div className={'terminal relative'}>
            <div className={'flex flex-wrap items-center justify-between gap-3 border-b border-white/10 px-4 py-2 text-xs text-mute'}>
                <span className={'flex items-center gap-3'}>
                    <span data-status={status || 'offline'}>{capitalize(status || 'offline')}</span>
                    <span className={'inline-flex items-center gap-1.5'}>
                        <i className={`h-1.5 w-1.5 rounded-full ${connected ? 'bg-status-running' : 'bg-status-busy animate-blink'}`} />
                        {connected ? 'Live' : 'Connecting…'}
                    </span>
                </span>
                <span className={'flex flex-wrap items-center justify-end gap-1'}>
                    <label className={'relative flex items-center'}>
                        <span className={'sr-only'}>Search the console</span>
                        <span className={'pointer-events-none absolute left-2'}>
                            <Search size={13} />
                        </span>
                        <input
                            type={'search'}
                            value={filter}
                            onChange={(e) => setFilter(e.target.value)}
                            placeholder={'Filter lines…'}
                            className={'!min-h-8 !w-36 !py-0 !pl-7 !pr-2 text-xs sm:!w-48'}
                        />
                    </label>
                    <button type={'button'} className={'btn btn-ghost btn-sm'} onClick={copy}>
                        <Copy size={14} /> <span className={'hidden sm:inline'}>{copied ? 'Copied' : 'Copy'}</span>
                    </button>
                    <button type={'button'} className={'btn btn-ghost btn-sm'} onClick={download}>
                        <Download size={14} /> <span className={'hidden sm:inline'}>Download</span>
                    </button>
                    <button type={'button'} className={'btn btn-ghost btn-sm'} onClick={share} disabled={sharing || !lines.length}>
                        <Link2 size={14} /> <span className={'hidden sm:inline'}>{sharing ? 'Uploading…' : 'Share'}</span>
                    </button>
                    <button type={'button'} className={'btn btn-ghost btn-sm'} onClick={() => setLines([])}>
                        <X size={14} /> <span className={'hidden sm:inline'}>Clear view</span>
                    </button>
                </span>
            </div>
            {(shared.url || shared.error) && (
                <div role={'status'} data-bare className={'flex flex-wrap items-center gap-2 border-b border-white/10 px-4 py-2 text-xs'}>
                    {shared.url ? (
                        <>
                            <a href={shared.url} target={'_blank'} rel={'noreferrer'} className={'min-w-0 flex-1 truncate underline'}>
                                {shared.url}
                            </a>
                            <button type={'button'} className={'btn btn-sm'} onClick={() => copyText(shared.url!)}>
                                <Copy size={14} /> Copy link
                            </button>
                        </>
                    ) : (
                        <span className={'flex-1 text-red-300'}>Could not share: {shared.error}</span>
                    )}
                    <button type={'button'} className={'btn btn-ghost btn-sm !px-2'} aria-label={'Close'} onClick={() => setShared({})}>
                        <X size={14} />
                    </button>
                </div>
            )}
            <div className={'relative'}>
                <pre
                    ref={log}
                    aria-label={'Console output'}
                    onScroll={(e) => {
                        const el = e.currentTarget;
                        setStuck(el.scrollHeight - el.scrollTop - el.clientHeight < 40);
                    }}
                    dangerouslySetInnerHTML={{ __html: html }}
                />
                {!shown.length && (
                    <p className={'pointer-events-none absolute inset-0 p-4 font-mono text-[13px] text-mute sm:p-5'}>
                        {needle ? 'No lines match.' : 'No output yet. Press Start to see your server’s logs here.'}
                    </p>
                )}
            </div>
            {!stuck && (
                <button type={'button'} className={'btn btn-sm absolute bottom-[4.5rem] right-4 !bg-night/90 animate-rise'} onClick={jump}>
                    Jump to latest
                </button>
            )}
            {canSend && (
                <form onSubmit={submit} className={'flex items-stretch border-t border-white/10 bg-black/20 focus-within:bg-black/30'}>
                    <label className={"flex min-w-0 flex-1 items-center gap-2 pl-4 before:font-mono before:text-ember-300 before:content-['›']"}>
                        <span className={'sr-only'}>Send a command to the server</span>
                        <input
                            className={'!min-h-12 !border-0 !bg-transparent !px-0 font-mono !text-sm !shadow-none focus-visible:!outline-none focus-visible:!shadow-none'}
                            value={input}
                            onChange={(e) => setInput(e.target.value)}
                            onKeyDown={arrows}
                            disabled={!connected || !running}
                            placeholder={running ? 'Type a command and press Enter' : 'Start the server to send commands'}
                            autoComplete={'off'}
                            spellCheck={false}
                        />
                    </label>
                    <button type={'submit'} className={'btn btn-ghost m-1.5 px-4'} disabled={!connected || !running || !input}>
                        Send
                    </button>
                </form>
            )}
        </div>
    );
};
