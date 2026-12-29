import React from 'react';
import { useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import Checkbox from '@/components/elements/Checkbox';

interface Props {
    permission: string;
    disabled: boolean;
}

const PermissionRow = ({ permission, disabled }: Props) => {
    const [key, pkey] = permission.split('.', 2);
    const permissions = useStoreState((state: ApplicationStore) => state.permissions.data);

    return (
        <label
            htmlFor={`permission_${permission}`}
            className={`-mx-1.5 flex items-start gap-3 rounded-lg px-1.5 py-1.5 transition-colors hover:bg-white/[0.05] ${
                disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'
            }`}
        >
            <Checkbox id={`permission_${permission}`} name={'permissions'} value={permission} disabled={disabled} />
            <span className={'min-w-0 flex-1'}>
                <span className={'block break-words font-mono text-[13px] leading-5 text-bone'}>{permission}</span>
                {permissions[key].keys[pkey].length > 0 && (
                    <small className={'block leading-snug'}>{permissions[key].keys[pkey]}</small>
                )}
            </span>
        </label>
    );
};

export default PermissionRow;
