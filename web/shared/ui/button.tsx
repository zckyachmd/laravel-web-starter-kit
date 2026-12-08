import { Button as BaseButton } from '@base-ui/react/button';
import type { ComponentProps } from 'react';

type ButtonVariant = 'primary' | 'secondary' | 'outline' | 'ghost';

export function buttonVariants(variant: ButtonVariant = 'primary', className?: string) {
    return ['ui-button', `ui-button--${variant}`, className].filter(Boolean).join(' ');
}

type ButtonProps = Omit<ComponentProps<typeof BaseButton>, 'className' | 'render' | 'nativeButton'> & {
    variant?: ButtonVariant;
    className?: string;
};

export function Button({ variant, className, type = 'button', ...props }: ButtonProps) {
    return <BaseButton type={type} className={buttonVariants(variant, className)} data-slot="button" {...props} />;
}
