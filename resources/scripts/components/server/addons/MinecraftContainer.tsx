import React, { useEffect, useRef, useState } from 'react';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import Spinner from '@/components/elements/Spinner';
import Can from '@/components/elements/Can';
import getFileContents from '@/api/server/files/getFileContents';
import getFileDownloadUrl from '@/api/server/files/getFileDownloadUrl';
import { explain, write } from './lib';
import { Char, COLORS, parse, readMotd, shade, Style, toMini, writeMotd } from './motd';

const FILES = ['velocity.toml', 'server.properties'];
const FORMATS: [keyof Style, string][] = [['b', 'Bold'], ['i', 'Italic'], ['u', 'Underline'], ['s', 'Strike'], ['o', 'Magic']];

/** Crops to a centred square and scales to the 64×64 PNG Minecraft requires. */
const resize = (file: File) =>
    new Promise<Blob>((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => {
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 64;
            const side = Math.min(image.width, image.height);
            const context = canvas.getContext('2d')!;
            context.imageSmoothingQuality = 'high';
            context.drawImage(image, (image.width - side) / 2, (image.height - side) / 2, side, side, 0, 0, 64, 64);
            URL.revokeObjectURL(url);
            canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('Could not resize the image.'))), 'image/png');
        };
        image.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('That file is not an image the browser can read.'));
        };
        image.src = url;
    });

const Preview = ({ chars }: { chars: Char[] }) => (
    <pre className={'motd-preview'} aria-label={'MOTD preview'}>
        {chars.map((c, i) =>
            c.ch === '\n' ? (
                '\n'
            ) : (
                <span
                    key={i}
                    style={{
                        color: c.color || '#aaaaaa',
                        fontWeight: c.b ? 700 : 400,
                        fontStyle: c.i ? 'italic' : undefined,
                        textDecoration: [c.u && 'underline', c.s && 'line-through'].filter(Boolean).join(' ') || undefined,
                    }}
                >
                    {c.o ? '▒' : c.ch}
                </span>
            )
        )}
    </pre>
);

export default () => {
    const uuid = ServerContext.useStoreState((s) => s.server.data!.uuid);
    const [file, setFile] = useState<string | null>();
    const [source, setSource] = useState('');
    const [mode, setMode] = useState<'editor' | 'mini'>('editor');
    const [from, setFrom] = useState('#55ffff');
    const [to, setTo] = useState('#ff55ff');
    const [icon, setIcon] = useState('');
    const [note, setNote] = useState('');
    const [busy, setBusy] = useState(false);
    const area = useRef<HTMLTextAreaElement>(null);
    const chars = parse(source);
    const plain = chars.map((c) => c.ch).join('');

    useEffect(() => {
        let live = true;
        (async () => {
            for (const name of FILES) {
                try {
                    const content = await getFileContents(uuid, `/${name}`);
                    if (!live) return;
                    setSource(readMotd(name, String(content)));
                    return setFile(name);
                } catch (e: any) {
                    if (e?.response && ![404, 500].includes(e.response.status)) throw e;
                }
            }
            if (live) setFile(null);
        })().catch((e) => {
            if (!live) return;
            setNote(explain(e));
            setFile(null);
        });
        getFileDownloadUrl(uuid, '/server-icon.png')
            .then((url) => live && setIcon(url))
            .catch(() => undefined);
        return () => {
            live = false;
        };
    }, [uuid]);

    const run = async (done: string, work: () => Promise<unknown>) => {
        setBusy(true);
        setNote('');
        try {
            await work();
            setNote(done);
        } catch (e) {
            setNote(explain(e));
        }
        setBusy(false);
    };

    const upload = (image?: File) =>
        image &&
        run('Icon saved. Restart the server to show it.', async () => {
            const blob = await resize(image);
            await write(uuid, '/server-icon.png', new Uint8Array(await new Response(blob).arrayBuffer()));
            setIcon(URL.createObjectURL(blob));
        });

    const save = () =>
        run('MOTD saved. Restart the server to show it.', async () => {
            // Read again so other settings changed since the page opened are kept.
            const content = String(await getFileContents(uuid, `/${file}`));
            await write(uuid, `/${file}`, writeMotd(file!, content, source));
        });

    // Keeps each character's style while the plain text is edited.
    const type = (value: string) => {
        const next = Array.from(value);
        let head = 0;
        while (head < chars.length && head < next.length && chars[head].ch === next[head]) head++;
        let tail = 0;
        while (tail < chars.length - head && tail < next.length - head && chars[chars.length - 1 - tail].ch === next[next.length - 1 - tail]) tail++;
        const { ch, ...style } = chars[head - 1] || chars[head] || { ch: '' };
        const added = next.slice(head, next.length - tail).map((c) => (c === '\n' ? { ch: c } : { ...style, ch: c }));
        setSource(toMini([...chars.slice(0, head), ...added, ...chars.slice(chars.length - tail)]));
    };

    // The selected characters, or everything when nothing is selected.
    const apply = (change: (list: Char[], a: number, b: number) => Char[]) => {
        const field = area.current!;
        const count = (n: number) => Array.from(field.value.slice(0, n)).length;
        const empty = field.selectionStart === field.selectionEnd;
        setSource(toMini(change(chars, empty ? 0 : count(field.selectionStart), empty ? chars.length : count(field.selectionEnd))));
    };
    const patch = (style: Style) => apply((list, a, b) => list.map((c, i) => (i >= a && i < b && c.ch !== '\n' ? { ...c, ...style } : c)));
    const toggle = (key: keyof Style) => apply((list, a, b) => {
        const on = !list.slice(a, b).every((c) => c.ch === '\n' || c[key]);
        return list.map((c, i) => (i >= a && i < b && c.ch !== '\n' ? { ...c, [key]: on } : c));
    });

    return (
        <ServerContentBlock title={'Minecraft'}>
            {note && <p role={'status'} className={'mb-4 text-sm'}>{note}</p>}
            <section className={'panel mb-4 w-full'}>
                <h2 className={'mb-3'}>Server icon</h2>
                <div className={'flex flex-wrap items-center gap-4'}>
                    {icon && <img src={icon} alt={'Current server icon'} width={64} height={64} className={'rounded-lg'} onError={() => setIcon('')} />}
                    <Can action={'file.create'}>
                        <input type={'file'} accept={'image/*'} aria-label={'Upload server icon'} disabled={busy} onChange={(e) => { upload(e.target.files?.[0]); e.target.value = ''; }} />
                    </Can>
                </div>
                <p className={'mt-2 text-sm text-mute'}>Any image. It is cropped to a square and resized to 64×64.</p>
            </section>
            <section className={'panel w-full space-y-4'}>
                <h2>MOTD</h2>
                {file === undefined ? (
                    <Spinner centered />
                ) : file === null ? (
                    <p className={'text-mute'}>No server.properties or velocity.toml yet. Start the server once, then open this page again.</p>
                ) : (
                    <>
                        <div className={'flex flex-wrap gap-2'}>
                            {([['editor', 'MOTD Editor'], ['mini', 'MiniMessage']] as const).map(([id, label]) => (
                                <button key={id} type={'button'} className={'filter-chip'} aria-pressed={mode === id} onClick={() => setMode(id)}>
                                    {label}
                                </button>
                            ))}
                        </div>
                        {mode === 'editor' ? (
                            <>
                                <div className={'flex flex-wrap gap-1'}>
                                    {COLORS.map((c) => (
                                        <button key={c.name} type={'button'} title={c.name} aria-label={c.name} className={'h-8 w-8 rounded-md border border-white/20'} style={{ background: c.hex }} onClick={() => patch({ color: c.hex })} />
                                    ))}
                                </div>
                                <div className={'flex flex-wrap items-center gap-2'}>
                                    {FORMATS.map(([key, label]) => (
                                        <button key={key} type={'button'} className={'btn btn-sm'} onClick={() => toggle(key)}>{label}</button>
                                    ))}
                                    <input type={'color'} aria-label={'First colour'} value={from} onChange={(e) => setFrom(e.target.value)} />
                                    <input type={'color'} aria-label={'Second colour'} value={to} onChange={(e) => setTo(e.target.value)} />
                                    <button type={'button'} className={'btn btn-sm'} onClick={() => patch({ color: from })}>Colour</button>
                                    <button type={'button'} className={'btn btn-sm'} onClick={() => apply((l, a, b) => shade(l, a, b, [from, to]))}>Gradient</button>
                                    <button type={'button'} className={'btn btn-sm'} onClick={() => apply((l, a, b) => shade(l, a, b, null))}>Rainbow</button>
                                    <button type={'button'} className={'btn btn-sm'} onClick={() => patch({ color: undefined, b: false, i: false, u: false, s: false, o: false })}>Clear</button>
                                </div>
                                <textarea ref={area} className={'w-full font-mono'} rows={2} aria-label={'MOTD text'} value={plain} onChange={(e) => type(e.target.value)} />
                                <p className={'text-sm text-mute'}>Select text, then pick a style. With nothing selected, it applies to everything.</p>
                            </>
                        ) : (
                            <textarea className={'w-full font-mono'} rows={5} aria-label={'MiniMessage'} placeholder={'<gradient:#55ffff:#ff55ff>My server</gradient><newline><gray>Welcome'} value={source} onChange={(e) => setSource(e.target.value)} />
                        )}
                        <Preview chars={chars} />
                        {plain.split('\n').length > 2 && <p role={'alert'} className={'text-sm text-red-300'}>Minecraft shows only two lines.</p>}
                        <Can action={'file.create'}>
                            <button type={'button'} className={'btn btn-primary'} disabled={busy} onClick={save}>Save to {file}</button>
                        </Can>
                    </>
                )}
            </section>
        </ServerContentBlock>
    );
};
