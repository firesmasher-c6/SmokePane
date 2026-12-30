import React from 'react';
import { format, formatDistanceToNow } from 'date-fns';
import { ServerBackup } from '@/api/server/types';
import { bytesToString } from '@/lib/formatters';
import Can from '@/components/elements/Can';
import useWebsocketEvent from '@/plugins/useWebsocketEvent';
import { SocketEvent } from '@/components/server/events';
import getServerBackups from '@/api/swr/getServerBackups';
import BackupContextMenu from './BackupContextMenu';
import * as I from '@/components/smokepane/Icons';

export default ({ backup }: { backup: ServerBackup }) => {
    const { mutate } = getServerBackups();

    useWebsocketEvent(`${SocketEvent.BACKUP_COMPLETED}:${backup.uuid}` as SocketEvent, () => {
        mutate();
    });

    const creating = !backup.completedAt;
    const ready = !creating && backup.isSuccessful;

    return (
        <li className={'panel flex flex-wrap items-center gap-x-4 gap-y-3'}>
            <span aria-hidden className={'grid shrink-0 place-items-center rounded-lg bg-white/10 p-2'}>
                <I.Archive size={20} />
            </span>
            <div className={'min-w-[12rem] flex-1'}>
                <div className={'flex min-w-0 items-center gap-2'}>
                    <h3 className={'truncate'} title={backup.name}>
                        {backup.name}
                    </h3>
                    <span className={'chip shrink-0'} data-tone={ready ? 'good' : creating ? 'warn' : 'bad'}>
                        {ready ? 'Ready' : creating ? 'Creating' : 'Failed'}
                    </span>
                    {backup.isLocked && <span className={'chip shrink-0'}>Locked</span>}
                </div>
                <p className={'mt-1 truncate text-sm text-mute'} title={backup.checksum || undefined}>
                    {ready && <span className={'font-mono'}>{bytesToString(backup.bytes)} · </span>}
                    <span title={format(backup.createdAt, 'PPpp')}>
                        {formatDistanceToNow(backup.createdAt, { addSuffix: true })}
                    </span>
                </p>
            </div>

            <Can action={['backup.download', 'backup.restore', 'backup.delete']} matchAny>
                {!creating && (
                    <div className={'flex flex-wrap gap-2'}>
                        <BackupContextMenu backup={backup} />
                    </div>
                )}
            </Can>
        </li>
    );
};
