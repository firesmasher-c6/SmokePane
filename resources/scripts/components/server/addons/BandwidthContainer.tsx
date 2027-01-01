import React, { useEffect, useState } from 'react';
import http from '@/api/http';
import { ServerContext } from '@/state/server';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import Spinner from '@/components/elements/Spinner';
import EmptyState from '@/components/smokepane/EmptyState';
import { explain } from './lib';

interface Sample {
    hour: number;
    rx: number;
    tx: number;
}

const ranges = [
    { name: '24 hours', buckets: 24, hours: 1 },
    { name: '7 days', buckets: 7, hours: 24 },
    { name: '30 days', buckets: 30, hours: 24 },
];

const size = (bytes: number) => {
    const units = ['B', 'KiB', 'MiB', 'GiB', 'TiB'];
    const i = Math.min(units.length - 1, Math.floor(Math.log(Math.max(bytes, 1)) / Math.log(1024)));
    return `${(bytes / 1024 ** i).toFixed(i ? 1 : 0)} ${units[i]}`;
};

export default () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const [data, setData] = useState<Sample[]>();
    const [range, setRange] = useState(ranges[0]);
    const [error, setError] = useState('');

    useEffect(() => {
        http.get(`/api/client/servers/${uuid}/bandwidth`)
            .then(({ data }) => setData(data.data))
            .catch((e) => setError(explain(e)));
    }, [uuid]);

    // Days start at local midnight; hours on the hour.
    const start = new Date();
    start.setMinutes(0, 0, 0);
    if (range.hours === 24) start.setHours(0);
    const bars = Array.from({ length: range.buckets }, (_, i) => {
        const from = new Date(start);
        const back = range.buckets - 1 - i;
        if (range.hours === 24) from.setDate(from.getDate() - back);
        else from.setHours(from.getHours() - back);
        return { from, rx: 0, tx: 0 };
    });
    (data || []).forEach((s) => {
        for (let i = bars.length - 1; i >= 0; i--) {
            if (s.hour * 1000 >= bars[i].from.getTime()) {
                bars[i].rx += Number(s.rx);
                bars[i].tx += Number(s.tx);
                break;
            }
        }
    });
    const rx = bars.reduce((n, b) => n + b.rx, 0);
    const tx = bars.reduce((n, b) => n + b.tx, 0);
    const max = Math.max(1, ...bars.map((b) => b.rx + b.tx));
    const label = (d: Date) =>
        range.hours === 1 ? d.toLocaleTimeString([], { hour: 'numeric' }) : d.toLocaleDateString([], { month: 'short', day: 'numeric' });

    return (
        <ServerContentBlock title={'Bandwidth'}>
            <section className={'panel w-full space-y-5'}>
                <div className={'flex flex-wrap items-center justify-between gap-3'}>
                    <p className={'text-sm text-mute'}>Network traffic for this server.</p>
                    <div className={'flex gap-2'}>
                        {ranges.map((r) => (
                            <button key={r.name} type={'button'} className={`btn btn-sm ${r === range ? 'btn-primary' : ''}`} aria-pressed={r === range} onClick={() => setRange(r)}>
                                {r.name}
                            </button>
                        ))}
                    </div>
                </div>
                {error ? (
                    <p role={'alert'}>{error}</p>
                ) : !data ? (
                    <Spinner centered />
                ) : !data.length ? (
                    <EmptyState icon={'Network'}>No traffic recorded yet. Samples are taken every five minutes while the server runs.</EmptyState>
                ) : (
                    <>
                        <dl className={'bw-totals'}>
                            {[
                                ['Total', rx + tx],
                                ['Received', rx],
                                ['Sent', tx],
                            ].map(([name, n]) => (
                                <div key={name}>
                                    <dt>{name}</dt>
                                    <dd>{size(n as number)}</dd>
                                </div>
                            ))}
                        </dl>
                        <p className={'text-sm text-mute'}>Peak bar: {size(max > 1 ? max : 0)}. Light is received, dim is sent.</p>
                        <div className={'bw-chart'} aria-hidden>
                            {bars.map((b) => (
                                <div key={b.from.getTime()} title={`${label(b.from)}: ${size(b.rx)} received, ${size(b.tx)} sent`}>
                                    <i style={{ height: `${(b.tx / max) * 100}%`, opacity: 0.4 }} />
                                    <i style={{ height: `${(b.rx / max) * 100}%` }} />
                                </div>
                            ))}
                        </div>
                        <div className={'flex justify-between text-xs text-mute'}>
                            <span>{label(bars[0].from)}</span>
                            <span>{label(bars[bars.length - 1].from)}</span>
                        </div>
                        <details>
                            <summary className={'cursor-pointer text-sm'}>Show as a table</summary>
                            <table className={'bw-table'}>
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        <th>Received</th>
                                        <th>Sent</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {bars.map((b) => (
                                        <tr key={b.from.getTime()}>
                                            <td>{label(b.from)}</td>
                                            <td>{size(b.rx)}</td>
                                            <td>{size(b.tx)}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </details>
                    </>
                )}
            </section>
        </ServerContentBlock>
    );
};
