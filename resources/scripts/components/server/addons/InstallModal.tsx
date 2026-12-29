import React, { useEffect, useRef, useState } from 'react';
import * as I from '@/components/smokepane/Icons';
import { explain } from './lib';

export interface Build {
    label: string;
    value: any;
}

export interface Picker {
    versions: () => Promise<string[]>;
    builds: (version: string) => Promise<Build[]>;
}

interface Props {
    picker: Picker;
    title: string;
    icon?: React.ReactNode;
    body: React.ReactNode;
    run: (progress: (s: string) => void, version: string, build: Build) => Promise<string>;
    onClose: () => void;
}

export default ({ title, icon, body, picker, run, onClose }: Props) => {
    const ref = useRef<HTMLDialogElement>(null);
    const [phase, setPhase] = useState<'confirm' | 'running' | 'done' | 'error'>('confirm');
    const [text, setText] = useState('');
    const running = phase === 'running';
    const count = text.match(/(\d+) of (\d+)/);

    const [versions, setVersions] = useState<string[]>();
    const [version, setVersion] = useState('');
    const [builds, setBuilds] = useState<Build[]>();
    const [index, setIndex] = useState(0);
    const [problem, setProblem] = useState('');

    useEffect(() => {
        ref.current?.showModal();
        let live = true;
        picker
            .versions()
            .then((v) => live && (setVersions(v), setVersion(v[0] || '')))
            .catch((e) => live && (setVersions([]), setProblem(explain(e))));
        return () => {
            live = false;
        };
    }, []);

    useEffect(() => {
        let live = true;
        setBuilds(undefined);
        setIndex(0);
        if (!version) return;
        setProblem('');
        picker
            .builds(version)
            .then((b) => live && setBuilds(b))
            .catch((e) => live && (setBuilds([]), setProblem(explain(e))));
        return () => {
            live = false;
        };
    }, [version]);

    useEffect(() => {
        if (!running) return;
        const warn = (e: BeforeUnloadEvent) => {
            e.preventDefault();
            e.returnValue = '';
        };
        window.addEventListener('beforeunload', warn);
        return () => window.removeEventListener('beforeunload', warn);
    }, [running]);

    const start = () => {
        const build = builds?.[index];
        if (!build) return;
        setPhase('running');
        setText('Preparing…');
        run(setText, version, build)
            .then((r) => (setText(r), setPhase('done')))
            .catch((e) => (setText(explain(e)), setPhase('error')));
    };

    return (
        <dialog ref={ref} className={'install-modal'} aria-label={title} onCancel={(e) => (e.preventDefault(), !running && onClose())}>
            <div className={'install-head'}>
                <span className={'install-icon'} data-phase={phase}>
                    {phase === 'done' ? <I.Check size={22} /> : phase === 'error' ? <I.Alert size={22} /> : icon || <I.Download size={22} />}
                </span>
                <h2>{phase === 'done' ? 'Installed' : phase === 'error' ? 'Install failed' : title}</h2>
            </div>
            <div className={'install-body'} aria-live={'polite'}>
                {phase === 'confirm' ? (
                    <>
                        {body}
                        <div className={'install-picks'}>
                            <label>
                                Version
                                <select value={version} onChange={(e) => setVersion(e.target.value)} disabled={!versions?.length}>
                                    {!versions && <option>Loading…</option>}
                                    {versions?.map((v) => (
                                        <option key={v}>{v}</option>
                                    ))}
                                </select>
                            </label>
                            <label>
                                Build
                                <select value={index} onChange={(e) => setIndex(Number(e.target.value))} disabled={!builds?.length}>
                                    {!builds && <option>{versions && !version ? 'None' : 'Loading…'}</option>}
                                    {builds?.map((b, i) => (
                                        <option key={i} value={i}>
                                            {b.label}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        </div>
                        {problem && <p role={'alert'}>{problem}</p>}
                        {!problem && versions && !versions.length && <p role={'alert'}>No compatible releases found.</p>}
                    </>
                ) : (
                    <p>{text}</p>
                )}
                {running && (
                    <progress {...(count ? { value: Number(count[1]), max: Number(count[2]) } : {})} aria-label={'Install progress'} />
                )}
            </div>
            <div className={'install-actions'}>
                {!running && (
                    <button type={'button'} className={'btn'} onClick={onClose}>
                        {phase === 'confirm' ? 'Cancel' : 'Close'}
                    </button>
                )}
                {(phase === 'confirm' || phase === 'error') && (
                    <button type={'button'} className={'btn btn-primary'} onClick={start} disabled={!builds?.length}>
                        {phase === 'error' ? <I.Restart /> : <I.Download />} {phase === 'error' ? 'Try again' : 'Install'}
                    </button>
                )}
                {running && <span className={'text-sm text-mute'}>Keep this page open.</span>}
            </div>
        </dialog>
    );
};
