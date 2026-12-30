import React, { useLayoutEffect, useRef, useState } from 'react';

const B = ({ c, d = 0 }: { c: string; d?: number }) => (
    <div aria-hidden className={`skeleton ${c}`} style={{ '--sk-delay': `${d}ms` } as React.CSSProperties} />
);
const many = (n: number) => Array.from({ length: n }, (_, i) => i);

const Head = () => (
    <div className={'flex flex-wrap items-end justify-between gap-3'}>
        <div>
            <B c={'h-7 w-40'} />
            <B c={'mt-2 h-4 w-64 max-w-full'} />
        </div>
        <B c={'h-10 w-32'} />
    </div>
);

// A list of rows: leading icon, two lines of text, then `cols` columns and `actions` buttons.
const Rows = ({ n, cols = 0, actions = 1, round }: { n: number; cols?: number; actions?: number; round?: boolean }) => (
    <div className={'space-y-2'}>
        {many(n).map((i) => (
            <div key={i} className={'panel flex items-center gap-4'}>
                <B d={i * 60} c={`h-9 w-9 shrink-0 ${round ? '!rounded-full' : ''}`} />
                <div className={'min-w-0 flex-1'}>
                    <B d={i * 60} c={'h-4 w-1/2 max-w-xs'} />
                    <B d={i * 60} c={'mt-2 h-3 w-1/3 max-w-[10rem]'} />
                </div>
                {many(cols).map((k) => (
                    <B key={k} d={i * 60} c={'hidden h-8 w-24 md:block'} />
                ))}
                {many(actions).map((k) => (
                    <B key={k} d={i * 60} c={'h-10 w-10 shrink-0'} />
                ))}
            </div>
        ))}
    </div>
);

const Cards = ({ n, h }: { n: number; h: string }) => (
    <div className={'grid gap-4 md:grid-cols-2'}>
        {many(n).map((i) => (
            <B key={i} d={i * 70} c={`${h} !rounded-panel`} />
        ))}
    </div>
);

const Console = () => (
    <>
        <div className={'flex flex-wrap items-center justify-between gap-3'}>
            <B c={'h-8 w-56'} />
            <div className={'flex gap-2'}>
                {many(3).map((i) => (
                    <B key={i} c={'h-10 w-24'} />
                ))}
            </div>
        </div>
        <div className={'grid gap-4 lg:grid-cols-4'}>
            <B c={'h-96 !rounded-panel lg:col-span-3'} />
            <div className={'space-y-3'}>
                {many(6).map((i) => (
                    <B key={i} d={i * 50} c={'h-14'} />
                ))}
            </div>
        </div>
        <div className={'grid gap-4 md:grid-cols-3'}>
            {many(3).map((i) => (
                <B key={i} c={'h-40 !rounded-panel'} />
            ))}
        </div>
    </>
);

const Files = () => (
    <>
        <div className={'flex flex-wrap items-center justify-between gap-3'}>
            <B c={'h-5 w-52'} />
            <div className={'flex gap-2'}>
                {many(3).map((i) => (
                    <B key={i} c={'h-10 w-28'} />
                ))}
            </div>
        </div>
        <div className={'panel space-y-4'}>
            {many(9).map((i) => (
                <div key={i} className={'flex items-center gap-4'}>
                    <B d={i * 40} c={'h-4 w-4'} />
                    <B d={i * 40} c={`h-4 ${i % 3 ? 'w-40' : 'w-64'} max-w-[45%]`} />
                    <B d={i * 40} c={'ml-auto h-4 w-16'} />
                    <B d={i * 40} c={'hidden h-4 w-32 md:block'} />
                </div>
            ))}
        </div>
    </>
);

const Editor = () => (
    <>
        <B c={'h-5 w-64'} />
        <div className={'panel space-y-3'}>
            {['w-1/3', 'w-2/3', 'w-1/2', 'w-3/4', 'w-1/4', 'w-3/5', 'w-2/5', 'w-1/2', 'w-2/3', 'w-1/3'].map((w, i) => (
                <B key={i} d={i * 30} c={`h-4 ${w}`} />
            ))}
        </div>
        <B c={'ml-auto h-10 w-32'} />
    </>
);

const Startup = () => (
    <>
        <div className={'grid gap-4 lg:grid-cols-3'}>
            <B c={'h-32 !rounded-panel lg:col-span-2'} />
            <B c={'h-32 !rounded-panel'} />
        </div>
        <B c={'h-6 w-32'} />
        <Cards n={4} h={'h-36'} />
    </>
);

const Schedule = () => (
    <>
        <Head />
        <div className={'grid grid-cols-2 gap-3 md:grid-cols-5'}>
            {many(5).map((i) => (
                <B key={i} c={'h-16'} />
            ))}
        </div>
        <Rows n={3} cols={1} actions={2} />
    </>
);

const Form = () => (
    <>
        <Head />
        <div className={'panel space-y-4'}>
            {many(4).map((i) => (
                <div key={i}>
                    <B d={i * 50} c={'h-3 w-24'} />
                    <B d={i * 50} c={'mt-2 h-10 w-full'} />
                </div>
            ))}
        </div>
    </>
);

// First match wins, so the longer paths come before the shorter ones.
const pages: [RegExp, () => JSX.Element][] = [
    [/^\/server\/[^/]+\/files\/(edit|new)/, Editor],
    [/^\/server\/[^/]+\/files/, Files],
    [/^\/server\/[^/]+\/databases/, () => (<><Head /><Rows n={3} cols={2} actions={2} /></>)],
    [/^\/server\/[^/]+\/schedules\/\d+/, Schedule],
    [/^\/server\/[^/]+\/schedules/, () => (<><Head /><Rows n={4} cols={3} actions={0} /></>)],
    [/^\/server\/[^/]+\/users/, () => (<><Head /><Rows n={3} cols={2} actions={2} round /></>)],
    [/^\/server\/[^/]+\/network/, () => (<><Head /><Rows n={2} cols={3} /></>)],
    [/^\/server\/[^/]+\/startup/, Startup],
    [/^\/server\/[^/]+\/settings/, () => (<><Head /><Cards n={4} h={'h-48'} /></>)],
    [/^\/server\/[^/]+\/activity/, () => (<><Head /><Rows n={6} actions={0} round /></>)],
    [/^\/server\/[^/]+\/splitter/, () => (<><Head /><Cards n={2} h={'h-24'} /><Rows n={2} actions={2} /></>)],
    [/^\/server\/[^/]+\/(plugins|modpacks|versions)/, () => (<><Head /><Cards n={6} h={'h-32'} /></>)],
    [/^\/server\/[^/]+\/?$/, Console],
    [/^\/account\/activity/, () => (<><Head /><Rows n={6} actions={0} round /></>)],
    [/^\/account\/(api|ssh)/, () => (<><Head /><Cards n={2} h={'h-72'} /></>)],
    [/^\/account/, Form],
];

export default () => {
    const ref = useRef<HTMLDivElement>(null);
    // Inside a card, dialog or narrow column a whole page layout does not fit, so only a few lines are drawn.
    const [nested, setNested] = useState(false);
    useLayoutEffect(() => {
        const el = ref.current;
        const box = el?.parentElement;
        if (!el || !box) return;
        setNested(!!box.closest('dialog, [role="dialog"], .panel, .account-card, .glass') || (box.clientWidth > 0 && box.clientWidth < 480));
    }, []);
    const path = window.location.pathname;
    const Page = pages.find(([match]) => match.test(path))?.[1] || Form;

    return (
        <div ref={ref} role={'status'} data-bare aria-busy aria-label={'Loading'} className={'sk-page grid w-full min-w-0 grid-cols-1 gap-4'}>
            {nested ? (
                <>
                    <B c={'h-4 w-full'} />
                    <B d={60} c={'h-4 w-5/6'} />
                    <B d={120} c={'h-4 w-2/3'} />
                </>
            ) : (
                <Page />
            )}
        </div>
    );
};
