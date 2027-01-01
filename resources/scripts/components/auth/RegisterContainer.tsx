import React, { useEffect, useRef, useState } from 'react';
import { Link, Redirect } from 'react-router-dom';
import { Formik, FormikHelpers } from 'formik';
import { object, string } from 'yup';
import { useStoreState } from 'easy-peasy';
import Reaptcha from 'reaptcha';
import http, { httpErrorToHuman } from '@/api/http';
import LoginFormContainer from '@/components/auth/LoginFormContainer';
import Field from '@/components/elements/Field';
import Button from '@/components/elements/Button';
import useFlash from '@/plugins/useFlash';
import useConfig from '@/components/smokepane/config';

interface Values {
    email: string;
    name_first: string;
    name_last: string;
}

export default () => {
    const ref = useRef<Reaptcha>(null);
    const [token, setToken] = useState('');
    const { registration, signup_url: signupUrl, loaded } = useConfig();
    const { clearFlashes, addFlash } = useFlash();
    const { enabled: recaptcha, siteKey } = useStoreState((state) => state.settings.data!.recaptcha);

    useEffect(() => {
        clearFlashes();
    }, []);

    if (loaded && (!registration || signupUrl)) return <Redirect to={'/auth/login'} />;

    const submit = (values: Values, { setSubmitting, resetForm }: FormikHelpers<Values>) => {
        clearFlashes();
        const failed = (error: any) => addFlash({ type: 'error', title: 'Error', message: httpErrorToHuman(error) });

        // reCAPTCHA submits the form again once it has a token.
        if (recaptcha && !token) {
            ref.current!.execute().catch((error) => {
                setSubmitting(false);
                failed(error);
            });
            return;
        }

        http.get('/sanctum/csrf-cookie')
            .then(() => http.post('/auth/register', { ...values, 'g-recaptcha-response': token }))
            .then(({ data }) => {
                resetForm();
                addFlash({ type: 'success', title: 'Success', message: data.message });
            })
            .catch(failed)
            .then(() => {
                setToken('');
                ref.current?.reset();
                setSubmitting(false);
            });
    };

    return (
        <Formik
            onSubmit={submit}
            initialValues={{ email: '', name_first: '', name_last: '' }}
            validationSchema={object().shape({
                email: string().email('Enter a valid email address.').required('Enter your email address.'),
                name_first: string().required('Enter your first name.'),
                name_last: string().required('Enter your last name.'),
            })}
        >
            {({ isSubmitting, setSubmitting, submitForm }) => (
                <LoginFormContainer title={'Create an account'}>
                    <div className={'space-y-4'}>
                        <Field light label={'Email'} name={'email'} type={'email'} autoComplete={'email'} />
                        <Field light label={'First name'} name={'name_first'} type={'text'} autoComplete={'given-name'} />
                        <Field light label={'Last name'} name={'name_last'} type={'text'} autoComplete={'family-name'} />
                    </div>
                    <div className={'mt-6'}>
                        <Button type={'submit'} size={'xlarge'} disabled={isSubmitting} isLoading={isSubmitting}>
                            Create account
                        </Button>
                    </div>
                    {recaptcha && (
                        <Reaptcha
                            ref={ref}
                            size={'invisible'}
                            sitekey={siteKey || '_invalid_key'}
                            onVerify={(response) => {
                                setToken(response);
                                submitForm();
                            }}
                            onExpire={() => {
                                setSubmitting(false);
                                setToken('');
                            }}
                        />
                    )}
                    <p className={'mt-6 text-center text-xs'}>
                        <Link to={'/auth/login'} className={'text-mute no-underline hover:text-bone'}>
                            Return to login
                        </Link>
                    </p>
                </LoginFormContainer>
            )}
        </Formik>
    );
};
