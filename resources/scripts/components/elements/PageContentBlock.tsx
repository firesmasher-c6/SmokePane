import React, { useEffect } from 'react';
import FlashMessageRender from '@/components/FlashMessageRender';

export interface PageContentBlockProps {
    title?: string;
    className?: string;
    showFlashKey?: string;
}

const PageContentBlock: React.FC<PageContentBlockProps> = ({ title, showFlashKey, className, children }) => {
    useEffect(() => {
        if (title) {
            document.title = title;
        }
    }, [title]);

    return (
        <div className={`w-full animate-fade ${className || ''}`}>
            {showFlashKey && <FlashMessageRender byKey={showFlashKey} className={'mb-4'} />}
            {children}
        </div>
    );
};

export default PageContentBlock;
