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
export default (options: Options): Promise<boolean> => (window as any).smokepaneDialog?.(options) || Promise.resolve(false);
