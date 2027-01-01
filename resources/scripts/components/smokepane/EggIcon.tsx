import React, { useEffect, useState } from 'react';
import useSWR from 'swr';
import http from '@/api/http';

/** The server's egg artwork; the initials stay when no image loads. */
export default ({ uuid, name }: { uuid?: string; name: string }) => {
    const { data } = useSWR<string[]>(
        uuid ? ['/api/client/servers/egg/icon', uuid] : null,
        () => http.get(`/api/client/servers/${uuid}/egg/icon`).then((response) => response.data.images),
        { revalidateOnFocus: false }
    );
    const [index, setIndex] = useState(0);
    useEffect(() => setIndex(0), [uuid, data]);

    return data && data[index] ? (
        <img src={data[index]} alt={''} className={'h-full w-full object-contain p-0.5'} onError={() => setIndex(index + 1)} />
    ) : (
        <>{name.slice(0, 2)}</>
    );
};
