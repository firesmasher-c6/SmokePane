import { useEffect, useState } from 'react';
import http from '@/api/http';

type Addresses = Record<string, string>;

let cache: { at: number; request: Promise<Addresses> } | undefined;

export const forgetAddresses = () => {
    cache = undefined;
};

/** Subdomain address per server uuid. Empty until loaded, so callers fall back to the IP. */
export default () => {
    const [addresses, setAddresses] = useState<Addresses>({});

    useEffect(() => {
        let live = true;
        if (!cache || Date.now() - cache.at > 30000) {
            cache = {
                at: Date.now(),
                request: http.get('/api/client/smokepane/addresses').then(({ data }) => data.addresses),
            };
        }
        cache.request.then((a) => live && setAddresses(a)).catch(forgetAddresses);

        return () => {
            live = false;
        };
    }, []);

    return addresses;
};
