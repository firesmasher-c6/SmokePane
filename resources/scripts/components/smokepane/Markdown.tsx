import React from 'react';
import * as Icons from '@/components/smokepane/Icons';

type IconType = React.ComponentType<{ size?: number; className?: string }>;

// `LayoutGrid` is written `:layout-grid:`.
const ICONS = new Map<string, IconType>(
    Object.entries(Icons as unknown as Record<string, IconType>).map(([name, Icon]) => [name.replace(/([a-z])([A-Z])/g, '$1-$2').toLowerCase(), Icon])
);

const VIDEO = /\.(mp4|webm|ogv|mov|m4v)([?#]\S*)?$/i;
const IMAGE = /\.(png|jpe?g|gif|webp|avif|svg)([?#]\S*)?$/i;

const safeLink = (url: string) => /^(https?:\/\/|mailto:|\/(?![/\\])|#)/i.test(url);

const media = (url: string, alt: string, key: React.Key) => {
    if (!/^https:\/\//i.test(url)) return <React.Fragment key={key}>{alt || url}</React.Fragment>;

    return VIDEO.test(url) ? (
        <video key={key} src={url} controls playsInline preload={'metadata'} aria-label={alt || 'Video'} />
    ) : (
        <img key={key} src={url} alt={alt} loading={'lazy'} referrerPolicy={'no-referrer'} />
    );
};

const link = (url: string, children: React.ReactNode, key: React.Key) =>
    safeLink(url) ? (
        <a key={key} href={url} target={'_blank'} rel={'noopener noreferrer'}>
            {children}
        </a>
    ) : (
        <React.Fragment key={key}>{children}</React.Fragment>
    );

const INLINE = [
    '\\\\([\\\\`*_{}\\[\\]()#+\\-.!~:>|])', // 1 escape
    '`([^`\\n]+)`', // 2 code
    '!\\[([^\\]]*)\\]\\(\\s*([^\\s)]+)\\s*\\)', // 3, 4 media
    '\\[((?:!\\[[^\\]]*\\]\\([^)]*\\)|[^\\]])+)\\]\\(\\s*([^\\s)]+)\\s*\\)', // 5, 6 link
    '\\*\\*([\\s\\S]+?)\\*\\*', // 7 bold
    '~~([\\s\\S]+?)~~', // 8 strike
    '\\*([^*\\s](?:[^*]*[^*\\s])?)\\*', // 9 italic
    '\\b_([^_]+)_\\b', // 10 italic
    ':([a-z][a-z0-9-]*):', // 11 icon
    '(https?:\\/\\/[^\\s<]*[^\\s<.,:;!?)\\]\'"*_~])', // 12 bare link
].join('|');

const inline = (text: string): React.ReactNode[] => {
    const pattern = new RegExp(INLINE, 'g');
    const out: React.ReactNode[] = [];
    let last = 0;
    let match: RegExpExecArray | null;

    while ((match = pattern.exec(text))) {
        const [raw, escaped, code, alt, src, label, href, bold, strike, star, under, icon, bare] = match;
        const key = match.index;
        const Icon = icon ? ICONS.get(icon) : undefined;
        out.push(text.slice(last, key));
        last = key + raw.length;

        if (escaped) out.push(escaped);
        else if (code) out.push(<code key={key}>{code}</code>);
        else if (src) out.push(media(src, alt, key));
        else if (href) out.push(link(href, inline(label), key));
        else if (bold) out.push(<strong key={key}>{inline(bold)}</strong>);
        else if (strike) out.push(<del key={key}>{inline(strike)}</del>);
        else if (star || under) out.push(<em key={key}>{inline(star || under)}</em>);
        else if (bare) out.push(VIDEO.test(bare) || IMAGE.test(bare) ? media(bare, '', key) : link(bare, bare, key));
        else if (Icon) out.push(<Icon key={key} size={16} className={'sp-md-icon'} />);
        else {
            // Not an icon: keep the colon and carry on, so `a:b:server:` still finds the icon.
            out.push(':');
            last = pattern.lastIndex = key + 1;
        }
    }
    out.push(text.slice(last));

    return out;
};

const FENCE = /^\s*```/;
const HEADING = /^(#{1,6})\s+(.*)$/;
const RULE = /^\s*([-*_])(\s*\1){2,}\s*$/;
const QUOTE = /^\s*>\s?/;
const ITEM = /^\s*([-*+]|\d{1,9}[.)])\s+/;
const DIVIDER = /^\s*\|?\s*:?-+:?\s*(\|\s*:?-+:?\s*)*\|?\s*$/;

const cells = (line: string) =>
    line
        .trim()
        .replace(/^\||\|$/g, '')
        .split('|')
        .map((c) => c.trim());

const blocks = (source: string): React.ReactNode[] => {
    const lines = source.replace(/\r\n?/g, '\n').split('\n');
    const isTable = (i: number) => lines[i].includes('|') && (lines[i + 1] || '').includes('|') && DIVIDER.test(lines[i + 1]);
    const starts = (i: number) => [FENCE, HEADING, RULE, QUOTE, ITEM].some((r) => r.test(lines[i])) || isTable(i);
    const out: React.ReactNode[] = [];
    let i = 0;

    while (i < lines.length) {
        const key = i;
        const line = lines[i];
        const heading = HEADING.exec(line);

        if (!line.trim()) {
            i++;
        } else if (FENCE.test(line)) {
            const code: string[] = [];
            for (i++; i < lines.length && !FENCE.test(lines[i]); i++) code.push(lines[i]);
            i++;
            out.push(
                <pre key={key}>
                    <code>{code.join('\n')}</code>
                </pre>
            );
        } else if (heading) {
            out.push(React.createElement(`h${Math.min(6, heading[1].length + 2)}`, { key }, inline(heading[2])));
            i++;
        } else if (RULE.test(line)) {
            out.push(<hr key={key} />);
            i++;
        } else if (QUOTE.test(line)) {
            const quote: string[] = [];
            for (; i < lines.length && QUOTE.test(lines[i]); i++) quote.push(lines[i].replace(QUOTE, ''));
            out.push(<blockquote key={key}>{blocks(quote.join('\n'))}</blockquote>);
        } else if (ITEM.test(line)) {
            const ordered = /^\s*\d/.test(line);
            const items: React.ReactNode[] = [];
            for (; i < lines.length && ITEM.test(lines[i]) && /^\s*\d/.test(lines[i]) === ordered; i++) {
                const depth = Math.min(3, Math.floor(/^\s*/.exec(lines[i])![0].length / 2));
                items.push(
                    <li key={i} style={depth ? { marginLeft: `${depth}rem` } : undefined}>
                        {inline(lines[i].replace(ITEM, ''))}
                    </li>
                );
            }
            out.push(
                ordered ? (
                    <ol key={key} start={parseInt(line.trim(), 10)}>
                        {items}
                    </ol>
                ) : (
                    <ul key={key}>{items}</ul>
                )
            );
        } else if (isTable(i)) {
            const head = cells(line);
            const rows: string[][] = [];
            for (i += 2; i < lines.length && lines[i].includes('|'); i++) rows.push(cells(lines[i]));
            out.push(
                <div key={key} className={'sp-md-table'}>
                    <table>
                        <thead>
                            <tr>
                                {head.map((c, n) => (
                                    <th key={n}>{inline(c)}</th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row, r) => (
                                <tr key={r}>
                                    {head.map((_, n) => (
                                        <td key={n}>{inline(row[n] || '')}</td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            );
        } else {
            const text = [line];
            for (i++; i < lines.length && lines[i].trim() && !starts(i); i++) text.push(lines[i]);
            out.push(<p key={key}>{inline(text.join('\n'))}</p>);
        }
    }

    return out;
};

export default ({ source }: { source: string }) => <div className={'sp-md'}>{blocks(source)}</div>;
