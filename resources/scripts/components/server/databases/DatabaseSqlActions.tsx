import React, { useEffect, useRef, useState } from 'react';
import http, { httpErrorToHuman } from '@/api/http';
import { ServerContext } from '@/state/server';
import Can from '@/components/elements/Can';
import useFlash from '@/plugins/useFlash';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faDownload, faExternalLinkAlt, faSpinner, faUpload } from '@fortawesome/free-solid-svg-icons';

interface Props {
    database: { id: string; name: string };
}

type ActionProps = Props & { phpMyAdmin: boolean };

const size = (bytes: number) =>
    bytes < 1048576 ? `${Math.max(1, Math.round(bytes / 1024))} KB` : `${(bytes / 1048576).toFixed(1)} MB`;

const ImportDialog = ({ database, url, onClose }: Props & { url: string; onClose: () => void }) => {
    const ref = useRef<HTMLDialogElement>(null);
    const [file, setFile] = useState<File | null>(null);
    const [progress, setProgress] = useState<number | null>(null);
    const [error, setError] = useState('');
    const [done, setDone] = useState<number | null>(null);
    const busy = progress !== null;

    useEffect(() => ref.current?.showModal(), []);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!file) return;
        const data = new FormData();
        data.append('file', file);
        setError('');
        setProgress(0);
        http.post(url, data, {
            timeout: 0,
            onUploadProgress: (p: ProgressEvent) => setProgress(Math.round((p.loaded / p.total) * 100)),
        })
            .then(({ data }) => setDone(data.statements))
            .catch((e) => setError(httpErrorToHuman(e)))
            .then(() => setProgress(null));
    };

    return (
        <dialog ref={ref} data-size={'md'} onCancel={(e) => (e.preventDefault(), !busy && onClose())}>
            <button type={'button'} aria-label={'Close'} className={'sp-x sp-x-corner'} disabled={busy} onClick={onClose}>
                ×
            </button>
            <h2>Import SQL</h2>
            {done !== null ? (
                <div className={'grid gap-3'}>
                    <p role={'status'} className={'break-words'}>
                        Imported into {database.name}. Statements run: {done}.
                    </p>
                    <div className={'dialog-actions !mt-1'}>
                        <button type={'button'} className={'btn btn-primary'} onClick={onClose}>
                            Done
                        </button>
                    </div>
                </div>
            ) : (
                <form onSubmit={submit} className={'grid gap-3'}>
                    <label className={'block'}>
                        <span className={'text-sm'}>SQL file (up to 100 MB)</span>
                        <input
                            type={'file'}
                            accept={'.sql'}
                            className={'w-full'}
                            disabled={busy}
                            onChange={(e) => {
                                const picked = e.target.files?.[0] || null;
                                const tooBig = !!picked && picked.size > 100 * 1048576;
                                setError(tooBig ? 'The file can be at most 100 MB.' : '');
                                setFile(tooBig ? null : picked);
                            }}
                        />
                        {file && <small className={'mt-1 block'}>{size(file.size)}</small>}
                    </label>
                    <small className={'block break-words'}>
                        The file runs against {database.name}. It can replace or delete existing data, and a failed
                        import is not undone. Export first if you need a copy.
                    </small>
                    {busy && (
                        <p role={'status'}>
                            {progress! < 100 ? `Uploading ${progress}%` : 'Running statements. Keep this page open.'}
                        </p>
                    )}
                    {error && (
                        <p role={'alert'} className={'break-words'}>
                            {error}
                        </p>
                    )}
                    <div className={'dialog-actions !mt-1'}>
                        <button type={'button'} className={'btn btn-ghost'} disabled={busy} onClick={onClose}>
                            Cancel
                        </button>
                        <button type={'submit'} className={'btn btn-primary'} disabled={busy || !file}>
                            {busy ? 'Importing…' : 'Import'}
                        </button>
                    </div>
                </form>
            )}
        </dialog>
    );
};

export default ({ database, phpMyAdmin }: ActionProps) => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const url = `/api/client/servers/${uuid}/database-sql/${database.id}`;
    const { addError, clearFlashes } = useFlash();
    const [importing, setImporting] = useState(false);
    const [exporting, setExporting] = useState(false);

    const openPhpMyAdmin = () => {
        clearFlashes('databases');
        // Opened during the click so the browser does not block it.
        const tab = window.open('', '_blank');
        if (!tab) {
            addError({ key: 'databases', message: 'Allow pop-ups for this site to open phpMyAdmin.' });
            return;
        }
        tab.opener = null;
        http.post(`/api/client/servers/${uuid}/phpmyadmin/${database.id}`)
            .then(({ data }) => {
                const form = tab.document.createElement('form');
                form.method = 'POST';
                form.action = data.url;
                const input = tab.document.createElement('input');
                input.type = 'hidden';
                input.name = 'token';
                input.value = data.token;
                form.appendChild(input);
                tab.document.body.appendChild(form);
                form.submit();
            })
            .catch((error) => {
                tab.close();
                addError({ key: 'databases', message: httpErrorToHuman(error) });
            });
    };

    const download = () => {
        clearFlashes('databases');
        setExporting(true);
        http.get(url, { responseType: 'blob', timeout: 0 })
            .then(async ({ data }) => {
                if (!(await (data as Blob).slice(-64).text()).includes('-- Export complete')) {
                    throw new Error('The export was cut off. Try again.');
                }
                const link = document.createElement('a');
                link.href = URL.createObjectURL(data);
                link.download = `${database.name}.sql`;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(link.href), 60000);
            })
            .catch(async (error) => {
                // The error body arrives as a blob too.
                if (error.response?.data instanceof Blob) {
                    try {
                        error.response.data = JSON.parse(await error.response.data.text());
                    } catch (e) {
                        error.response.data = undefined;
                    }
                }
                addError({ key: 'databases', message: httpErrorToHuman(error) });
            })
            .then(() => setExporting(false));
    };

    return (
        <Can action={'database.view_password'}>
            <div className={'sp-db-actions'}>
                {phpMyAdmin && (
                    <button
                        type={'button'}
                        className={'btn btn-sm'}
                        title={'phpMyAdmin'}
                        aria-label={`Open ${database.name} in phpMyAdmin`}
                        onClick={openPhpMyAdmin}
                    >
                        <FontAwesomeIcon icon={faExternalLinkAlt} fixedWidth aria-hidden />
                    </button>
                )}
                <button
                    type={'button'}
                    className={'btn btn-sm'}
                    title={exporting ? 'Exporting…' : 'Export'}
                    aria-label={`Export ${database.name} as SQL`}
                    disabled={exporting}
                    onClick={download}
                >
                    <FontAwesomeIcon icon={exporting ? faSpinner : faDownload} spin={exporting} fixedWidth aria-hidden />
                </button>
                <Can action={'database.update'}>
                    <button
                        type={'button'}
                        className={'btn btn-sm'}
                        title={'Import'}
                        aria-label={`Import SQL into ${database.name}`}
                        onClick={() => setImporting(true)}
                    >
                        <FontAwesomeIcon icon={faUpload} fixedWidth aria-hidden />
                    </button>
                </Can>
            </div>
            {importing && <ImportDialog database={database} url={url} onClose={() => setImporting(false)} />}
        </Can>
    );
};
