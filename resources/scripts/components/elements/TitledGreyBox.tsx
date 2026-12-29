import React, { memo } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { IconProp } from '@fortawesome/fontawesome-svg-core';
import isEqual from 'react-fast-compare';

interface Props {
    icon?: IconProp;
    title: string | React.ReactNode;
    className?: string;
    children: React.ReactNode;
}

const sentence = (s: string) => s.charAt(0) + s.slice(1).toLowerCase().replace(/\b(sftp|id|2fa|api|ssh)\b/g, (w) => w.toUpperCase());

const TitledGreyBox = ({ icon, title, children, className }: Props) => (
    <section className={`panel ${className || ''}`}>
        {typeof title === 'string' ? (
            <h2 className={'mb-4 break-words'}>
                {icon && <FontAwesomeIcon icon={icon} className={'mr-2 text-mute'} />}
                {title === title.toUpperCase() ? sentence(title) : title}
            </h2>
        ) : (
            <div className={'mb-4'}>{title}</div>
        )}
        {children}
    </section>
);

export default memo(TitledGreyBox, isEqual);
