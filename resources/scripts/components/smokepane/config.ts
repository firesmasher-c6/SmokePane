import { useEffect, useState } from 'react';

export interface Custom {
    name: string;
    version: string;
    url: string;
    icon?: string;
}

const defaults = { plugins: true, modpacks: true, versions: true, off: [] as string[], custom: [] as Custom[], logo: '', splitter: false };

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
