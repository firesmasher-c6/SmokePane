import React, { Suspense } from 'react';
import styled, { css, keyframes } from 'styled-components/macro';
import tw from 'twin.macro';
import ErrorBoundary from '@/components/elements/ErrorBoundary';
import PageSkeleton from '@/components/smokepane/PageSkeleton';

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

const spin = keyframes`
    to { transform: rotate(360deg); }
`;

// Only for buttons and overlays, where an action is running rather than a page loading.
const Circle = styled.div<Props>`
    ${tw`w-8 h-8`};
    border-width: 3px;
    border-radius: 50%;
    animation: ${spin} 1s cubic-bezier(0.55, 0.25, 0.25, 0.7) infinite;
    border-color: rgba(255, 255, 255, 0.2);
    border-top-color: rgb(255, 255, 255);

    ${(props) =>
        props.size === 'small'
            ? tw`w-4 h-4 border-2`
            : props.size === 'large'
            ? css`
                  ${tw`w-16 h-16`};
                  border-width: 6px;
              `
            : null};
`;

const Spinner: Spinner = ({ centered, ...props }) => {
    if (!centered) return <Circle {...props} />;

    if (props.size === 'small') {
        return (
            <div role={'status'} data-bare aria-label={'Loading'} className={'w-full space-y-2 py-2'}>
                <div aria-hidden className={'skeleton h-4 w-full'} />
                <div aria-hidden className={'skeleton h-4 w-2/3'} />
            </div>
        );
    }

    return <PageSkeleton />;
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
