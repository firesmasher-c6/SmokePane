import React, { useEffect, useState } from 'react';
import Spinner from '@/components/elements/Spinner';
import getFileDownloadUrl from '@/api/server/files/getFileDownloadUrl';
import { httpErrorToHuman } from '@/api/http';
import { previewType } from './fileTypes';

const LIMIT = 100 * 1024 * 1024;

interface Props {
    uuid: string;
    path: string;
    name: string;
    bytes: number;
}

export default ({ uuid, path, name, bytes }: Props) => {
    const [kind, mime] = previewType(name);
    const [url, setUrl] = useState('');
    const [error, setError] = useState(bytes > LIMIT ? 'This file is too large to preview. Download it instead.' : '');

    useEffect(() => {
        if (bytes > LIMIT) return;
        const abort = new AbortController();
        let object = '';
        // The download link is sent as an attachment, so load the bytes and give them a type the browser can show.
        getFileDownloadUrl(uuid, path)
            .then((link) => fetch(link, { signal: abort.signal }))
            .then((response) => {
                if (!response.ok) throw new Error('The file could not be loaded.');
                return response.blob();
            })
            .then((blob) => {
                if (abort.signal.aborted) return;
                object = URL.createObjectURL(new Blob([blob], { type: mime }));
                setUrl(object);
            })
            .catch((e) => !abort.signal.aborted && setError(httpErrorToHuman(e)));
        return () => {
            abort.abort();
            if (object) URL.revokeObjectURL(object);
        };
    }, [uuid, path]);

    const failed = () => setError('Your browser cannot display this file. Download it instead.');

    return (
        <div className={'fm-view'}>
            {error ? (
                <p role={'alert'}>{error}</p>
            ) : !url ? (
                <Spinner centered />
            ) : kind === 'image' ? (
                <img src={url} alt={name} onError={failed} />
            ) : kind === 'pdf' ? (
                <iframe src={url} title={name} />
            ) : kind === 'video' ? (
                <video src={url} controls onError={failed} />
            ) : (
                <audio src={url} controls onError={failed} />
            )}
        </div>
    );
};
