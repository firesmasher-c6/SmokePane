import React from 'react';

export default ({ title, text, children }: { title: string; text: string; children: React.ReactNode }) => (
    <section className={'acct-section'}>
        <div>
            <h2>{title}</h2>
            <p className={'text-sm text-mute'}>{text}</p>
        </div>
        <div className={'acct-form'}>{children}</div>
    </section>
);
