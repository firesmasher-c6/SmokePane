import React, { useEffect } from 'react';
import { useStoreActions, useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';

const step = () => Math.floor(Math.random() * 5) + 1;

/** The loading line at the top of the page, in the panel's accent color. */
export default () => {
    const progress = useStoreState((state: ApplicationStore) => state.progress.progress);
    const continuous = useStoreState((state: ApplicationStore) => state.progress.continuous);
    const setProgress = useStoreActions((actions: any) => actions.progress.setProgress) as (value?: number) => void;

    useEffect(() => {
        if (progress === 100) {
            const timer = setTimeout(() => setProgress(undefined), 500);
            return () => clearTimeout(timer);
        }
        if (!continuous) return;
        if (!progress) {
            setProgress(25);
            return;
        }
        if (progress >= 90) return;
        const timer = setTimeout(() => setProgress(Math.min(90, progress + step())), 500);
        return () => clearTimeout(timer);
    }, [progress, continuous]);

    return (
        <div className={'sp-progress'} data-on={(progress || 0) > 0} aria-hidden>
            <div style={{ width: `${progress || 0}%` }} />
        </div>
    );
};
