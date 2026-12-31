import React, { useEffect, useRef, useState } from 'react';
import { useField, useFormikContext } from 'formik';

interface Props {
    name: string;
    label: string;
    length: number;
    group: number;
    numeric?: boolean;
}

export default ({ name, label, length, group, numeric }: Props) => {
    const [{ value }, , { setValue }] = useField<string>(name);
    const { isSubmitting, submitForm } = useFormikContext();
    const [focused, setFocused] = useState(false);
    const input = useRef<HTMLInputElement>(null);
    const sent = useRef('');
    const complete = value.length === length;

    // Submit once as soon as the last character lands.
    useEffect(() => {
        if (!complete) {
            sent.current = '';
        } else if (sent.current !== value && !isSubmitting) {
            sent.current = value;
            submitForm();
        }
    }, [value, complete, isSubmitting]);

    useEffect(() => {
        if (!isSubmitting) input.current?.focus();
    }, [isSubmitting]);

    const toEnd = () => input.current?.setSelectionRange(value.length, value.length);
    const active = Math.min(value.length, length - 1);

    return (
        <div className={'sp-otp'} data-long={length > 6 || undefined} data-busy={isSubmitting || undefined}>
            <input
                ref={input}
                id={name}
                name={name}
                aria-label={label}
                aria-describedby={`${name}-help`}
                type={'text'}
                inputMode={numeric ? 'numeric' : 'text'}
                autoComplete={numeric ? 'one-time-code' : 'off'}
                autoCapitalize={'off'}
                autoCorrect={'off'}
                spellCheck={false}
                autoFocus
                readOnly={isSubmitting}
                value={value}
                onChange={(e) =>
                    setValue(e.target.value.replace(numeric ? /\D/g : /[^a-zA-Z0-9]/g, '').slice(0, length))
                }
                onFocus={() => {
                    setFocused(true);
                    toEnd();
                }}
                onBlur={() => setFocused(false)}
                onSelect={toEnd}
            />
            {Array.from({ length }, (_, i) => (
                <React.Fragment key={i}>
                    {i > 0 && i % group === 0 && <span className={'sp-otp-gap'} aria-hidden />}
                    <span
                        className={'sp-otp-cell'}
                        aria-hidden
                        data-filled={i < value.length || undefined}
                        data-active={(focused && i === active) || undefined}
                    >
                        {value[i]}
                    </span>
                </React.Fragment>
            ))}
        </div>
    );
};
