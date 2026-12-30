import React, { Suspense } from 'react';
import ErrorBoundary from '@/components/elements/ErrorBoundary';
import DotSpinner from '@/components/smokepane/DotSpinner';

export type SpinnerSize = 'small' | 'base' | 'large';

interface Props {
    size?: SpinnerSize;
    centered?: boolean;
    isBlue?: boolean;
}

interface Spinner extends React.FC<Props> {
    Size: Record<'SMALL' | 'BASE' | 'LARGE', SpinnerSize>;
    Suspense: React.FC<Props>;
}

const pixels: Record<SpinnerSize, number> = { small: 18, base: 32, large: 48 };

const Spinner: Spinner = ({ centered, size = 'base' }) => {
    if (!centered) return <DotSpinner size={pixels[size]} />;

    return (
        <div role={'status'} data-bare aria-label={'Loading'} className={`spinner-center ${size === 'large' ? 'is-page' : ''}`}>
            <DotSpinner size={pixels[size]} />
        </div>
    );
};
Spinner.displayName = 'Spinner';

Spinner.Size = {
    SMALL: 'small',
    BASE: 'base',
    LARGE: 'large',
};

Spinner.Suspense = ({ children, centered = true, size = Spinner.Size.LARGE, ...props }) => (
    <Suspense fallback={<Spinner centered={centered} size={size} {...props} />}>
        <ErrorBoundary>{children}</ErrorBoundary>
    </Suspense>
);
Spinner.Suspense.displayName = 'Spinner.Suspense';

export default Spinner;
