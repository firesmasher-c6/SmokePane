import React, { useEffect, useState } from 'react';
import { useLocation } from 'react-router-dom';
import http, { httpErrorToHuman } from '@/api/http';
import Section from '@/components/dashboard/AccountSection';
import Input from '@/components/elements/Input';
import Label from '@/components/elements/Label';

interface Provider {
    id: string;
    name: string;
    available: boolean;
    account: string | null;
}

const results: Record<string, [boolean, string]> = {
    linked: [true, 'Account linked. You can now use it to sign in.'],
    taken: [false, 'That provider account is linked to another user. Unlink it there first.'],
    failed: [false, 'Linking did not complete. Try again.'],
};

export default ({ twoFactor }: { twoFactor: boolean }) => {
    const { search } = useLocation();
    const [providers, setProviders] = useState<Provider[]>();
    const [password, setPassword] = useState('');
    const [busy, setBusy] = useState('');
    const [message, setMessage] = useState(results[new URLSearchParams(search).get('sso') || '']);

    const load = () =>
        http
            .get('/api/client/account/sso')
            .then(({ data }) => setProviders(data.providers))
            .catch((error) => setMessage([false, httpErrorToHuman(error)]));

    useEffect(() => {
        load();
    }, []);

    if (providers && !providers.length) return null;

    const act = (p: Provider) => {
        if (!password) return setMessage([false, 'Enter your current password first.']);
        setBusy(p.id);
        setMessage(undefined as any);
        const url = `/api/client/account/sso/${p.id}`;
        const request = p.account
            ? http.delete(url, { data: { password } }).then(() => {
                  setMessage([true, `${p.name} unlinked.`]);
                  setPassword('');
                  return load();
              })
            : http.post(url, { password }).then(({ data }) => {
                  window.location.assign(data.url);
              });
        request.catch((error) => setMessage([false, httpErrorToHuman(error)])).then(() => setBusy(''));
    };

    return (
        <Section title={'Linked accounts'} text={'Sign in with another service.'}>
            {message && (
                <p role={message[0] ? 'status' : 'alert'} className={`mb-4 text-sm ${message[0] ? 'text-green-300' : 'text-red-300'}`}>
                    {message[1]}
                </p>
            )}
            {!providers ? (
                <p className={'text-sm text-mute'}>Loading…</p>
            ) : (
                <>
                    <ul className={'mb-4 divide-y divide-white/10'}>
                        {providers.map((p) => (
                            <li key={p.id} className={'flex items-center justify-between gap-3 py-3 first:pt-0'}>
                                <div className={'min-w-0'}>
                                    <p>{p.name}</p>
                                    <p className={'truncate text-xs text-mute'}>{p.account || 'Not linked'}</p>
                                </div>
                                <button
                                    type={'button'}
                                    className={`btn btn-sm ${p.account ? 'text-red-300' : ''}`}
                                    disabled={!!busy || (!p.account && !p.available)}
                                    aria-busy={busy === p.id}
                                    aria-label={`${p.account ? 'Unlink' : 'Link'} ${p.name}`}
                                    onClick={() => act(p)}
                                >
                                    {p.account ? 'Unlink' : 'Link'}
                                </button>
                            </li>
                        ))}
                    </ul>
                    <Label htmlFor={'sso_password'}>Current password</Label>
                    <Input
                        id={'sso_password'}
                        type={'password'}
                        autoComplete={'current-password'}
                        value={password}
                        onChange={(e: React.ChangeEvent<HTMLInputElement>) => setPassword(e.target.value)}
                    />
                    <p className={'input-help mt-2 text-xs'}>
                        {twoFactor
                            ? 'Two-step verification is on, so sign in with your password. Linked accounts cannot skip it.'
                            : 'Required to link or unlink an account.'}
                    </p>
                </>
            )}
        </Section>
    );
};
