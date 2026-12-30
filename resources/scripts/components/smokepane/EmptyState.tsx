import React from 'react';
import * as I from '@/components/smokepane/Icons';

export default ({ icon = 'Archive', children }: { icon?: keyof typeof I; children: React.ReactNode }) => {
    const Icon = I[icon];

    return (
        <div className={'empty-card'}>
            <span className={'empty-icon'}>
                <Icon size={24} />
            </span>
            <p>{children}</p>
        </div>
    );
};
