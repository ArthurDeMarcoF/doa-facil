const themeKey = 'doafacil-theme';

const readTheme = () => {
    try {
        return localStorage.getItem(themeKey) ?? 'system';
    } catch {
        return 'system';
    }
};

const getEffectiveTheme = (theme = readTheme()) => {
    if (theme === 'light' || theme === 'dark') {
        return theme;
    }

    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
        ? 'dark'
        : 'light';
};

const syncThemeControls = (theme = readTheme()) => {
    const effective = getEffectiveTheme(theme);

    document.querySelectorAll('[data-theme-options] input[name="theme"]').forEach((input) => {
        input.checked = input.value === theme;
    });

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const nextLabel = effective === 'dark' ? 'Ativar tema claro' : 'Ativar tema escuro';
        button.setAttribute('aria-label', nextLabel);
        button.setAttribute('title', nextLabel);
        button.setAttribute('aria-pressed', effective === 'dark' ? 'true' : 'false');
    });
};

const applyTheme = (theme) => {
    if (theme === 'light' || theme === 'dark') {
        document.documentElement.dataset.theme = theme;
    } else {
        delete document.documentElement.dataset.theme;
    }

    syncThemeControls(theme);
};

const saveTheme = (theme) => {
    try {
        localStorage.setItem(themeKey, theme);
    } catch {
        // Sem armazenamento disponível, o tema vale apenas para esta página.
    }

    applyTheme(theme);
};

applyTheme(readTheme());

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch((error) => {
        console.warn('Não foi possível ativar o acesso offline.', error);
    });
}

const normalizeSearchText = (text) => String(text ?? '')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .trim()
    .toLowerCase();

const createSvgIcon = (pathMarkup, className) => {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    svg.setAttribute('class', className);
    svg.innerHTML = pathMarkup;

    return svg;
};

const initCustomSelects = () => {
    const selects = document.querySelectorAll('select.form-control:not([multiple])');

    if (selects.length === 0) {
        return;
    }

    const nativeValueDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    const nativeIndexDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'selectedIndex');
    let openInstance = null;
    let instanceCounter = 0;

    const closeOpenInstance = (returnFocus = false) => {
        if (openInstance) {
            openInstance.close(returnFocus);
        }
    };

    document.addEventListener('pointerdown', (event) => {
        if (!openInstance) {
            return;
        }

        if (!openInstance.wrapper.contains(event.target) && !openInstance.panel.contains(event.target)) {
            openInstance.close(false);
        }
    });

    window.addEventListener('resize', () => {
        if (openInstance) {
            openInstance.positionPanel();
        }
    });

    window.addEventListener('scroll', (event) => {
        if (!openInstance) {
            return;
        }

        if (event.target === openInstance.panel || openInstance.panel.contains(event.target)) {
            return;
        }

        openInstance.positionPanel();
    }, true);

    selects.forEach((select) => {
        if (select.dataset.customSelectReady === 'true') {
            return;
        }

        select.dataset.customSelectReady = 'true';
        instanceCounter += 1;

        const baseId = select.id || `custom-select-${instanceCounter}`;
        const listboxId = `${baseId}-listbox`;
        const valueId = `${baseId}-value`;

        const wrapper = document.createElement('div');
        wrapper.className = 'custom-select';

        if (select.classList.contains('inline-role-select')) {
            wrapper.classList.add('is-inline');
        }

        select.parentNode.insertBefore(wrapper, select);
        wrapper.appendChild(select);

        select.classList.add('custom-select-native');
        select.setAttribute('tabindex', '-1');
        select.setAttribute('aria-hidden', 'true');

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'custom-select-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', listboxId);

        const valueEl = document.createElement('span');
        valueEl.id = valueId;
        valueEl.className = 'custom-select-value';

        const arrowIcon = createSvgIcon('<path d="m6 9 6 6 6-6"/>', 'custom-select-arrow');
        trigger.append(valueEl, arrowIcon);
        wrapper.appendChild(trigger);

        const panel = document.createElement('div');
        panel.id = listboxId;
        panel.className = 'custom-select-panel';
        panel.setAttribute('role', 'listbox');
        panel.setAttribute('tabindex', '-1');
        panel.hidden = true;
        document.body.appendChild(panel);

        // Connect existing <label> to custom trigger and listbox
        let labelEl = null;

        if (select.id) {
            labelEl = document.querySelector(`label[for="${CSS.escape(select.id)}"]`);
        }

        if (!labelEl) {
            labelEl = select.closest('label');
        }

        if (labelEl) {
            if (!labelEl.id) {
                labelEl.id = `${baseId}-label`;
            }

            trigger.setAttribute('aria-labelledby', `${labelEl.id} ${valueId}`);
            panel.setAttribute('aria-labelledby', labelEl.id);

            labelEl.addEventListener('click', (event) => {
                if (event.target.closest('.custom-select')) {
                    return;
                }

                event.preventDefault();

                if (!trigger.disabled) {
                    trigger.focus();
                }
            });
        } else if (select.getAttribute('aria-label')) {
            trigger.setAttribute('aria-label', select.getAttribute('aria-label'));
            panel.setAttribute('aria-label', select.getAttribute('aria-label'));
        } else if (select.getAttribute('aria-labelledby')) {
            const labelIds = select.getAttribute('aria-labelledby');
            trigger.setAttribute('aria-labelledby', `${labelIds} ${valueId}`);
            panel.setAttribute('aria-labelledby', labelIds);
        }

        if (select.getAttribute('aria-describedby')) {
            trigger.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
        }

        let optionEls = [];
        let activeIndex = -1;
        let isOpen = false;
        let typeBuffer = '';
        let typeTimeout = null;

        const isOptionDisabled = (index) => {
            const opt = select.options[index];

            return !opt || opt.disabled || Boolean(opt.closest('optgroup[disabled]'));
        };

        const findEnabledIndex = (startIndex, direction) => {
            const count = select.options.length;
            let idx = startIndex;

            while (idx >= 0 && idx < count) {
                if (!isOptionDisabled(idx)) {
                    return idx;
                }

                idx += direction;
            }

            return -1;
        };

        const setActiveIndex = (index, scrollIntoView = true) => {
            optionEls.forEach((el, i) => {
                el.classList.toggle('is-active', i === index);
            });

            activeIndex = index;

            if (index >= 0 && optionEls[index]) {
                trigger.setAttribute('aria-activedescendant', optionEls[index].id);

                if (scrollIntoView) {
                    optionEls[index].scrollIntoView({ block: 'nearest' });
                }
            } else {
                trigger.removeAttribute('aria-activedescendant');
            }
        };

        const syncAttributes = () => {
            trigger.disabled = select.disabled;

            const invalidAttr = select.getAttribute('aria-invalid');

            if (invalidAttr) {
                trigger.setAttribute('aria-invalid', invalidAttr);
            } else {
                trigger.removeAttribute('aria-invalid');
            }

            if (select.required) {
                trigger.setAttribute('aria-required', 'true');
            } else {
                trigger.removeAttribute('aria-required');
            }

            if (select.disabled && isOpen) {
                instance.close(false);
            }
        };

        const syncSelectionDisplay = () => {
            const selectedIndex = select.selectedIndex;
            const selectedOption = selectedIndex >= 0 ? select.options[selectedIndex] : null;
            const labelText = selectedOption ? selectedOption.textContent.trim() : '';

            valueEl.textContent = labelText;
            valueEl.classList.toggle('is-placeholder', Boolean(selectedOption && selectedOption.value === ''));

            optionEls.forEach((el, idx) => {
                el.setAttribute('aria-selected', idx === selectedIndex ? 'true' : 'false');
            });
        };

        const buildOptions = () => {
            panel.innerHTML = '';
            optionEls = [];

            Array.from(select.options).forEach((option, index) => {
                const item = document.createElement('div');
                item.id = `${baseId}-opt-${index}`;
                item.className = 'custom-select-option';
                item.setAttribute('role', 'option');
                item.dataset.index = String(index);
                item.setAttribute('aria-selected', index === select.selectedIndex ? 'true' : 'false');

                if (isOptionDisabled(index)) {
                    item.setAttribute('aria-disabled', 'true');
                }

                const textSpan = document.createElement('span');
                textSpan.className = 'custom-select-option-label';
                textSpan.textContent = option.textContent.trim();

                const checkIcon = createSvgIcon('<path d="m5 12.5 4.5 4.5L19 7.5"/>', 'custom-select-option-check');
                item.append(textSpan, checkIcon);

                item.addEventListener('pointerenter', () => {
                    if (!isOptionDisabled(index)) {
                        setActiveIndex(index, false);
                    }
                });

                item.addEventListener('click', (event) => {
                    event.preventDefault();

                    if (isOptionDisabled(index)) {
                        return;
                    }

                    commitSelection(index);
                    instance.close(true);
                });

                panel.appendChild(item);
                optionEls.push(item);
            });

            syncSelectionDisplay();
            syncAttributes();
        };

        const commitSelection = (index) => {
            if (isOptionDisabled(index)) {
                return;
            }

            const changed = select.selectedIndex !== index;
            nativeIndexDescriptor.set.call(select, index);
            syncSelectionDisplay();

            if (select.checkValidity()) {
                if (trigger.getAttribute('aria-invalid') === 'true' && select.getAttribute('aria-invalid') !== 'true') {
                    trigger.removeAttribute('aria-invalid');
                }
            }

            if (changed) {
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
        };

        const positionPanel = () => {
            if (!isOpen) {
                return;
            }

            const rect = trigger.getBoundingClientRect();

            if (rect.bottom < 0 || rect.top > window.innerHeight) {
                instance.close(false);

                return;
            }

            const margin = 8;
            const gap = 6;
            const maxPanelWidth = Math.max(160, window.innerWidth - margin * 2);
            const targetMinWidth = Math.min(rect.width, maxPanelWidth);

            panel.style.minWidth = `${targetMinWidth}px`;
            panel.style.maxWidth = `${maxPanelWidth}px`;
            panel.style.maxHeight = '16rem';

            const panelWidth = panel.offsetWidth;
            let left = rect.left;

            if (left + panelWidth > window.innerWidth - margin) {
                left = Math.max(margin, window.innerWidth - margin - panelWidth);
            }

            if (left < margin) {
                left = margin;
            }

            const spaceBelow = window.innerHeight - rect.bottom - gap - margin;
            const spaceAbove = rect.top - gap - margin;
            const naturalHeight = Math.min(panel.scrollHeight + 12, 256);
            const openUpward = spaceBelow < naturalHeight && spaceAbove > spaceBelow;

            panel.classList.toggle('is-upward', openUpward);

            if (openUpward) {
                const maxH = Math.max(110, Math.min(256, spaceAbove));
                panel.style.maxHeight = `${maxH}px`;
                const finalHeight = Math.min(naturalHeight, maxH);
                panel.style.top = `${Math.max(margin, rect.top - gap - finalHeight)}px`;
            } else {
                const maxH = Math.max(110, Math.min(256, spaceBelow));
                panel.style.maxHeight = `${maxH}px`;
                panel.style.top = `${rect.bottom + gap}px`;
            }

            panel.style.left = `${left}px`;
        };

        const instance = {
            wrapper,
            panel,
            positionPanel,
            open(initialIndex = null) {
                if (trigger.disabled || isOpen) {
                    return;
                }

                closeOpenInstance(false);

                isOpen = true;
                openInstance = instance;
                wrapper.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');

                panel.hidden = false;
                panel.style.visibility = 'hidden';
                positionPanel();
                panel.style.visibility = '';

                let targetIndex = initialIndex;

                if (targetIndex === null || isOptionDisabled(targetIndex)) {
                    targetIndex = !isOptionDisabled(select.selectedIndex)
                        ? select.selectedIndex
                        : findEnabledIndex(0, 1);
                }

                setActiveIndex(targetIndex, true);
            },
            close(returnFocus = false) {
                if (!isOpen) {
                    return;
                }

                isOpen = false;

                if (openInstance === instance) {
                    openInstance = null;
                }

                wrapper.classList.remove('is-open');
                trigger.setAttribute('aria-expanded', 'false');
                trigger.removeAttribute('aria-activedescendant');
                panel.hidden = true;
                panel.classList.remove('is-upward');
                activeIndex = -1;

                if (returnFocus && !trigger.disabled) {
                    trigger.focus();
                }
            },
        };

        const handleTypeAhead = (key) => {
            clearTimeout(typeTimeout);
            const normalizedKey = normalizeSearchText(key);

            if (!normalizedKey) {
                return;
            }

            const sameRepeatedChar = typeBuffer.length === 1 && typeBuffer === normalizedKey;
            typeBuffer = sameRepeatedChar ? normalizedKey : `${typeBuffer}${normalizedKey}`;

            typeTimeout = setTimeout(() => {
                typeBuffer = '';
            }, 600);

            const count = select.options.length;
            const start = sameRepeatedChar
                ? ((isOpen ? activeIndex : select.selectedIndex) + 1) % count
                : 0;

            const findMatch = (predicate) => {
                for (let offset = 0; offset < count; offset += 1) {
                    const idx = (start + offset) % count;

                    if (isOptionDisabled(idx)) {
                        continue;
                    }

                    const text = normalizeSearchText(select.options[idx].textContent);

                    if (predicate(text)) {
                        return idx;
                    }
                }

                return -1;
            };

            let matchIndex = findMatch((text) => text.startsWith(typeBuffer));

            if (matchIndex === -1 && typeBuffer.length > 1) {
                matchIndex = findMatch((text) => text.includes(typeBuffer));
            }

            if (matchIndex !== -1) {
                if (isOpen) {
                    setActiveIndex(matchIndex, true);
                } else {
                    commitSelection(matchIndex);
                }
            }
        };

        trigger.addEventListener('click', () => {
            if (isOpen) {
                instance.close(false);
            } else {
                instance.open();
            }
        });

        trigger.addEventListener('keydown', (event) => {
            if (trigger.disabled) {
                return;
            }

            const { key } = event;

            if (!isOpen) {
                if (key === 'Enter' || key === ' ' || key === 'ArrowDown' || key === 'ArrowUp') {
                    event.preventDefault();
                    instance.open();

                    return;
                }

                if (key === 'Home') {
                    event.preventDefault();
                    const firstIdx = findEnabledIndex(0, 1);

                    if (firstIdx !== -1) {
                        commitSelection(firstIdx);
                    }

                    return;
                }

                if (key === 'End') {
                    event.preventDefault();
                    const lastIdx = findEnabledIndex(select.options.length - 1, -1);

                    if (lastIdx !== -1) {
                        commitSelection(lastIdx);
                    }

                    return;
                }

                if (key.length === 1 && !event.ctrlKey && !event.altKey && !event.metaKey) {
                    event.preventDefault();
                    handleTypeAhead(key);
                }

                return;
            }

            if (key === 'Escape') {
                event.preventDefault();
                instance.close(true);

                return;
            }

            if (key === 'Tab') {
                instance.close(false);

                return;
            }

            if (key === 'ArrowDown') {
                event.preventDefault();
                const nextIdx = findEnabledIndex(activeIndex + 1, 1);

                if (nextIdx !== -1) {
                    setActiveIndex(nextIdx, true);
                }

                return;
            }

            if (key === 'ArrowUp') {
                event.preventDefault();
                const prevIdx = findEnabledIndex(activeIndex - 1, -1);

                if (prevIdx !== -1) {
                    setActiveIndex(prevIdx, true);
                }

                return;
            }

            if (key === 'Home') {
                event.preventDefault();
                const firstIdx = findEnabledIndex(0, 1);

                if (firstIdx !== -1) {
                    setActiveIndex(firstIdx, true);
                }

                return;
            }

            if (key === 'End') {
                event.preventDefault();
                const lastIdx = findEnabledIndex(select.options.length - 1, -1);

                if (lastIdx !== -1) {
                    setActiveIndex(lastIdx, true);
                }

                return;
            }

            if (key === 'Enter' || (key === ' ' && typeBuffer === '')) {
                event.preventDefault();

                if (activeIndex >= 0 && !isOptionDisabled(activeIndex)) {
                    commitSelection(activeIndex);
                }

                instance.close(true);

                return;
            }

            if (key.length === 1 && !event.ctrlKey && !event.altKey && !event.metaKey) {
                event.preventDefault();
                handleTypeAhead(key);
            }
        });

        select.addEventListener('change', () => {
            syncSelectionDisplay();
        });

        select.addEventListener('invalid', () => {
            trigger.setAttribute('aria-invalid', 'true');

            if (!trigger.disabled) {
                trigger.focus();
            }
        });

        if (select.form) {
            select.form.addEventListener('reset', () => {
                setTimeout(() => {
                    syncSelectionDisplay();
                    syncAttributes();
                }, 0);
            });
        }

        if (nativeValueDescriptor) {
            Object.defineProperty(select, 'value', {
                configurable: true,
                get() {
                    return nativeValueDescriptor.get.call(this);
                },
                set(newValue) {
                    nativeValueDescriptor.set.call(this, newValue);
                    syncSelectionDisplay();
                },
            });
        }

        if (nativeIndexDescriptor) {
            Object.defineProperty(select, 'selectedIndex', {
                configurable: true,
                get() {
                    return nativeIndexDescriptor.get.call(this);
                },
                set(newIndex) {
                    nativeIndexDescriptor.set.call(this, newIndex);
                    syncSelectionDisplay();
                },
            });
        }

        const observer = new MutationObserver((mutations) => {
            const optionsChanged = mutations.some((mutation) => mutation.type === 'childList');

            if (optionsChanged) {
                buildOptions();
            } else {
                syncAttributes();
            }
        });

        observer.observe(select, {
            attributes: true,
            attributeFilter: ['disabled', 'aria-invalid', 'required'],
            childList: true,
            subtree: true,
        });

        buildOptions();
    });
};

document.addEventListener('DOMContentLoaded', () => {
    syncThemeControls(readTheme());
    initCustomSelects();

    const setupToggle = (buttonSelector, targetId) => {
        const button = document.querySelector(buttonSelector);
        const target = document.getElementById(targetId);

        if (!button || !target) {
            return;
        }

        const closeMenu = () => {
            target.classList.remove('is-open');
            button.setAttribute('aria-expanded', 'false');
        };

        button.addEventListener('click', () => {
            const isOpen = target.classList.toggle('is-open');
            button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && target.classList.contains('is-open')) {
                closeMenu();
                button.focus();
            }
        });
    };

    setupToggle('[data-sidebar-toggle]', 'admin-sidebar');
    setupToggle('[data-public-nav-toggle]', 'public-nav');

    const accountMenu = document.querySelector('[data-account-menu]');

    if (accountMenu) {
        document.addEventListener('click', (event) => {
            if (accountMenu.open && !accountMenu.contains(event.target)) {
                accountMenu.open = false;
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && accountMenu.open) {
                accountMenu.open = false;
                accountMenu.querySelector('summary').focus();
            }
        });
    }

    document.querySelectorAll('[data-theme-options] input[name="theme"]').forEach((input) => {
        input.checked = input.value === readTheme();

        input.addEventListener('change', () => {
            saveTheme(input.value);
        });
    });

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const nextTheme = getEffectiveTheme() === 'dark' ? 'light' : 'dark';
            saveTheme(nextTheme);
        });
    });

    const interactiveSelector = 'a, button, input, select, textarea, label, form, .custom-select';

    document.querySelectorAll('tr[data-href]').forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target.closest(interactiveSelector)) {
                return;
            }

            window.location.assign(row.dataset.href);
        });

        row.addEventListener('keydown', (event) => {
            if ((event.key === 'Enter' || event.key === ' ') && !event.target.closest(interactiveSelector)) {
                event.preventDefault();
                window.location.assign(row.dataset.href);
            }
        });
    });
});
