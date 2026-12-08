import type { ComponentPropsWithoutRef } from 'react';

type InputProps = Omit<ComponentPropsWithoutRef<'input'>, 'size'> & {
    size?: 'sm' | 'md' | 'lg';
};

export function Input({ className, size = 'md', ...props }: InputProps) {
    const classes = ['ui-input', `ui-input--${size}`, className].filter(Boolean).join(' ');

    return <input {...props} className={classes} />;
}
