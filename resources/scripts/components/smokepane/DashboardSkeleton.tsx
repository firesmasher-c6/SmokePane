import React from 'react';

const Block = ({ className, delay }: { className: string; delay: number }) => (
    <div aria-hidden className={`skeleton ${className}`} style={{ '--sk-delay': `${delay}ms` } as React.CSSProperties} />
);

export default () => (
    <div role={'status'} data-bare aria-busy>
        <span className={'sr-only'}>Loading your servers…</span>
        <Block delay={0} className={'mb-3 h-10 w-full max-w-sm'} />
        <Block delay={60} className={'mb-8 h-5 w-40'} />
        <div className={'grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]'}>
            <div className={'min-w-0 space-y-6'}>
                <div className={'grid grid-cols-2 gap-3 2xl:grid-cols-4'}>
                    {[0, 70, 140, 210].map((d) => (
                        <Block key={d} delay={d} className={'h-24 !rounded-row'} />
                    ))}
                </div>
                <div className={'grid gap-4 md:grid-cols-2'}>
                    {[280, 350, 420, 490].map((d) => (
                        <Block key={d} delay={d} className={'h-40 !rounded-panel'} />
                    ))}
                </div>
            </div>
            <div className={'space-y-6'}>
                <Block delay={200} className={'h-72 !rounded-panel'} />
                <Block delay={300} className={'h-40 !rounded-panel'} />
            </div>
        </div>
    </div>
);
