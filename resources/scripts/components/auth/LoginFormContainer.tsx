import BrandLogo from '@/components/smokepane/BrandLogo';
import React, { forwardRef } from 'react';
import FlashMessageRender from '@/components/FlashMessageRender';
import { Form } from 'formik';

type Props = React.DetailedHTMLProps<React.FormHTMLAttributes<HTMLFormElement>, HTMLFormElement> & {
    title?: string;
};

export default forwardRef<HTMLFormElement, Props>(({ title, ...props }, ref) => (
    <main className={'fl-auth animate-fade'}>
        <div className={'w-full max-w-sm'}>
            <div className={'mb-6 flex flex-col items-center gap-3 text-center'}>
                <BrandLogo size={48} />
                {title && <h1>{title}</h1>}
            </div>
            <FlashMessageRender className={'mb-4'} />
            <Form {...props} ref={ref} className={'block w-full'}>
                <div className={'panel w-full'}>{props.children}</div>
            </Form>
            <p className={'mt-6 text-center text-xs text-mute'}>
                © {new Date().getFullYear()} Pterodactyl
            </p>
        </div>
    </main>
));
