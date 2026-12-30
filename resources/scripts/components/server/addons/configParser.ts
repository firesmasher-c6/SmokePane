// Finds the simple values in a config file and changes them in place, so comments and layout survive.
export interface Field {
    path: string;
    value: string;
    line: number;
    start: number;
    end: number;
}

const value = (line: string, from: number, comments: boolean) => {
    let start = from;
    while (line[start] === ' ' || line[start] === '\t') start++;
    let end = line.length;
    const quote = line[start];
    if (comments && (quote === '"' || quote === "'")) {
        const close = line.indexOf(quote, start + 1);
        if (close > 0) end = close + 1;
    } else if (comments) {
        const hash = line.slice(start).search(/\s#/);
        if (hash >= 0) end = start + hash;
    }
    while (end > start && /\s/.test(line[end - 1])) end--;
    return { start, end, value: line.slice(start, end) };
};

export const extension = (file: string) => file.split('.').pop()!.toLowerCase();

export const parse = (file: string, text: string): Field[] => {
    const type = extension(file);
    const lines = text.split('\n');
    const fields: Field[] = [];
    const stack: [number, string][] = [];
    let section = '';
    let block = -1;

    lines.forEach((raw, line) => {
        const l = raw.replace(/\r$/, '');
        const trimmed = l.trim();
        const indent = l.length - l.trimStart().length;
        if (block >= 0) {
            if (!trimmed || indent > block) return;
            block = -1;
        }
        if (!trimmed || /^(#|!|;|\/\/)/.test(trimmed) || type === 'json') return;

        if (type === 'yml' || type === 'yaml') {
            const m = l.match(/^(\s*)([^\s:#-][^:#]*|"[^"]*"|'[^']*'):(\s|$)/);
            if (!m) return;
            while (stack.length && stack[stack.length - 1][0] >= indent) stack.pop();
            const found = value(l, m[0].length, true);
            const path = [...stack.map((s) => s[1]), m[2]].join('.');
            if (!found.value || found.value.startsWith('#')) stack.push([indent, m[2]]);
            else if (/^[|>]/.test(found.value)) block = indent;
            else if (!/^[[{&*]/.test(found.value)) fields.push({ path, line, ...found });
            return;
        }

        const header = trimmed.match(/^\[+([^\]]+)\]+$/);
        if (header) {
            section = header[1];
            return;
        }
        const m = l.match(type === 'properties' ? /^\s*([^=:\s]+)\s*[=:]/ : /^\s*([^=:{}]+?)\s*[=:]/);
        if (!m) return;
        const found = value(l, m[0].length, type !== 'properties');
        if (/^[[{]/.test(found.value) && type !== 'properties') return;
        fields.push({ path: section ? `${section}.${m[1]}` : m[1], line, ...found });
    });

    if (type === 'json') return parseJson(text);
    return fields;
};

// For JSON, "line" is the index of the leaf in walking order.
const walk = (node: unknown, path: string[], visit: (path: string, value: unknown, set: (v: unknown) => void) => void) => {
    if (!node || typeof node !== 'object') return;
    Object.entries(node as Record<string, unknown>).forEach(([key, child]) => {
        if (child && typeof child === 'object') walk(child, [...path, key], visit);
        else visit([...path, key].join('.'), child, (v) => ((node as Record<string, unknown>)[key] = v));
    });
};

const parseJson = (text: string) => {
    const fields: Field[] = [];
    try {
        walk(JSON.parse(text), [], (path, v) => fields.push({ path, value: JSON.stringify(v), line: fields.length, start: 0, end: 0 }));
    } catch {
        return [];
    }
    return fields;
};

export const update = (file: string, text: string, field: Field, next: string): string => {
    if (extension(file) === 'json') {
        const root = JSON.parse(text);
        let i = 0;
        walk(root, [], (_, old, set) => {
            if (i++ !== field.line) return;
            if (typeof old === 'string') set(JSON.parse(next));
            else {
                try {
                    set(JSON.parse(next));
                } catch {
                    set(next);
                }
            }
        });
        return JSON.stringify(root, null, 2) + '\n';
    }
    const lines = text.split('\n');
    const l = lines[field.line];
    lines[field.line] = l.slice(0, field.start) + next.replace(/[\r\n]/g, '') + l.slice(field.end);
    return lines.join('\n');
};

// Quotes are part of the stored text; the form shows what is inside them.
export const unquote = (raw: string) => {
    if (raw.length > 1 && raw.startsWith('"') && raw.endsWith('"')) {
        try {
            return { text: JSON.parse(raw) as string, quote: '"' };
        } catch {
            return { text: raw, quote: '' };
        }
    }
    if (raw.length > 1 && raw.startsWith("'") && raw.endsWith("'")) return { text: raw.slice(1, -1), quote: "'" };
    return { text: raw, quote: '' };
};

export const quote = (text: string, mark: string) => (mark === '"' ? JSON.stringify(text) : mark ? mark + text + mark : text);
