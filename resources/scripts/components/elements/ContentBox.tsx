import React from 'react';
import FlashMessageRender from '@/components/FlashMessageRender';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import tw from 'twin.macro';

type Props = Readonly<
    React.DetailedHTMLProps<React.HTMLAttributes<HTMLDivElement>, HTMLDivElement> & {
        title?: string;
        borderColor?: string;
        showFlashes?: string | boolean;
        showLoadingOverlay?: boolean;
    }
>;

const ContentBox = ({ title, borderColor, showFlashes, showLoadingOverlay, children, ...props }: Props) => (
    <div {...props}>
        <section className={'account-card'}>
            {title && <h2 className={'account-card-title'}>{title}</h2>}
            <div className={'account-card-body'} style={borderColor ? { borderTop: '2px solid #a1a1aa' } : undefined}>
                <SpinnerOverlay visible={showLoadingOverlay || false} />
                {showFlashes && (
                    <FlashMessageRender byKey={typeof showFlashes === 'string' ? showFlashes : undefined} css={tw`mb-4`} />
                )}
                {children}
            </div>
        </section>
    </div>
);

export default ContentBox;
