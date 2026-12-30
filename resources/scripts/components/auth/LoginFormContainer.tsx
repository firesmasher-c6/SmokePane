import BrandLogo from '@/components/smokepane/BrandLogo';
import React, { forwardRef } from 'react';
import FlashMessageRender from '@/components/FlashMessageRender';
import { Form } from 'formik';
import { useLocation } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import useConfig from '@/components/smokepane/config';
import Turnstile from '@/components/smokepane/Turnstile';

const errors: Record<string, string> = {
    unavailable: 'That sign-in method is not available.',
    failed: 'Sign-in did not complete. Try again.',
    no_account: 'No account is linked to it or uses its verified email. Sign in with your password, then link it under Account.',
    two_factor: 'Your account has two-factor authentication. Sign in with your password.',
};

const Providers = () => {
    const { sso } = useConfig();
    if (!sso.length) return null;

    return (
        <div className={'mt-6'}>
            <p className={'mb-3 flex items-center gap-3 text-xs text-mute'}>
                <span className={'h-px flex-1 bg-white/10'} />
                or
                <span className={'h-px flex-1 bg-white/10'} />
            </p>
            <div className={'flex flex-col gap-2'}>
                {sso.map((p) => (
                    <a key={p.id} className={'btn btn-ghost btn-lg w-full justify-center border border-white/10 no-underline'} href={`/auth/sso/${p.id}`}>
                        Continue with {p.name}
                    </a>
                ))}
            </div>
        </div>
    );
};

type Props = React.DetailedHTMLProps<React.FormHTMLAttributes<HTMLFormElement>, HTMLFormElement> & {
    title?: string;
};

export default forwardRef<HTMLFormElement, Props>(({ title, ...props }, ref) => {
    const name = useStoreState((state: ApplicationStore) => state.settings.data?.name || 'Pterodactyl');
    const { pathname, search } = useLocation();
    const { turnstile } = useConfig();
    const login = pathname === '/auth/login';
    const error = login && errors[new URLSearchParams(search).get('sso_error') || ''];

    return (
    <main className={'fl-auth animate-fade'}>
        <div className={'w-full max-w-sm'}>
            <div className={'mb-6 flex flex-col items-center gap-3 text-center'}>
                <BrandLogo size={48} />
                {title && <h1>{title}</h1>}
            </div>
            <FlashMessageRender className={'mb-4'} />
            {error && (
                <p role={'alert'} className={'mb-4 rounded-xl border border-red-400/40 bg-red-500/10 p-3 text-sm'}>
                    {error}
                </p>
            )}
            <Form {...props} ref={ref} className={'block w-full'}>
                <div className={'panel w-full'}>
                    {props.children}
                    {turnstile && (login || pathname === '/auth/password') && <Turnstile siteKey={turnstile} />}
                    {login && <Providers />}
                </div>
            </Form>
            <p className={'mt-6 text-center text-xs text-mute'}>
                © {new Date().getFullYear()} {name}
            </p>
        </div>
    </main>
    );
});
