import React from 'react';
import useConfig from './config';

export default ({ size }: { size: number }) => {
    const { logo } = useConfig();
    return <img src={logo || '/smokepane-logo.svg'} alt={''} width={size} height={size} style={{ objectFit: 'contain' }} />;
};
