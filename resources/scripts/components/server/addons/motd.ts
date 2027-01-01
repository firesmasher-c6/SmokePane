export interface Style { color?: string; b?: boolean; i?: boolean; u?: boolean; s?: boolean; o?: boolean }
export interface Char extends Style { ch: string }

const NAMES = 'black dark_blue dark_green dark_aqua dark_red dark_purple gold gray dark_gray blue green aqua red light_purple yellow white'.split(' ');
const HEX = '000000 0000aa 00aa00 00aaaa aa0000 aa00aa ffaa00 aaaaaa 555555 5555ff 55ff55 55ffff ff5555 ff55ff ffff55 ffffff'.split(' ').map((h) => `#${h}`);
export const COLORS = NAMES.map((name, i) => ({ name, hex: HEX[i], code: '0123456789abcdef'[i] }));
const FLAGS: [keyof Style, string, string[]][] = [
    ['b', 'l', ['bold', 'b']],
    ['i', 'o', ['italic', 'i', 'em']],
    ['u', 'n', ['underlined', 'u']],
    ['s', 'm', ['strikethrough', 'st']],
    ['o', 'k', ['obfuscated', 'obf']],
];

const colorOf = (name: string): string | undefined => {
    const n = name.toLowerCase().replace('grey', 'gray');
    return /^#[0-9a-f]{6}$/.test(n) ? n : COLORS.find((c) => c.name === n)?.hex;
};

const blend = (stops: string[], t: number) => {
    if (stops.length === 1) return stops[0];
    const at = Math.min(t * (stops.length - 1), stops.length - 1.000001);
    const i = Math.floor(at);
    const part = (k: number) => {
        const a = parseInt(stops[i].slice(k, k + 2), 16);
        const b = parseInt(stops[i + 1].slice(k, k + 2), 16);
        return Math.round(a + (b - a) * (at - i)).toString(16).padStart(2, '0');
    };
    return `#${part(1)}${part(3)}${part(5)}`;
};

const hue = (t: number) => blend(['#ff5555', '#ffff55', '#55ff55', '#55ffff', '#5555ff', '#ff55ff'], t);

export const shade = (chars: Char[], from: number, to: number, stops: string[] | null) =>
    chars.map((c, i) => (i < from || i >= to ? c : { ...c, color: (stops ? blend(stops, (i - from) / Math.max(1, to - from - 1)) : hue((i - from) / Math.max(1, to - from - 1))) }));

interface Frame { name: string; style: Style; stops?: string[] | null; from: number }

export const parse = (source: string): Char[] => {
    let chars: Char[] = [];
    const stack: Frame[] = [];
    const push = (ch: string) => chars.push(Object.assign({ ch }, ...stack.map((f) => f.style)));
    const close = (f: Frame) => {
        if (f.stops === undefined) return;
        const shaded = shade(chars, f.from, chars.length, f.stops);
        // A colour set inside the gradient wins over it.
        chars = chars.map((c, i) => (c.color ? c : shaded[i]));
    };

    for (const token of source.split(/(\\<|<[^<>\n]*>|\n)/)) {
        if (!token) continue;
        if (token === '\\<') {
            push('<');
            continue;
        }
        if (token === '\n') {
            push('\n');
            continue;
        }
        if (token[0] === '<' && token.length > 2 && token.endsWith('>')) {
            const closing = token[1] === '/';
            const [raw, ...args] = token.slice(closing ? 2 : 1, -1).split(':');
            const name = raw.toLowerCase();
            const flag = FLAGS.find((f) => f[2].includes(name));
            const color = ['color', 'colour', 'c'].includes(name) ? colorOf(args[0] || '') : colorOf(name);
            const key = flag ? String(flag[0]) : color || ['color', 'colour', 'c'].includes(name) ? 'color' : name;
            const known = flag || color || ['color', 'colour', 'c', 'gradient', 'rainbow'].includes(name);
            if (name === 'newline' || name === 'br') {
                push('\n');
                continue;
            }
            if (name === 'reset') {
                stack.splice(0).reverse().forEach(close);
                continue;
            }
            if (closing && known) {
                for (let i = stack.length - 1; i >= 0; i--) {
                    if (stack[i].name !== key) continue;
                    stack.splice(i).reverse().forEach(close);
                    break;
                }
                continue;
            }
            if (!closing && known) {
                const stops = name === 'gradient' ? args.map(colorOf).filter(Boolean) as string[] : null;
                stack.push({
                    name: key,
                    from: chars.length,
                    style: flag ? { [flag[0]]: true } : color ? { color } : {},
                    stops: name === 'rainbow' ? null : name === 'gradient' ? (stops!.length ? stops : ['#ffffff', '#000000']) : undefined,
                });
                continue;
            }
        }
        Array.from(token).forEach(push);
    }
    stack.splice(0).reverse().forEach(close);
    return chars;
};

const same = (a: Style, b: Style) => a.color === b.color && FLAGS.every(([k]) => !a[k] === !b[k]);

const runs = (chars: Char[]) =>
    chars.reduce<{ style: Char; text: string }[]>((all, c) => {
        const last = all[all.length - 1];
        if (last && c.ch !== '\n' && last.text !== '\n' && same(last.style, c)) last.text += c.ch;
        else all.push({ style: c, text: c.ch });
        return all;
    }, []);

export const toMini = (chars: Char[]) =>
    runs(chars)
        .map(({ style, text }) => {
            if (text === '\n') return '<newline>';
            const color = style.color && (COLORS.find((c) => c.hex === style.color)?.name || style.color);
            const tags = [...(color ? [color] : []), ...FLAGS.filter(([k]) => style[k]).map((f) => f[2][0])];
            return tags.map((t) => `<${t}>`).join('') + text.replace(/</g, '\\<') + [...tags].reverse().map((t) => `</${t}>`).join('');
        })
        .join('');

/** Section-sign codes for server.properties. Hex colours use the Spigot and Paper form. */
export const toLegacy = (chars: Char[]) =>
    runs(chars)
        .map(({ style, text }) => {
            if (text === '\n') return '\n';
            const named = COLORS.find((c) => c.hex === style.color);
            const color = !style.color ? '§r' : named ? `§${named.code}` : `§x${style.color.slice(1).split('').map((d) => `§${d}`).join('')}`;
            return color + FLAGS.filter(([k]) => style[k]).map((f) => `§${f[1]}`).join('') + text;
        })
        .join('');

export const fromLegacy = (text: string): Char[] => {
    const chars: Char[] = [];
    let style: Style = {};
    const list = Array.from(text);
    for (let i = 0; i < list.length; i++) {
        if (list[i] !== '§' || i + 1 >= list.length) {
            chars.push({ ...(list[i] === '\n' ? {} : style), ch: list[i] });
            if (list[i] === '\n') style = {};
            continue;
        }
        const code = list[++i].toLowerCase();
        const color = COLORS.find((c) => c.code === code);
        const flag = FLAGS.find((f) => f[1] === code);
        if (code === 'x' && i + 12 < list.length) {
            style = { color: `#${[2, 4, 6, 8, 10, 12].map((n) => list[i + n]).join('').toLowerCase()}` };
            i += 12;
        } else if (color) style = { color: color.hex };
        else if (flag) style = { ...style, [flag[0]]: true };
        else if (code === 'r') style = {};
    }
    return chars;
};

const unescape = (v: string) =>
    v.replace(/\\(u[0-9a-fA-F]{4}|.)/g, (_, e) => (e.length > 1 ? String.fromCharCode(parseInt(e.slice(1), 16)) : e === 'n' ? '\n' : e === 't' ? '\t' : e));

const escape = (v: string) =>
    v.replace(/\\/g, '\\\\').replace(/\n/g, '\\n').replace(/[^\x20-\x7e]/g, (c) => `\\u${c.charCodeAt(0).toString(16).padStart(4, '0').toUpperCase()}`).replace(/^ /, '\\ ');

const LINE = { properties: /^motd=(.*)$/m, toml: /^motd\s*=\s*("(?:[^"\\]|\\.)*"|'[^']*')/m };

/** The MOTD in a config file, as MiniMessage. */
export const readMotd = (file: string, content: string): string => {
    const toml = file.endsWith('.toml');
    const found = content.replace(/\r/g, '').match(toml ? LINE.toml : LINE.properties)?.[1];
    if (found === undefined) return '';
    if (!toml) return toMini(fromLegacy(unescape(found)));
    return found[0] === "'" ? found.slice(1, -1) : unescape(found.slice(1, -1));
};

export const writeMotd = (file: string, content: string, source: string): string => {
    const toml = file.endsWith('.toml');
    // Velocity reads MiniMessage itself; vanilla-style servers need legacy codes.
    const line = toml ? `motd = ${JSON.stringify(source.replace(/\n/g, '<newline>'))}` : `motd=${escape(toLegacy(parse(source)))}`;
    const pattern = toml ? LINE.toml : /^motd=.*$/m;
    if (pattern.test(content)) return content.replace(pattern, () => line);
    return toml ? `${line}\n${content}` : `${content.replace(/\n?$/, '\n')}${line}\n`;
};
