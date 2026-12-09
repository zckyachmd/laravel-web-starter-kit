import { Select as BaseSelect } from '@base-ui/react/select';
import type { ReactNode } from 'react';
import './select.css';

export type SelectOption = { value: string; label: ReactNode };

export function Select({
    id,
    name,
    value,
    options,
    placeholder,
    allowEmpty = false,
    onValueChange,
    className = '',
    'aria-describedby': ariaDescribedBy,
    'aria-invalid': ariaInvalid,
}: {
    id: string;
    name: string;
    value: string;
    options: readonly SelectOption[];
    placeholder: ReactNode;
    allowEmpty?: boolean;
    onValueChange: (value: string) => void;
    className?: string;
    'aria-describedby'?: string;
    'aria-invalid'?: boolean;
}) {
    const items = allowEmpty ? [{ value: null, label: placeholder }, ...options] : options;

    return (
        <BaseSelect.Root
            id={`${id}-input`}
            name={name}
            items={items}
            value={value || null}
            onValueChange={(nextValue) => onValueChange(nextValue ?? '')}
        >
            <BaseSelect.Trigger
                id={id}
                className={`ui-select react-select__trigger ${className}`.trim()}
                aria-describedby={ariaDescribedBy}
                aria-invalid={ariaInvalid || undefined}
            >
                <BaseSelect.Value placeholder={placeholder} data-ui-select-value />
                <BaseSelect.Icon className="react-select__chevron" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </BaseSelect.Icon>
            </BaseSelect.Trigger>
            <BaseSelect.Portal>
                <BaseSelect.Positioner
                    className="react-select__positioner"
                    side="bottom"
                    align="start"
                    sideOffset={4}
                    alignItemWithTrigger={false}
                >
                    <BaseSelect.Popup className="react-select__popup">
                        <BaseSelect.List className="react-select__listbox">
                            {items.map((item) => (
                                <BaseSelect.Item key={item.value ?? '__empty'} value={item.value} className="react-select__option">
                                    <BaseSelect.ItemText className="react-select__item-text">{item.label}</BaseSelect.ItemText>
                                    <BaseSelect.ItemIndicator className="react-select__selected-indicator" aria-hidden="true">
                                        <svg viewBox="0 0 16 16" width="16" height="16" fill="none" stroke="currentColor" strokeWidth="1.75" aria-hidden="true">
                                            <path d="m2.5 8.5 3.5 3.5 7.5-8" />
                                        </svg>
                                    </BaseSelect.ItemIndicator>
                                </BaseSelect.Item>
                            ))}
                        </BaseSelect.List>
                    </BaseSelect.Popup>
                </BaseSelect.Positioner>
            </BaseSelect.Portal>
        </BaseSelect.Root>
    );
}
