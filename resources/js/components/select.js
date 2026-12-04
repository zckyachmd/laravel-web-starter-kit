let generatedId = 0;

function setAttributeWhenPresent(element, name, value) {
    if (value) {
        element.setAttribute(name, value);
    } else {
        element.removeAttribute(name);
    }
}

function normalizeSearch(value) {
    return value.normalize('NFD').replace(/\p{M}+/gu, '').toLocaleLowerCase().trim();
}

function enhance(root) {
    const select = root.querySelector('[data-ui-select-native]');
    const trigger = root.querySelector('[data-ui-select-trigger]');
    const valueNode = root.querySelector('[data-ui-select-value]');
    const popup = root.querySelector('[data-ui-select-popup]');
    const listbox = root.querySelector('[data-ui-select-listbox]');
    const emptyStatus = root.querySelector('[data-ui-select-empty]');
    const searchable = root.hasAttribute('data-ui-select-searchable');

    if (!select || !trigger || !popup || !listbox || select.multiple
        || (searchable ? !(trigger instanceof HTMLInputElement) || !emptyStatus : !valueNode)) return;

    if (!select.id) {
        do {
            generatedId += 1;
            select.id = `ui-select-${generatedId}`;
        } while (document.getElementById(select.id) !== select);
    }

    const triggerId = `${select.id}-combobox`;
    const listboxId = `${select.id}-listbox`;
    const valueId = `${select.id}-value`;
    const labels = [...(select.labels ?? [])];
    const labelIds = labels.map((label, index) => {
        if (!label.id) label.id = `${select.id}-label-${index + 1}`;
        label.addEventListener('click', (event) => {
            event.preventDefault();
            trigger.focus();
        });

        return label.id;
    });
    const suppliedLabelledBy = select.getAttribute('aria-labelledby');
    const suppliedLabel = select.getAttribute('aria-label');
    const initialDescription = select.getAttribute('aria-describedby');
    const initialInvalid = select.getAttribute('aria-invalid');
    const items = [];
    let activeIndex = -1;
    let typeahead = '';
    let typeaheadTimer;
    let validationMessage;
    let open = false;

    trigger.id = triggerId;
    listbox.id = listboxId;
    if (valueNode) valueNode.id = valueId;
    trigger.setAttribute('aria-controls', listboxId);
    setAttributeWhenPresent(trigger, 'aria-describedby', initialDescription);
    trigger.setAttribute('aria-haspopup', 'listbox');
    const labelledBy = [...labelIds, suppliedLabelledBy].filter(Boolean).join(' ');
    if (labelledBy) {
        trigger.setAttribute('aria-labelledby', searchable ? labelledBy : `${labelledBy} ${valueId}`);
        listbox.setAttribute('aria-labelledby', labelledBy);
    } else if (suppliedLabel) {
        trigger.setAttribute('aria-label', suppliedLabel);
        listbox.setAttribute('aria-label', suppliedLabel);
    } else if (searchable) {
        const fallbackLabel = trigger.getAttribute('placeholder');
        trigger.setAttribute('aria-label', fallbackLabel);
        listbox.setAttribute('aria-label', fallbackLabel);
    } else {
        trigger.setAttribute('aria-labelledby', valueId);
        listbox.setAttribute('aria-labelledby', valueId);
    }
    if (select.required) trigger.setAttribute('aria-required', 'true');
    if (initialInvalid) trigger.setAttribute('aria-invalid', initialInvalid);
    if (select.matches(':disabled')) trigger.disabled = true;
    if (select.title) trigger.title = select.title;

    function optionIsDisabled(option) {
        return !option || option.disabled || option.parentElement?.disabled === true;
    }

    function buildOptions() {
        listbox.replaceChildren();
        items.length = 0;
        let optionIndex = 0;

        for (const child of select.children) {
            if (child instanceof HTMLOptGroupElement) {
                const group = document.createElement('div');
                group.setAttribute('role', 'group');
                group.setAttribute('aria-label', child.label);
                listbox.append(group);

                for (const option of child.children) {
                    group.append(createOption(option, optionIndex++));
                }
            } else if (child instanceof HTMLOptionElement) {
                listbox.append(createOption(child, optionIndex++));
            }
        }

        syncValue();
    }

    function createOption(option, index) {
        const node = document.createElement('div');
        const label = document.createElement('span');
        const indicator = document.createElement('span');
        node.className = 'ui-select__option';
        node.id = `${select.id}-option-${index + 1}`;
        node.setAttribute('role', 'option');
        node.setAttribute('aria-selected', 'false');
        label.className = 'ui-select__option-label';
        label.textContent = option.label;
        indicator.className = 'ui-select__selected-indicator';
        indicator.setAttribute('aria-hidden', 'true');
        indicator.textContent = '✓';
        node.append(label, indicator);

        if (optionIsDisabled(option)) {
            node.setAttribute('aria-disabled', 'true');
            node.classList.add('ui-select__option--disabled');
        }

        items.push({ native: option, node, searchLabel: searchable ? normalizeSearch(option.label) : '' });
        return node;
    }

    function selectedIndex() {
        return items.findIndex(({ native }) => native.selected);
    }

    function isNavigable(index) {
        const item = items[index];
        return item && !optionIsDisabled(item.native) && !item.node.hidden;
    }

    function setOptionFilter(query) {
        const tokens = normalizeSearch(query).split(/\s+/).filter(Boolean);
        let visible = 0;
        for (const item of items) {
            item.node.hidden = !tokens.every((token) => item.searchLabel.includes(token));
            if (!item.node.hidden) visible++;
        }
        for (const group of listbox.querySelectorAll('[role="group"]')) {
            group.hidden = [...group.children].every((child) => child.hidden);
        }
        const message = visible === 0 ? emptyStatus.dataset.message : '';
        if (emptyStatus.textContent !== message) emptyStatus.textContent = message;
    }

    function clearActive() {
        activeIndex = -1;
        trigger.removeAttribute('aria-activedescendant');
        for (const item of items) item.node.removeAttribute('data-active');
    }

    function findEnabledIndex(start, direction) {
        if (!items.length) return -1;

        for (let offset = 0; offset < items.length; offset += 1) {
            const index = (start + offset * direction + items.length) % items.length;
            if (isNavigable(index)) return index;
        }

        return -1;
    }

    function isRequiredPlaceholder(option, index) {
        return Boolean(option && index === 0 && select.required && option.parentElement === select && option.value === '');
    }

    function syncValue() {
        const index = selectedIndex();
        const selected = items[index]?.native;
        const placeholder = isRequiredPlaceholder(selected, index);
        if (searchable) {
            if (!open) trigger.value = placeholder ? '' : selected?.label ?? '';
        } else {
            valueNode.textContent = selected?.label ?? '';
        }
        trigger.dataset.placeholder = String(placeholder);

        for (const [optionIndex, item] of items.entries()) {
            item.node.setAttribute('aria-selected', String(optionIndex === index && !placeholder));
        }

        if (suppliedLabel && !searchable) {
            trigger.setAttribute('aria-label', `${suppliedLabel}, ${selected?.label ?? ''}`.trim());
        }

        syncDisabled();
        setAttributeWhenPresent(trigger, 'aria-invalid', select.getAttribute('aria-invalid'));
        setAttributeWhenPresent(trigger, 'aria-describedby', [initialDescription, validationMessage?.id].filter(Boolean).join(' '));
    }

    function syncDisabled() {
        const disabled = select.matches(':disabled');
        trigger.disabled = disabled;
        if (disabled) close();
        return disabled;
    }

    function setActive(index, scroll = true) {
        if (!isNavigable(index)) return;

        activeIndex = index;
        for (const [optionIndex, item] of items.entries()) {
            item.node.toggleAttribute('data-active', optionIndex === activeIndex);
        }

        const option = items[activeIndex].node;
        trigger.setAttribute('aria-activedescendant', option.id);
        if (scroll) {
            const row = option.getBoundingClientRect();
            const viewport = listbox.getBoundingClientRect();

            if (row.height >= viewport.height || row.top < viewport.top) {
                listbox.scrollTop += row.top - viewport.top;
            } else if (row.bottom > viewport.bottom) {
                listbox.scrollTop += row.bottom - viewport.bottom;
            }
        }
    }

    function updatePosition() {
        if (!open) return;

        const rect = trigger.getBoundingClientRect();
        if (searchable) {
            // The editable control can open a soft keyboard. Position against what is visible,
            // not against the area hidden by that keyboard.
            const viewport = window.visualViewport;
            const leftEdge = viewport?.offsetLeft ?? 0;
            const topEdge = viewport?.offsetTop ?? 0;
            const width = viewport?.width ?? document.documentElement.clientWidth;
            const height = viewport?.height ?? document.documentElement.clientHeight;
            const margin = 8;
            const gap = 4;
            const popupWidth = Math.min(rect.width, width - margin * 2);
            const left = Math.max(leftEdge + margin, Math.min(rect.left, leftEdge + width - popupWidth - margin));
            popup.style.width = `${popupWidth}px`;
            popup.style.maxHeight = '320px';
            const desired = Math.min(listbox.scrollHeight + emptyStatus.offsetHeight + popup.clientTop * 2, 320);
            const above = Math.max(0, rect.top - topEdge - gap - margin);
            const below = Math.max(0, topEdge + height - rect.bottom - gap - margin);
            const opensAbove = below < desired && above > below;
            const room = opensAbove ? above : below;
            root.dataset.placement = opensAbove ? 'top' : 'bottom';
            popup.style.left = `${left}px`;
            popup.style.top = `${opensAbove ? Math.max(topEdge + margin, rect.top - gap - Math.min(desired, room)) : rect.bottom + gap}px`;
            popup.style.maxHeight = `${Math.min(320, room)}px`;
            return;
        }

        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = document.documentElement.clientHeight;
        const margin = 8;
        const gap = 4;
        const width = Math.min(rect.width, viewportWidth - margin * 2);
        const left = Math.max(margin, Math.min(rect.left, viewportWidth - width - margin));
        const desiredHeight = Math.min(listbox.scrollHeight + popup.clientTop * 2, 320);
        const below = Math.max(0, viewportHeight - rect.bottom - gap - margin);
        const above = Math.max(0, rect.top - gap - margin);
        const opensAbove = below < desiredHeight && above > below;
        const room = opensAbove ? above : below;
        const maxHeight = Math.max(0, Math.min(320, room));
        const height = Math.min(desiredHeight, maxHeight);

        root.dataset.placement = opensAbove ? 'top' : 'bottom';
        popup.style.left = `${left}px`;
        popup.style.top = `${opensAbove ? Math.max(margin, rect.top - gap - height) : rect.bottom + gap}px`;
        popup.style.width = `${width}px`;
        popup.style.maxHeight = `${maxHeight}px`;
    }

    function close() {
        if (!open) return;

        open = false;
        popup.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        clearActive();
        root.removeAttribute('data-open');
        root.removeAttribute('data-placement');
        window.removeEventListener('resize', updatePosition);
        window.removeEventListener('scroll', updatePosition, true);
        window.visualViewport?.removeEventListener('resize', updatePosition);
        window.visualViewport?.removeEventListener('scroll', updatePosition);
        if (searchable) {
            setOptionFilter('');
            syncValue();
        }
    }

    function openPopup(index = selectedIndex(), query = '') {
        if (syncDisabled() || open) return;

        open = true;
        popup.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        root.setAttribute('data-open', '');
        if (searchable) setOptionFilter(query);
        activeIndex = isNavigable(index) ? index : -1;
        if (activeIndex < 0) activeIndex = findEnabledIndex(0, 1);
        updatePosition();
        if (activeIndex >= 0) setActive(activeIndex);
        window.addEventListener('resize', updatePosition, { passive: true });
        window.addEventListener('scroll', updatePosition, { capture: true, passive: true });
        window.visualViewport?.addEventListener('resize', updatePosition, { passive: true });
        window.visualViewport?.addEventListener('scroll', updatePosition, { passive: true });
    }

    function moveActive(direction) {
        const start = activeIndex < 0 ? (direction > 0 ? -1 : 0) : activeIndex;
        const next = findEnabledIndex(start + direction, direction);
        if (next >= 0) setActive(next);
    }

    function selectActive() {
        if (!open || syncDisabled()) return;
        if (!isNavigable(activeIndex)) return;

        select.selectedIndex = items[activeIndex].native.index;
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));
        close();
        trigger.focus();
    }

    function typeaheadMatch(character) {
        const normalized = character.toLocaleLowerCase();
        typeahead = [...typeahead].every((value) => value === normalized) ? normalized : typeahead + normalized;
        window.clearTimeout(typeaheadTimer);
        typeaheadTimer = window.setTimeout(() => { typeahead = ''; }, 700);
        const start = activeIndex >= 0 ? activeIndex + 1 : 0;
        const indexes = [...items.keys()];
        const ordered = [...indexes.slice(start), ...indexes.slice(0, start)];
        const match = ordered.find((index) => !optionIsDisabled(items[index].native)
            && items[index].native.label.trim().toLocaleLowerCase().startsWith(typeahead));

        if (match !== undefined) {
            if (!open) openPopup(match);
            setActive(match);
        }
    }

    trigger.addEventListener('click', () => {
        if (searchable) {
            if (!open) {
                openPopup();
                trigger.select();
            }
        } else if (open) close();
        else openPopup();
    });

    if (searchable) {
        trigger.addEventListener('focus', () => trigger.select());
        const handleSearch = () => {
            if (syncDisabled()) return;
            if (!open) {
                openPopup(-1, trigger.value);
                return;
            }
            setOptionFilter(trigger.value);
            clearActive();
            updatePosition();
            const first = findEnabledIndex(0, 1);
            if (first >= 0) setActive(first);
        };
        trigger.addEventListener('input', (event) => {
            if (!event.isComposing) handleSearch();
        });
        trigger.addEventListener('compositionend', handleSearch);
    }

    trigger.addEventListener('blur', close);

    trigger.addEventListener('keydown', (event) => {
        if (syncDisabled() || event.isComposing) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (!open) openPopup();
            else moveActive(event.key === 'ArrowDown' ? 1 : -1);
        } else if (!searchable && (event.key === 'Home' || event.key === 'End')) {
            event.preventDefault();
            if (!open) openPopup(event.key === 'Home' ? findEnabledIndex(0, 1) : findEnabledIndex(items.length - 1, -1));
            else setActive(event.key === 'Home' ? findEnabledIndex(0, 1) : findEnabledIndex(items.length - 1, -1));
        } else if (event.key === 'Enter' || (!searchable && event.key === ' ')) {
            event.preventDefault();
            if (open) selectActive();
            else openPopup();
        } else if (event.key === 'Escape' && open) {
            event.preventDefault();
            close();
            if (searchable) trigger.select();
        } else if (!searchable && event.key.length === 1 && !event.altKey && !event.ctrlKey && !event.metaKey && !/\s/.test(event.key)) {
            event.preventDefault();
            typeaheadMatch(event.key);
        }
    });

    listbox.addEventListener('pointermove', (event) => {
        if (event.pointerType !== 'mouse') return;
        const option = event.target.closest('[role="option"]');
        const index = items.findIndex((item) => item.node === option);
        if (isNavigable(index)) setActive(index, false);
    });

    listbox.addEventListener('pointerdown', (event) => {
        if (event.target.closest('[role="option"]')) event.preventDefault();
    });

    listbox.addEventListener('click', (event) => {
        if (!open || syncDisabled()) return;
        const option = event.target.closest('[role="option"]');
        const index = items.findIndex((item) => item.node === option);
        if (!isNavigable(index)) return;
        setActive(index, false);
        selectActive();
    });

    select.addEventListener('invalid', (event) => {
        if (!root.hasAttribute('data-enhanced')) return;
        event.preventDefault();
        trigger.setAttribute('aria-invalid', 'true');
        if (!validationMessage) {
            validationMessage = document.createElement('span');
            validationMessage.id = `${select.id}-constraint-error`;
            validationMessage.className = 'ui-field-error';
            validationMessage.setAttribute('role', 'alert');
            root.append(validationMessage);
        }
        validationMessage.textContent = select.validationMessage;
        trigger.setAttribute('aria-describedby', [initialDescription, validationMessage.id].filter(Boolean).join(' '));
        trigger.focus();
    });

    function clearConstraintError() {
        if (!select.validity.valid) return;
        validationMessage?.remove();
        validationMessage = undefined;
        setAttributeWhenPresent(trigger, 'aria-invalid', initialInvalid);
        syncValue();
    }

    select.addEventListener('input', clearConstraintError);
    select.addEventListener('change', clearConstraintError);
    select.addEventListener('change', syncValue);
    select.form?.addEventListener('reset', () => {
        window.requestAnimationFrame(() => {
            validationMessage?.remove();
            validationMessage = undefined;
            if (searchable) close();
            setAttributeWhenPresent(trigger, 'aria-invalid', initialInvalid);
            syncValue();
        });
    });

    document.addEventListener('pointerdown', (event) => {
        if (open && !root.contains(event.target) && !popup.contains(event.target)) close();
    }, { capture: true });

    const disabledObserver = new MutationObserver(syncDisabled);
    const disabledObservation = { attributes: true, attributeFilter: ['disabled'] };
    disabledObserver.observe(select, disabledObservation);
    for (let ancestor = select.parentElement; ancestor; ancestor = ancestor.parentElement) {
        if (ancestor instanceof HTMLFieldSetElement) disabledObserver.observe(ancestor, disabledObservation);
    }

    buildOptions();
    document.body.append(popup);
    select.classList.add('ui-select__native--enhanced');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    root.setAttribute('data-enhanced', '');
    trigger.hidden = false;
}

export function init() {
    document.querySelectorAll('[data-ui-select]').forEach(enhance);
}
