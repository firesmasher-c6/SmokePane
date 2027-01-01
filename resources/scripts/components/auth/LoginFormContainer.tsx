import BrandLogo from '@/components/smokepane/BrandLogo';
import React, { forwardRef } from 'react';
import FlashMessageRender from '@/components/FlashMessageRender';
import { Form } from 'formik';
import { Link, useLocation } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import useConfig from '@/components/smokepane/config';
import Turnstile from '@/components/smokepane/Turnstile';
import ProviderIcon from '@/components/auth/ProviderIcon';

const errors: Record<string, string> = {
    unavailable: 'That sign-in method is not available.',
    failed: 'Sign-in did not complete. Try again.',
    no_account: 'No account is linked to it. Sign in with your password, then link it under Account.',
    two_factor: 'Your account has two-factor authentication. Sign in with your password.',
};

const Providers = () => {
    const { sso } = useConfig();
    if (!sso.length) return null;

    return (
        <div className={'mt-6'}>
            <p className={'sp-or'}>or continue with</p>
            <div className={'sp-sso'} data-many={sso.length > 2 || undefined}>
                {sso.map((p) => (
                    <a key={p.id} className={'sp-sso-btn'} href={`/auth/sso/${p.id}`} aria-label={`Continue with ${p.name}`}>
                        <ProviderIcon id={p.id} />
                        <span>{p.name}</span>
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
    const { turnstile, registration, signup_url: signupUrl } = useConfig();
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
                <div className={'panel sp-auth-card w-full'}>
                    {props.children}
                    {turnstile && (login || /^\/auth\/(password|password\/reset\/[^/]+|register|login\/checkpoint)\/?$/.test(pathname)) && <Turnstile siteKey={turnstile} />}
                    {login && <Providers />}
                    {login && registration && (
                        <p className={'mt-6 text-center text-sm'}>
                            {signupUrl ? <a href={signupUrl}>Create an account</a> : <Link to={'/auth/register'}>Create an account</Link>}
                        </p>
                    )}
                </div>
            </Form>
            <p className={'mt-6 text-center text-xs text-mute'}>
                © {new Date().getFullYear()} {name}
            </p>
        </div>
    </main>
    );
});
