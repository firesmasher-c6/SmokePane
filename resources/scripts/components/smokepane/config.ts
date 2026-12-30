import { useEffect, useState } from 'react';

export interface Custom {
    name: string;
    version: string;
    url: string;
    icon?: string;
    tag?: string;
    text?: string;
}

const defaults = { plugins: true, modpacks: true, versions: true, off: [] as string[], custom: [] as Custom[], logo: '', turnstile: '', importer: false, subdomains: false, players: true, bin: true, splitter: false, sso: [] as { id: string; name: string }[] };

export default () => {
    const [config, setConfig] = useState(defaults);
    useEffect(() => {
        fetch('/smokepane/addons.json', { cache: 'no-store' })
            .then((r) => (r.ok ? r.json() : {}))
            .then((saved) => setConfig({ ...defaults, ...saved }))
            .catch(() => undefined);
    }, []);
    return config;
};
