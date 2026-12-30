import EmptyState from '@/components/smokepane/EmptyState';
import React, { useContext, useEffect, useState } from 'react';
import { format, formatDistanceToNow } from 'date-fns';
import useFlash from '@/plugins/useFlash';
import Can from '@/components/elements/Can';
import CreateBackupButton from '@/components/server/backups/CreateBackupButton';
import FlashMessageRender from '@/components/FlashMessageRender';
import BackupRow from '@/components/server/backups/BackupRow';
import getServerBackups, { Context as ServerBackupContext } from '@/api/swr/getServerBackups';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import Pagination from '@/components/elements/Pagination';
import { bytesToString } from '@/lib/formatters';
import * as I from '@/components/smokepane/Icons';

const Bone = ({ className }: { className: string }) => <div className={`animate-pulse rounded-md bg-white/10 ${className}`} />;

// The same shape as the loaded page, so nothing jumps when the data arrives.
const BackupSkeleton = () => (
    <ServerContentBlock title={'Backups'}>
        <div className={'grid gap-6'} role={'status'} aria-label={'Loading backups'}>
            <div>
                <Bone className={'h-7 w-32'} />
                <Bone className={'mt-2 h-4 w-3/4 max-w-md'} />
            </div>
            <div className={'stats'} aria-hidden>
                {[0, 1, 2, 3].map((i) => (
                    <div key={i}>
                        <Bone className={'h-4 w-20'} />
                        <Bone className={'mt-3 h-8 w-24'} />
                        <Bone className={'mt-2 h-3 w-28'} />
                    </div>
                ))}
            </div>
            <ul className={'space-y-2'} aria-hidden>
                {[0, 1, 2].map((i) => (
                    <li key={i} className={'panel flex items-center gap-4'}>
                        <Bone className={'h-9 w-9 shrink-0'} />
                        <div className={'min-w-0 flex-1'}>
                            <Bone className={'h-5 w-1/2 max-w-xs'} />
                            <Bone className={'mt-2 h-4 w-32'} />
                        </div>
                        <Bone className={'h-10 w-20'} />
                        <Bone className={'hidden h-10 w-24 sm:block'} />
                    </li>
                ))}
            </ul>
        </div>
    </ServerContentBlock>
);

const BackupContainer = () => {
    const { page, setPage } = useContext(ServerBackupContext);
    const { clearFlashes, clearAndAddHttpError } = useFlash();
    const { data: backups, error, isValidating, mutate } = getServerBackups();
    const limit = ServerContext.useStoreState((state) => state.server.data!.featureLimits.backups);
    const pending = !!backups?.items.some((b) => !b.completedAt);

    useEffect(() => {
        if (!error) {
            clearFlashes('backups');
            return;
        }
        clearAndAddHttpError({ error, key: 'backups' });
    }, [error]);

    // Keeps running backups up to date even if the daemon sends no completion event.
    useEffect(() => {
        if (!pending) return;
        const timer = setInterval(() => mutate(), 3000);
        return () => clearInterval(timer);
    }, [pending]);

    if (!backups || (error && isValidating)) {
        return <BackupSkeleton />;
    }

    // Size and date figures cover the backups on this page; the count covers all of them.
    const done = backups.items.filter((b) => b.isSuccessful);
    const stored = done.reduce((n, b) => n + b.bytes, 0);
    const locked = done.filter((b) => b.isLocked).length;
    const latest = done.reduce<Date | null>((m, b) => (!m || b.createdAt > m ? b.createdAt : m), null);
    const full = backups.backupCount >= limit;

    return (
        <ServerContentBlock title={'Backups'}>
            <FlashMessageRender byKey={'backups'} className={'mb-4'} />
            <div className={'grid gap-6'}>
                <div className={'flex flex-wrap items-end justify-between gap-3'}>
                    <div>
                        <h2>Backups</h2>
                        <p className={'mt-1 text-sm text-mute'}>Snapshots of your server files. Restore one to go back to how things were.</p>
                    </div>
                    <Can action={'backup.create'}>{limit > 0 && !full && <CreateBackupButton />}</Can>
                </div>

                <dl className={'stats'} aria-label={'Backup overview'}>
                    <div>
                        <dt>Slots used</dt>
                        <dd>{backups.backupCount}</dd>
                        <small>of {limit}</small>
                    </div>
                    <div>
                        <dt>Stored</dt>
                        <dd>{bytesToString(stored)}</dd>
                        <small>{locked ? `${locked} locked` : 'None locked'}</small>
                    </div>
                    <div>
                        <dt>Last backup</dt>
                        <dd>{latest ? (Date.now() - latest.getTime() < 60000 ? 'Just now' : formatDistanceToNow(latest, { addSuffix: true }).replace('about ', '')) : 'Never'}</dd>
                        <small>{latest ? format(latest, 'MMM d, yyyy HH:mm') : 'No backups yet'}</small>
                    </div>
                    <div>
                        <dt>Slots free</dt>
                        <dd>{Math.max(0, limit - backups.backupCount)}</dd>
                        <small>{limit === 0 ? 'Backups are disabled' : full ? 'Delete one to make room' : 'Ready for more'}</small>
                    </div>
                </dl>

                <Pagination data={backups} onPageSelect={setPage}>
                    {({ items }) =>
                        !items.length ? (
                            <EmptyState icon={'Archive'}>
                                {page > 1
                                    ? 'No more backups on this page.'
                                    : limit > 0
                                    ? 'No backups yet. Make one before big changes.'
                                    : 'Backups cannot be created for this server.'}
                            </EmptyState>
                        ) : (
                            <ul className={'space-y-2'}>
                                {items.map((backup) => (
                                    <BackupRow key={backup.uuid} backup={backup} />
                                ))}
                            </ul>
                        )
                    }
                </Pagination>

                <section className={'panel'}>
                    <h3 className={'flex items-center gap-2'}>
                        <I.Archive size={16} /> Good to know
                    </h3>
                    <ul className={'mt-3 grid gap-2 text-sm text-mute'}>
                        <li>Restoring stops your server and replaces files with the ones in the backup.</li>
                        <li>A locked backup cannot be deleted until you unlock it, and still uses a slot.</li>
                        <li>Files listed in .pteroignore are left out.</li>
                    </ul>
                </section>
            </div>
        </ServerContentBlock>
    );
};

export default () => {
    const [page, setPage] = useState<number>(1);
    return (
        <ServerBackupContext.Provider value={{ page, setPage }}>
            <BackupContainer />
        </ServerBackupContext.Provider>
    );
};
