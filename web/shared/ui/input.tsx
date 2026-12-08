import { useState, type ComponentPropsWithoutRef } from 'react';
import { Button } from './button';

type InputProps = Omit<ComponentPropsWithoutRef<'input'>, 'size'> & {
    size?: 'sm' | 'md' | 'lg';
};

export function Input({ className, size = 'md', ...props }: InputProps) {
    const classes = ['ui-input', `ui-input--${size}`, className].filter(Boolean).join(' ');

    return <input {...props} className={classes} />;
}

export function PasswordInput({ language, ...props }: Omit<InputProps, 'type'> & { language: 'id' | 'en' }) {
    const [shown, setShown] = useState(false);
    const hint = language === 'id' ? 'Tekan F2 untuk menampilkan atau menyembunyikan kata sandi.' : 'Press F2 to show or hide the password.';
    const show = language === 'id' ? 'Tampilkan kata sandi' : 'Show password';
    const hide = language === 'id' ? 'Sembunyikan kata sandi' : 'Hide password';
    const hintId = props.id ? props.id + '-visibility' : undefined;

    return <div className="ui-password-input">
        <Input {...props} type={shown ? 'text' : 'password'} className={['ui-password-input__control', props.className].filter(Boolean).join(' ')}
            aria-describedby={[props['aria-describedby'], hintId].filter(Boolean).join(' ') || undefined}
            onKeyDown={(event) => {
                props.onKeyDown?.(event);
                if (!event.defaultPrevented && event.key === 'F2' && !event.altKey && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
                    event.preventDefault();
                    setShown((value) => !value);
                }
            }} />
        <Button variant="ghost" className="ui-button--icon ui-button--sm ui-password-input__toggle"
            aria-label={shown ? hide : show} aria-pressed={shown} aria-controls={props.id} tabIndex={-1}
            disabled={props.disabled} title={hint} onMouseDown={(event) => event.preventDefault()} onClick={() => setShown((value) => !value)}>
            <svg className="ui-icon ui-icon--sm" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M2 12s3.7-6 10-6 10 6 10 6-3.7 6-10 6-10-6-10-6Z" /><circle cx="12" cy="12" r="2.5" />
                {shown && <path d="M4 4l16 16" />}
            </svg>
        </Button>
        {hintId && <span id={hintId} className="sr-only">{hint}</span>}
    </div>;
}
