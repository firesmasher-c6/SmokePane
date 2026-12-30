const colors = require('tailwindcss/colors');

const gray = {
    50: '#fafafa', 100: '#fafafa', 200: '#e4e4e7', 300: '#a1a1aa', 400: '#8b8b94',
    500: '#52525b', 600: '#2e2e33', 700: '#141417', 800: '#09090b', 900: '#050506',
};
const mono = { 50: '#fafafa', 100: '#fafafa', 200: '#f4f4f5', 300: '#e4e4e7', 400: '#d4d4d8', 500: '#71717a', 600: '#52525b', 700: '#3f3f46', 800: '#27272a', 900: '#18181b' };

// Colors read the variables written by Admin > Panel Appearance.
const themed = (name, fallback) => ({ opacityValue }) => `rgb(var(--sp-${name}, ${fallback}) / ${opacityValue ?? 1})`;
const radius = (px) => `calc(${px}px * var(--sp-radius, 1))`;

module.exports = {
    content: ['./resources/scripts/**/*.{js,ts,tsx}'],
    theme: {
        extend: {
            fontFamily: {
                display: ['var(--sp-font-display, "Syne")', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                header: ['"Syne"', 'system-ui', 'sans-serif'],
                sans: ['var(--sp-font-sans, "Instrument Sans")', 'ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'sans-serif'],
                serif: ['"Instrument Serif"', 'ui-serif', 'Georgia', 'serif'],
                mono: ['"Geist Mono"', 'ui-monospace', 'SFMono-Regular', 'Menlo', 'Consolas', 'monospace'],
            },
            colors: {
                black: '#050506',
                primary: mono,
                blue: mono,
                cyan: mono,
                gray,
                neutral: gray,
                night: themed('bg', '9 9 11'),
                ink: '#09090b',
                well: '#050506',
                'slate-panel': themed('surface', '17 17 19'),
                'slate-hover': '#18181b',
                line: '#27272a',
                'line-strong': '#3f3f46',
                bone: themed('text', '250 250 250'),
                mute: themed('mute', '161 161 170'),
                ember: { 300: themed('accent', '228 228 231'), 500: '#a1a1aa', 700: '#71717a' },
                status: { running: '#4ade80', busy: '#fbbf24', offline: '#71717a', expired: '#f87171' },
            },
            borderRadius: { ctl: radius(10), row: radius(14), panel: radius(24), tile: radius(32) },
            backgroundImage: {
                ember: 'linear-gradient(90deg, #fafafa 0%, #d4d4d8 100%)',
                'ember-soft': 'linear-gradient(180deg, rgb(var(--sp-primary, 250 250 250)), rgb(var(--sp-primary, 212 212 216) / 0.9))',
            },
            keyframes: {
                fade: { from: { opacity: '0', transform: 'translateY(4px)' }, to: { opacity: '1', transform: 'none' } },
                pop: { from: { opacity: '0', transform: 'scale(0.97)' }, to: { opacity: '1', transform: 'none' } },
                blink: { '0%,100%': { opacity: '1' }, '50%': { opacity: '0.35' } },
                caret: { '0%,49%': { opacity: '1' }, '50%,100%': { opacity: '0' } },
                shimmer: { from: { backgroundPosition: '200% 0' }, to: { backgroundPosition: '-200% 0' } },
                rise: { from: { opacity: '0', transform: 'translateY(10px) scale(0.96)' }, to: { opacity: '1', transform: 'none' } },
            },
            animation: {
                fade: 'fade 160ms ease-out',
                pop: 'pop 160ms ease-out',
                blink: 'blink 1.2s ease-in-out infinite',
                caret: 'caret 1s steps(1) infinite',
                shimmer: 'shimmer 2.2s linear infinite',
                rise: 'rise 380ms cubic-bezier(.2,.8,.2,1) both',
            },
            fontSize: { '2xs': '0.625rem' },
            transitionDuration: { 250: '250ms' },
            borderColor: (theme) => ({ default: theme('colors.neutral.400', 'currentColor') }),
        },
    },
    plugins: [require('@tailwindcss/line-clamp'), require('@tailwindcss/forms')({ strategy: 'class' })],
};
