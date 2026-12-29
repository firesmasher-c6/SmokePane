import React, { memo, useCallback } from 'react';
import { useField } from 'formik';
import isEqual from 'react-fast-compare';

interface Props {
    isEditable: boolean;
    title: string;
    permissions: string[];
    className?: string;
}

const PermissionTitleBox: React.FC<Props> = memo(({ isEditable, title, permissions, children }) => {
    const [{ value }, , { setValue }] = useField<string[]>('permissions');
    const all = permissions.every((p) => value.includes(p));

    const toggle = useCallback(() => {
        setValue(all ? value.filter((p) => !permissions.includes(p)) : Array.from(new Set([...value, ...permissions])));
    }, [all, permissions, value]);

    return (
        <fieldset className={'perm-box glass-inset min-w-0 !p-3.5'}>
            <div className={'mb-1 flex items-center justify-between gap-2'}>
                <h4 className={'font-display text-base font-bold capitalize'}>{title}</h4>
                {isEditable && (
                    <button type={'button'} className={'btn btn-ghost btn-sm'} onClick={toggle}>
                        {all ? 'None' : 'All'}
                    </button>
                )}
            </div>
            <div className={'grid gap-0.5'}>{children}</div>
        </fieldset>
    );
}, isEqual);

export default PermissionTitleBox;
