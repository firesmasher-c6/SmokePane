import * as React from 'react';
import Section from '@/components/dashboard/AccountSection';
import FlashMessageRender from '@/components/FlashMessageRender';
import UpdatePasswordForm from '@/components/dashboard/forms/UpdatePasswordForm';
import UpdateEmailAddressForm from '@/components/dashboard/forms/UpdateEmailAddressForm';
import ConfigureTwoFactorForm from '@/components/dashboard/forms/ConfigureTwoFactorForm';
import PageContentBlock from '@/components/elements/PageContentBlock';
import MessageBox from '@/components/MessageBox';
import { useLocation } from 'react-router-dom';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import LinkedAccounts from '@/components/dashboard/LinkedAccounts';

export default () => {
    const { state } = useLocation<undefined | { twoFactorRedirect?: boolean }>();

    const user = useStoreState((s: ApplicationStore) => s.user.data!);
    const twoFactor = !!user.useTotp;

    return (
        <PageContentBlock title={'Account Overview'}>
            <div className={'acct'}>
                <header className={'acct-head'}>
                    <span className={'acct-avatar'} aria-hidden>
                        {user.username.slice(0, 1)}
                        <img src={'/api/client/smokepane/avatar'} alt={''} onError={(e) => (e.currentTarget.style.display = 'none')} />
                    </span>
                    <div className={'acct-who'}>
                        <h1>{user.username}</h1>
                        <p className={'text-sm text-mute'}>{user.email}</p>
                    </div>
                    <span className={'acct-chip'}>Two-step verification {twoFactor ? 'on' : 'off'}</span>
                </header>
                {state?.twoFactorRedirect && (
                    <MessageBox title={'2-Factor Required'} type={'error'}>
                        Your account must have two-factor authentication enabled in order to continue.
                    </MessageBox>
                )}

                <Section title={'Email address'} text={'Used to sign in and to receive account notices.'}>
                    <FlashMessageRender byKey={'account:email'} className={'mb-4'} />
                    <UpdateEmailAddressForm />
                </Section>
                <Section title={'Password'} text={'Choose a password you do not use anywhere else.'}>
                    <FlashMessageRender byKey={'account:password'} className={'mb-4'} />
                    <UpdatePasswordForm />
                </Section>
                <Section title={'Two-step verification'} text={'Ask for a code from your phone when you sign in.'}>
                    <ConfigureTwoFactorForm />
                </Section>
                <LinkedAccounts twoFactor={twoFactor} />
            </div>
        </PageContentBlock>
    );
};
