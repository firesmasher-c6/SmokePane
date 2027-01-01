import React, { useEffect, useRef, useState } from 'react';
import http from '@/api/http';

const SRC = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
const HEADER = 'X-Turnstile-Token';

export default ({ siteKey }: { siteKey: string }) => {
    const box = useRef<HTMLDivElement>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        let id: string | undefined;
        let live = true;
        const api = () => (window as any).turnstile;
        const clear = () => delete http.defaults.headers.common[HEADER];

        const render = () => {
            if (!live || id !== undefined || !box.current || !api()) return;
            id = api().render(box.current, {
                sitekey: siteKey,
                theme: 'dark',
                size: 'flexible',
                callback: (token: string) => {
                    setFailed(false);
                    http.defaults.headers.common[HEADER] = token;
                },
                'expired-callback': clear,
                'error-callback': () => {
                    clear();
                    setFailed(true);
                },
            });
        };

        // A token works once, so ask for a new one after each attempt.
        const reset = (url?: string) => {
            if (id !== undefined && /\/auth\/(login(\/checkpoint)?|password(\/reset)?|register)$/.test(url || '')) {
                clear();
                api().reset(id);
            }
        };
        const interceptor = http.interceptors.response.use(
            (response) => {
                reset(response.config.url);
                return response;
            },
            (error) => {
                reset(error.config?.url);
                return Promise.reject(error);
            }
        );

        let script = document.querySelector<HTMLScriptElement>(`script[src="${SRC}"]`);
        if (!script) {
            script = document.createElement('script');
            script.src = SRC;
            script.async = true;
            document.head.appendChild(script);
        }
        const onError = () => {
            script!.remove();
            setFailed(true);
        };
        script.addEventListener('load', render);
        script.addEventListener('error', onError);
        render();

        return () => {
            live = false;
            script!.removeEventListener('load', render);
            script!.removeEventListener('error', onError);
            http.interceptors.response.eject(interceptor);
            clear();
            if (id !== undefined) api().remove(id);
        };
    }, [siteKey]);

    return (
        <div className={'mt-6'}>
            <div ref={box} className={'min-h-[65px]'} />
            {failed && (
                <p role={'alert'} className={'mt-2 text-sm text-red-300'}>
                    The security check could not load. Allow challenges.cloudflare.com, then reload the page.
                </p>
            )}
        </div>
    );
};
