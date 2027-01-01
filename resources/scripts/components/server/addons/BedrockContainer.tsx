import ask from '@/components/smokepane/dialog';
import React, { useEffect, useMemo, useState } from 'react';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import Spinner from '@/components/elements/Spinner';
import EmptyState from '@/components/smokepane/EmptyState';
import Can from '@/components/elements/Can';
import { explain } from './lib';
import { files, install, installed, Pack, uninstall } from './bedrock';
import useConfig from '@/components/smokepane/config';
import Browser from './Browser';
import { curseforge } from './catalog';

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const fs = useMemo(() => files(uuid), [uuid]);
    const [packs, setPacks] = useState<Pack[]>();
    const [url, setUrl] = useState('');
    const [busy, setBusy] = useState(false);
    const [message, setMessage] = useState('');
    const [error, setError] = useState('');

    const config = useConfig();
    const forge = useMemo(() => curseforge(uuid, 'addons'), [uuid]);

    const load = () =>
        installed(fs)
            .then(setPacks)
            .catch((e) => {
                setPacks([]);
                setError(explain(e));
            });

    useEffect(() => {
        load();
    }, [fs]);

    const run = (task: () => Promise<string>) => {
        setBusy(true);
        setError('');
        setMessage('');
        task()
            .then(setMessage)
            .catch((e) => setError(explain(e)))
            .then(load)
            .then(() => {
                setBusy(false);
            });
    };

    const add = (source: File | string) =>
        run(() => install(fs, source).then((names) => `Installed ${names.join(', ')}. Restart the server to load it.`));

    return (
        <ServerContentBlock title={'Addons'}>
            <section className={'panel w-full max-w-3xl space-y-5'}>
                <h2>Upload an addon</h2>
                <Can action={'file.create'}>
                    <div className={'space-y-3'}>
                        <label className={'block'}>
                            Upload a .mcaddon, .mcpack or .zip file
                            <input
                                type={'file'}
                                accept={'.mcaddon,.mcpack,.zip'}
                                disabled={busy}
                                onChange={(e) => {
                                    const file = e.target.files?.[0];
                                    e.target.value = '';
                                    if (file) add(file);
                                }}
                            />
                        </label>
                        <form
                            className={'config-bar'}
                            onSubmit={(e) => {
                                e.preventDefault();
                                add(url.trim());
                            }}
                        >
                            <input type={'url'} required aria-label={'Addon download link'} placeholder={'Or paste a direct download link'} value={url} onChange={(e) => setUrl(e.target.value)} />
                            <button type={'submit'} className={'btn btn-primary'} disabled={busy}>
                                Install from link
                            </button>
                        </form>
                    </div>
                </Can>
                {busy && <Spinner centered />}
                {error && (
                    <p role={'alert'} className={'text-sm text-red-300'}>
                        {error}
                    </p>
                )}
                {message && <p role={'status'}>{message}</p>}
                {!packs ? (
                    <Spinner centered />
                ) : !packs.length ? (
                    <EmptyState icon={'Package'}>No addons on this world yet.</EmptyState>
                ) : (
                    <ul className={'version-list'}>
                        {packs.map((p) => (
                            <li key={p.kind + p.id} className={'version-row'}>
                                <div className={'min-w-0 flex-1'}>
                                    <p className={'break-words font-medium'}>{p.name}</p>
                                    <p className={'text-sm text-mute'}>
                                        {p.kind === 'behavior' ? 'Behaviour pack' : 'Resource pack'}
                                        {p.version && `, version ${Array.isArray(p.version) ? p.version.join('.') : p.version}`}
                                    </p>
                                </div>
                                <Can action={'file.delete'}>
                                    <button
                                        type={'button'}
                                        className={'btn btn-sm'}
                                        disabled={busy}
                                        onClick={() =>
                                            ask({ title: `Remove ${p.name}?`, confirm: 'Remove', danger: true }).then(
                                                (ok) => ok && run(() => uninstall(fs, p).then(() => `Removed ${p.name}.`))
                                            )
                                        }
                                    >
                                        Remove
                                    </button>
                                </Can>
                            </li>
                        ))}
                    </ul>
                )}
                <p className={'text-sm text-mute'}>
                    Addons apply to the world named in server.properties. Back it up first. To make players download resource packs, set
                    texturepack-required to true under Configs. Some addons also need experiments turned on in the world.
                </p>
            </section>
            {config?.curseforge && (
                <Can action={'file.create'}>
                    <div className={'mt-6 w-full max-w-3xl'}>
                        <h2 className={'mb-3'}>Browse CurseForge</h2>
                        <Browser
                            kind={'addon'}
                            sources={{ CurseForge: forge.search }}
                            releases={forge.releases}
                            install={async (_, build) => {
                                const { url } = await forge.download(build.value.project, build.value.id);
                                const names = await install(fs, url);
                                await load();
                                return `Installed ${names.join(', ')}. Restart the server to load it.`;
                            }}
                            installed={[]}
                            uninstall={async () => undefined}
                        />
                    </div>
                </Can>
            )}
        </ServerContentBlock>
    );
};
