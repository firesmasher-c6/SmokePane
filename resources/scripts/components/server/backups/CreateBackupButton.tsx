import React, { useEffect, useRef, useState } from 'react';
import createServerBackup from '@/api/server/backups/createServerBackup';
import getServerBackups from '@/api/swr/getServerBackups';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import useFlash from '@/plugins/useFlash';
import { httpErrorToHuman } from '@/api/http';

const CreateBackupModal = ({ onClose }: { onClose: () => void }) => {
    const ref = useRef<HTMLDialogElement>(null);
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const { mutate } = getServerBackups();
    const { clearFlashes } = useFlash();
    const [name, setName] = useState('');
    const [ignored, setIgnored] = useState('');
    const [isLocked, setLocked] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        clearFlashes('backups:create');
        ref.current?.showModal();
    }, []);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        setBusy(true);
        setError('');
        createServerBackup(uuid, { name, ignored, isLocked })
            .then((backup) => {
                mutate(
                    (data) => data && { ...data, items: data.items.concat(backup), backupCount: data.backupCount + 1 },
                    false
                );
                onClose();
            })
            .catch((e) => {
                setError(httpErrorToHuman(e));
                setBusy(false);
            });
    };

    return (
        <dialog ref={ref} data-size={'md'} onCancel={(e) => (e.preventDefault(), !busy && onClose())}>
            <button
                type={'button'}
                aria-label={'Close'}
                className={'btn btn-ghost btn-sm absolute right-3 top-3 z-10 !px-3 text-lg'}
                disabled={busy}
                onClick={onClose}
            >
                ×
            </button>
            <h2 className={'pr-12'}>Create backup</h2>
            <form onSubmit={submit} className={'grid gap-3'}>
                <label className={'block'}>
                    <span className={'text-sm'}>Name (optional)</span>
                    <input className={'w-full'} maxLength={191} value={name} onChange={(e) => setName(e.target.value)} />
                </label>
                <label className={'block'}>
                    <span className={'text-sm'}>Ignored files and folders</span>
                    <textarea
                        rows={3}
                        className={'!min-h-0 resize-none'}
                        value={ignored}
                        onChange={(e) => setIgnored(e.target.value)}
                    />
                    <small className={'mt-1 block'}>One per line. Leave empty to use .pteroignore.</small>
                </label>
                <Can action={'backup.delete'}>
                    <label className={'choice'}>
                        <input type={'checkbox'} checked={isLocked} onChange={(e) => setLocked(e.target.checked)} />
                        <span>
                            <span className={'block text-sm'}>Locked</span>
                            <small>Cannot be deleted until unlocked.</small>
                        </span>
                    </label>
                </Can>
                {error && <p role={'alert'}>{error}</p>}
                <div className={'dialog-actions !mt-1'}>
                    <button type={'button'} className={'btn btn-ghost'} disabled={busy} onClick={onClose}>
                        Cancel
                    </button>
                    <button type={'submit'} className={'btn btn-primary'} disabled={busy}>
                        {busy ? 'Starting…' : 'Start backup'}
                    </button>
                </div>
            </form>
        </dialog>
    );
};

export default () => {
    const [open, setOpen] = useState(false);

    return (
        <>
            {open && <CreateBackupModal onClose={() => setOpen(false)} />}
            <button type={'button'} className={'btn btn-primary'} onClick={() => setOpen(true)}>
                Create backup
            </button>
        </>
    );
};
