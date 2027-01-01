import React, { useEffect, useRef, useState } from 'react';
import useConfig from '@/components/smokepane/config';
import useWebsocketEvent from '@/plugins/useWebsocketEvent';
import { SocketEvent, SocketRequest } from '@/components/server/events';
import { ServerContext } from '@/state/server';
import { mbToBytes } from '@/lib/formatters';
import { Alert } from '@/components/elements/alert';
import ContentContainer from '@/components/elements/ContentContainer';

// A single memory or CPU spike is ignored; this many samples in a row are not.
const SAMPLES = 3;

const closed = (key: string) => {
    try {
        return sessionStorage.getItem(key) === '1';
    } catch {
        return false;
    }
};

const Gate: React.FC = ({ children }) => {
    const { lowres } = useConfig();
    const uuid = ServerContext.useStoreState((s) => s.server.data!.uuid);
    const limits = ServerContext.useStoreState((s) => s.server.data!.limits);
    const { connected, instance } = ServerContext.useStoreState((s) => s.socket);
    const key = `smokepane:lowres:${uuid}`;
    const [low, setLow] = useState<string[]>([]);
    const [dismissed, setDismissed] = useState(() => closed(key));
    const streak = useRef({ memory: 0, cpu: 0 });

    // A stopped server only reports its disk use when asked.
    useEffect(() => {
        if (connected && instance) instance.send(SocketRequest.SEND_STATS);
    }, [connected, instance]);

    useWebsocketEvent(SocketEvent.STATS, (data) => {
        let stats: any;
        try {
            stats = JSON.parse(data);
        } catch {
            return;
        }
        // A limit of 0 means unlimited, and a threshold of 0 turns that check off.
        const over = (used: number, limit: number, at: number) => at > 0 && limit > 0 && (used / limit) * 100 >= at;
        const s = streak.current;
        s.memory = over(stats.memory_bytes, mbToBytes(limits.memory), lowres.memory) ? s.memory + 1 : 0;
        s.cpu = over(stats.cpu_absolute, limits.cpu, lowres.cpu) ? s.cpu + 1 : 0;
        const next = [
            ...(s.memory >= SAMPLES ? ['memory'] : []),
            ...(over(stats.disk_bytes, mbToBytes(limits.disk), lowres.disk) ? ['disk space'] : []),
            ...(s.cpu >= SAMPLES ? ['CPU'] : []),
        ];
        setLow((old) => (old.join() === next.join() ? old : next));
    });

    const show = lowres.enabled && !dismissed && low.length > 0;
    const dismiss = () => {
        try {
            sessionStorage.setItem(key, '1');
        } catch {
            /* storage unavailable */
        }
        setDismissed(true);
    };

    return (
        <>
            {show && (
                <ContentContainer className={'mt-4'}>
                    <Alert type={'warning'}>
                        <div className={'flex flex-1 flex-wrap items-center justify-between gap-x-4 gap-y-1'}>
                            <span>
                                {lowres.title || 'This server is running low on'}
                                {lowres.title ? ': ' : ' '}
                                {low.join(', ')}. {lowres.message || 'Free up space or ask for more resources.'}
                            </span>
                            <button type={'button'} className={'font-medium underline underline-offset-2'} onClick={dismiss}>
                                Dismiss
                            </button>
                        </div>
                    </Alert>
                </ContentContainer>
            )}
            {children}
        </>
    );
};

export default Gate;
