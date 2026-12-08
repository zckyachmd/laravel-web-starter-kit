import type { ComponentProps } from 'react';

type BadgeProps = ComponentProps<'span'> & {
    variant?: 'outline' | 'success' | 'warning';
};

export function Badge({ variant = 'outline', className, ...props }: BadgeProps) {
    return <span className={['ui-badge', `ui-badge--${variant}`, className].filter(Boolean).join(' ')} data-slot="badge" {...props} />;
}
