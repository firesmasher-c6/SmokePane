import React from 'react';

// Nine round dots along three quarters of a circle.
export default ({ size = 32, className = '' }: { size?: number; className?: string }) => (
    <svg aria-hidden width={size} height={size} viewBox={'0 0 44 44'} fill={'none'} className={`dot-spinner ${className}`}>
        <circle
            cx={22}
            cy={22}
            r={18}
            pathLength={48}
            stroke={'currentColor'}
            strokeWidth={size < 24 ? 6 : 4.5}
            strokeLinecap={'round'}
            strokeDasharray={`${'0 4 '.repeat(8)}0 16`}
        />
    </svg>
);
