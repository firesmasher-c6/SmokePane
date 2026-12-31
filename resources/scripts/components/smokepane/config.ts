import { useEffect, useState } from 'react';

export interface Custom {
    name: string;
    version: string;
    url: string;
    icon?: string;
    tag?: string;
    text?: string;
}

const defaults = { plugins: true, modpacks: true, versions: true, off: [] as string[], custom: [] as Custom[], logo: '', turnstile: '', importer: false, subdomains: false, players: true, bin: true, wiper: true, splitter: false, sso: [] as { id: string; name: string }[] };

export default () => {
    const [config, setConfig] = useState(defaults);
    useEffect(() => {
        fetch('/smokepane/addons.json', { cache: 'no-store' })
            .then((r) => {
                // No file yet means nothing has been switched off.
                if (r.status === 404) return {};
                if (!r.ok) throw new Error('unreadable');
                return r.json();
            })
            .then((saved) => setConfig({ ...defaults, ...saved }))
            .catch(() => setConfig({ ...defaults, plugins: false, modpacks: false, versions: false }));
    }, []);
    return config;
};
