import React, { useEffect, useRef, useState } from 'react';
import http from '@/api/http';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import * as I from '@/components/smokepane/Icons';
import { Blank, PageHead, SearchBox } from './PageHead';
import Can from '@/components/elements/Can';
import { explain } from './lib';
import { Inventory, inventory, Player, players, Stack } from './playerData';

const NAME = /^\.?[A-Za-z0-9_]{1,16}$/;
const RENDER = 'https://blockrender.dev/render';

/** Game textures from Block Render; items first, then the block model. */
const Texture = ({ id }: { id: string }) => {
    const [step, setStep] = useState(0);
    const name = id.replace('minecraft:', '');
    useEffect(() => setStep(0), [id]);

    if (step > 1 || !/^[a-z0-9_]+$/.test(name)) {
        return <span className={'break-all text-center text-[9px] leading-tight'}>{name}</span>;
    }
    return (
        <img
            src={`${RENDER}/${step ? 'block' : 'item'}/${name}.png?size=64`}
            alt={name.replace(/_/g, ' ')}
            loading={'lazy'}
            className={'h-3/4 w-3/4 object-contain'}
            style={{ imageRendering: 'pixelated' }}
            onError={() => setStep(step + 1)}
        />
    );
};

const Slots = ({ label, icon, slots, items }: { label: string; icon: keyof typeof I; slots: number[]; items: Stack[] }) => {
    const Icon = I[icon];
    return (
        <div className={'min-w-0'}>
            <h3 className={'sp-title mb-2'}>
                <Icon />
                {label}
            </h3>
            <div className={'sp-slots'}>
                {slots.map((slot) => {
                    const item = items.find((i) => i.slot === slot);
                    const title = item ? `${item.id.replace('minecraft:', '').replace(/_/g, ' ')} × ${item.count}` : undefined;
                    return (
                        <div key={slot} title={title} className={'sp-slot'}>
                            {item && <Texture id={item.id} />}
                            {item && item.count > 1 && (
                                <span className={'absolute bottom-0 right-1 text-xs font-semibold tabular-nums'}>{item.count}</span>
                            )}
                        </div>
                    );
                })}
            </div>
        </div>
    );
};

const range = (from: number, length: number) => Array.from({ length }, (_, i) => from + i);

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const { connected, instance } = ServerContext.useStoreState((state) => state.socket);
    const [all, setAll] = useState<Player[]>();
    const [online, setOnline] = useState<string[]>([]);
    const [picked, setPicked] = useState('');
    const [query, setQuery] = useState('');
    const [bag, setBag] = useState<Inventory>();
    const [item, setItem] = useState('');
    const [count, setCount] = useState('1');
    const [note, setNote] = useState('');
    const [error, setError] = useState('');
    const [confirm, setConfirm] = useState('');
    const current = useRef('');
    current.current = picked;
    const running = status === 'running';

    const load = () =>
        players(uuid)
            .then(setAll)
            .catch((e) => setError(explain(e)));

    const send = (command: string) => http.post(`/api/client/servers/${uuid}/command`, { command });

    useEffect(() => {
        load();
    }, [uuid]);

    useEffect(() => {
        if (!running || !connected || !instance) {
            setOnline([]);
            return;
        }
        const read = (line: string) => {
            // Chat lines carry a <name>, so players cannot fake the list.
            const clean = line.replace(/\u001b\[[0-9;]*m/g, '');
            const match = !clean.includes('<') && /There are \d+ (?:of a max(?: of)? |\/)\d+ players online:(.*)$/.exec(clean);
            if (match) {
                setOnline(
                    match[1]
                        .split(',')
                        .map((n) => n.trim())
                        .filter((n) => NAME.test(n))
                );
            }
        };
        instance.addListener('console output', read);
        const ask = () => send('list').catch(() => undefined);
        ask();
        const timer = setInterval(ask, 30000);
        return () => {
            clearInterval(timer);
            instance.removeListener('console output', read);
        };
    }, [running, connected, instance]);

    const names = Array.from(new Set([...online, ...(all || []).map((p) => p.name)])).filter((n) =>
        n.toLowerCase().includes(query.trim().toLowerCase())
    );
    const player: Player | undefined = picked
        ? all?.find((p) => p.name === picked) || { name: picked, op: false, banned: false, whitelisted: false }
        : undefined;

    useEffect(() => {
        setBag(undefined);
        setNote('');
        setError('');
        setConfirm('');
        if (!player?.uuid) return;
        let live = true;
        inventory(uuid, player.uuid)
            .then((data) => live && setBag(data))
            .catch((e) => live && setNote(explain(e)));
        return () => {
            live = false;
        };
    }, [picked, player?.uuid]);

    const run = (command: string, done: string) => {
        setError('');
        send(command)
            .then(() => {
                setNote(done);
                setTimeout(load, 1500);
            })
            .catch((e) => setError(explain(e)));
    };

    const refresh = () => {
        if (!player?.uuid) return;
        const who = picked;
        setNote('Reading inventory…');
        (running ? send('save-all').then(() => new Promise((r) => setTimeout(r, 2000))) : Promise.resolve())
            .then(() => inventory(uuid, player.uuid!))
            .then((data) => {
                if (current.current !== who) return;
                setBag(data);
                setNote('');
            })
            .catch((e) => current.current === who && setNote(explain(e)));
    };

    const action = (icon: keyof typeof I, label: string, command: string, done: string, danger = false) => {
        const Icon = I[icon];
        const asking = danger && confirm === command;
        return (
            <button
                type={'button'}
                className={'btn btn-sm'}
                data-danger={danger || undefined}
                disabled={!running}
                onBlur={() => setConfirm('')}
                onClick={() => {
                    if (danger && !asking) return setConfirm(command);
                    setConfirm('');
                    run(command, done);
                }}
            >
                <Icon />
                {asking ? `Confirm ${label.toLowerCase()}` : label}
            </button>
        );
    };

    const sorted = [...names].sort((a, b) => Number(online.includes(b)) - Number(online.includes(a)) || a.localeCompare(b));
    const badge = (icon: keyof typeof I, label: string) => {
        const Icon = I[icon];
        return (
            <span className={'sp-badge'}>
                <Icon size={13} />
                {label}
            </span>
        );
    };

    return (
        <ServerContentBlock title={'Players'}>
            {error && <p role={'alert'}>{error}</p>}
            {note && <p role={'status'}>{note}</p>}
            <div className={'sp-split sp-split-left'}>
                <aside className={'panel sp-sticky min-w-0 space-y-3'}>
                    <h3 className={'sp-title'}>
                        <I.Users />
                        Players
                        <span className={'ml-auto text-sm font-normal text-mute'}>{running ? `${online.length} online` : 'Server offline'}</span>
                    </h3>
                    <SearchBox value={query} label={'Search players'} onChange={setQuery} />
                    <ul className={'sp-list'}>
                        {sorted.map((n) => (
                            <li key={n}>
                                <button type={'button'} className={'palette-row'} aria-selected={picked === n} onClick={() => setPicked(n)}>
                                    <img src={`https://mc-heads.net/avatar/${encodeURIComponent(n)}/28`} alt={''} className={'h-7 w-7 flex-none rounded-md'} />
                                    <span className={'min-w-0 flex-1 truncate'}>{n}</span>
                                    {online.includes(n) && <span className={'text-xs text-green-400'}>● Online</span>}
                                </button>
                            </li>
                        ))}
                    </ul>
                    {all && !names.length && <Blank icon={'Users'}>No players found.</Blank>}
                </aside>
                <section className={'panel min-w-0 space-y-6'}>
                    {!player ? (
                        <Blank icon={'User'}>Choose a player to see their inventory and actions.</Blank>
                    ) : (
                        <>
                            <PageHead
                                icon={'User'}
                                title={player.name}
                                sub={
                                    <span className={'flex flex-wrap gap-1.5 pt-1'}>
                                        {online.includes(player.name) && badge('Network', 'Online')}
                                        {player.op && badge('Crown', 'Operator')}
                                        {player.whitelisted && badge('Shield', 'Whitelisted')}
                                        {player.banned && badge('Ban', 'Banned')}
                                        {bag && badge('Heart', `Health ${Math.ceil(bag.health || 0)}`)}
                                        {bag && badge('Star', `Level ${bag.level || 0}`)}
                                    </span>
                                }
                            >
                                {player.uuid && (
                                    <button type={'button'} className={'btn btn-sm'} onClick={refresh}>
                                        <I.Restart />
                                        Refresh inventory
                                    </button>
                                )}
                            </PageHead>
                            {NAME.test(player.name) && (
                                <Can action={'control.console'}>
                                    <div className={'flex flex-wrap gap-2'}>
                                        {player.op
                                            ? action('Crown', 'Remove operator', `deop ${player.name}`, 'Operator removed.')
                                            : action('Crown', 'Make operator', `op ${player.name}`, 'Operator added.')}
                                        {player.whitelisted
                                            ? action('Shield', 'Remove from whitelist', `whitelist remove ${player.name}`, 'Removed from whitelist.')
                                            : action('Shield', 'Add to whitelist', `whitelist add ${player.name}`, 'Added to whitelist.')}
                                        {action('Pickaxe', 'Survival', `gamemode survival ${player.name}`, 'Game mode changed.')}
                                        {action('Puzzle', 'Creative', `gamemode creative ${player.name}`, 'Game mode changed.')}
                                        {action('LogOut', 'Kick', `kick ${player.name}`, 'Kick sent.', true)}
                                        {player.banned
                                            ? action('Check', 'Unban', `pardon ${player.name}`, 'Player unbanned.')
                                            : action('Ban', 'Ban', `ban ${player.name}`, 'Player banned.', true)}
                                    </div>
                                    <form
                                        className={'sp-give'}
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            run(`give ${player.name} minecraft:${item} ${Number(count) || 1}`, 'Item sent. Check the console if it did not arrive.');
                                        }}
                                    >
                                        <span className={'sp-slot w-11 flex-none'}>{item ? <Texture id={item} /> : <I.Gift />}</span>
                                        <label className={'sp-field min-w-0 flex-1 basis-48'}>
                                            Item or block
                                            <input
                                                value={item}
                                                required
                                                pattern={'[a-z0-9_]+'}
                                                placeholder={'diamond_sword'}
                                                onChange={(e) => setItem(e.target.value.toLowerCase().replace(/^minecraft:/, '').replace(/ /g, '_'))}
                                            />
                                        </label>
                                        <label className={'sp-field w-28'}>
                                            Amount
                                            <input type={'number'} min={1} max={6400} value={count} onChange={(e) => setCount(e.target.value)} />
                                        </label>
                                        <button type={'submit'} className={'btn btn-primary'} disabled={!running || !item}>
                                            <I.Gift />
                                            Give
                                        </button>
                                    </form>
                                </Can>
                            )}
                            {bag && (
                                <div className={'sp-bags'}>
                                    <Slots label={'Inventory'} icon={'Package'} slots={range(9, 27)} items={bag.main} />
                                    <Slots label={'Ender chest'} icon={'Archive'} slots={range(0, 27)} items={bag.ender} />
                                    <Slots label={'Hotbar'} icon={'Pickaxe'} slots={range(0, 9)} items={bag.main} />
                                    <Slots label={'Armor and off hand'} icon={'Shield'} slots={[103, 102, 101, 100, -106]} items={bag.main} />
                                </div>
                            )}
                        </>
                    )}
                </section>
            </div>
        </ServerContentBlock>
    );
};
