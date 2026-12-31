import PageContentBlock, { PageContentBlockProps } from '@/components/elements/PageContentBlock';
import React from 'react';
import { ServerContext } from '@/state/server';

interface Props extends PageContentBlockProps {
    title: string;
    hideHeading?: boolean;
}

const ServerContentBlock: React.FC<Props> = ({ title, hideHeading, children, ...props }) => {
    const name = ServerContext.useStoreState((state) => state.server.data!.name);

    return (
        <PageContentBlock title={`${name} | ${title}`} {...props}>
            {!hideHeading && title !== 'Console' && !title.startsWith('File') && <h1 className={'mb-8 break-words'}>{title}</h1>}
            {children}
        </PageContentBlock>
    );
};

export default ServerContentBlock;
