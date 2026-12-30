import React from 'react';
import useConfig from './config';

export default ({ size }: { size: number }) => {
    const { logo } = useConfig();
    return <img src={logo || '/assets/svgs/pterodactyl.svg'} alt={''} width={size} height={size} style={{ objectFit: 'contain' }} />;
};
