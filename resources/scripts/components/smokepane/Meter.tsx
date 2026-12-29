import React from 'react';

export default ({ label, value, max, text }: { label: string; value: number; max: number; text: string }) => (
    <div data-meter data-hot={(max > 0 && value / max >= 0.85) || undefined}>
        <div>
            <span>{label}</span>
            <span>{text}</span>
        </div>
        <progress value={Math.max(0, Math.min(value, max))} max={max > 0 ? max : 1} aria-label={label} />
    </div>
);
