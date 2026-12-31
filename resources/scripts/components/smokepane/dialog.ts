interface Options {
    title: string;
    message?: string;
    confirm?: string;
    danger?: boolean;
    /** Text the person has to type before the confirm button unlocks. */
    type?: string;
    notice?: boolean;
}

/** The popup lives in a plain script shared with the admin panel. */
// Falls back to the browser's own popups if that script did not load.
const native = ({ title, message, type, notice }: Options): boolean => {
    const text = [title, message].filter(Boolean).join('\n\n');
    if (notice) {
        window.alert(text);
        return true;
    }
    return type ? window.prompt(`${text}\n\nType ${type} to confirm`) === type : window.confirm(text);
};

export default (options: Options): Promise<boolean> =>
    (window as any).smokepaneDialog?.(options) || Promise.resolve(native(options));
