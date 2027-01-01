import { useEffect, useState } from 'react';

export interface Custom {
    name: string;
    version: string;
    url: string;
    icon?: string;
    tag?: string;
    text?: string;
}

const defaults = { loaded: false, registration: false, signup_url: '', curseforge: false, proxies: false, spigot: true, mods: true, addons: true, plugins: true, modpacks: true, versions: true, off: [] as string[], custom: [] as Custom[], logo: '', turnstile: '', importer: false, subdomains: false, players: true, bin: true, bin_days: 3, wiper: true, lowres: { enabled: false, memory: 95, disk: 90, cpu: 0, title: '', message: '' }, splitter: false, sso: [] as { id: string; name: string }[] };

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
            .then((saved) => setConfig({ ...defaults, ...saved, loaded: true }))
            .catch(() => setConfig({ ...defaults, loaded: true, plugins: false, mods: false, modpacks: false, versions: false }));
    }, []);
    return config;
};
