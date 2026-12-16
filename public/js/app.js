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
    navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' }).catch((error) => {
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

        const dialogHost = select.closest('dialog');
        (dialogHost || document.body).appendChild(panel);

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
                event.stopPropagation();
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
                if (dialogHost) {
            dialogHost.addEventListener('close', () => {
                instance.close(false);
            });
        }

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

        if (dialogHost) {
            dialogHost.addEventListener('close', () => {
                instance.close(false);
            });
        }

        buildOptions();
    });
};

const ALLOWED_IMAGE_TYPES = new Set(['image/jpeg', 'image/png', 'image/webp']);
const ALLOWED_IMAGE_EXTENSIONS = /\.(jpe?g|png|webp)$/i;

const formatFileSize = (bytes) => {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(2).replace('.', ',')} MB`;
};

const validateImageFile = (file, { maxSize = 2097152, sizeErrorMessage = 'A imagem deve ter até 2 MB.' } = {}) => {
    if (!file) {
        return 'Selecione um arquivo de imagem.';
    }

    const validType = file.type ? ALLOWED_IMAGE_TYPES.has(file.type) : true;
    const validExt = ALLOWED_IMAGE_EXTENSIONS.test(file.name || '');

    if (!validType || !validExt) {
        return 'Envie uma imagem JPG, PNG ou WebP.';
    }

    if (file.size > maxSize) {
        return sizeErrorMessage;
    }

    return null;
};

const readImageDimensions = (objectUrl) => new Promise((resolve) => {
    const img = new Image();
    img.onload = () => {
        resolve({ ok: true, width: img.naturalWidth, height: img.naturalHeight });
    };
    img.onerror = () => {
        resolve({ ok: false, width: 0, height: 0 });
    };
    img.src = objectUrl;
});

const syncInputFiles = (input, files) => {
    if (typeof DataTransfer === 'undefined') {
        return;
    }

    const transfer = new DataTransfer();
    files.forEach((file) => {
        transfer.items.add(file);
    });
    input.files = transfer.files;
};

const bindDropzone = (element, onFiles) => {
    if (!element) {
        return;
    }

    let dragDepth = 0;

    element.addEventListener('dragenter', (event) => {
        event.preventDefault();
        event.stopPropagation();
        dragDepth += 1;
        element.classList.add('is-dragover');
    });

    element.addEventListener('dragover', (event) => {
        event.preventDefault();
        event.stopPropagation();
        if (event.dataTransfer) {
            event.dataTransfer.dropEffect = 'copy';
        }
    });

    element.addEventListener('dragleave', (event) => {
        event.preventDefault();
        event.stopPropagation();
        dragDepth = Math.max(0, dragDepth - 1);
        if (dragDepth === 0) {
            element.classList.remove('is-dragover');
        }
    });

    element.addEventListener('drop', (event) => {
        event.preventDefault();
        event.stopPropagation();
        dragDepth = 0;
        element.classList.remove('is-dragover');
        onFiles(event.dataTransfer?.files);
    });
};

const initConfirmForms = () => {
    document.querySelectorAll('form[data-confirm-form]').forEach((form) => {
        const trigger = form.querySelector('[data-confirm-trigger]');
        const panel = form.querySelector('[data-confirm-panel]');
        const acceptBtn = form.querySelector('[data-confirm-accept]');
        const cancelBtn = form.querySelector('[data-confirm-cancel]');

        if (!trigger || !panel || !acceptBtn || !cancelBtn) {
            return;
        }

        const closePanel = (returnFocus = false) => {
            panel.hidden = true;
            trigger.hidden = false;
            trigger.setAttribute('aria-expanded', 'false');

            if (returnFocus) {
                trigger.focus();
            }
        };

        const openPanel = () => {
            trigger.hidden = true;
            trigger.setAttribute('aria-expanded', 'true');
            panel.hidden = false;
            cancelBtn.focus();
        };

        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                return;
            }

            event.preventDefault();
            openPanel();
        });

        acceptBtn.addEventListener('click', () => {
            form.dataset.confirmed = 'true';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });

        cancelBtn.addEventListener('click', () => {
            closePanel(true);
        });

        panel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                closePanel(true);
            }
        });

        form.addEventListener('close-confirm', () => {
            if (!panel.hidden) {
                closePanel(false);
            }
        });
    });
};

const initAvatarUploader = () => {
    const root = document.querySelector('[data-avatar-uploader]');

    if (!root) {
        return;
    }

    const dropzone = root.querySelector('[data-avatar-dropzone]');
    const previewEl = root.querySelector('[data-avatar-preview]');
    const previewBadge = root.querySelector('[data-avatar-preview-badge]');
    const fileMeta = root.querySelector('[data-avatar-file-meta]');
    const input = root.querySelector('[data-avatar-input]');
    const triggerBtn = root.querySelector('[data-avatar-trigger]');
    const pendingActions = root.querySelector('[data-avatar-pending-actions]');
    const cancelBtn = root.querySelector('[data-avatar-cancel]');
    const feedbackEl = root.querySelector('[data-avatar-feedback]');
    const errorEl = root.querySelector('[data-avatar-error]');
    const removeForm = root.querySelector('[data-confirm-form]');

    if (!dropzone || !previewEl || !input || !triggerBtn || !pendingActions || !cancelBtn) {
        return;
    }

    const maxSize = Number(root.dataset.maxSize) || 2097152;
    const minDimension = Number(root.dataset.minDimension) || 96;
    const maxDimension = Number(root.dataset.maxDimension) || 4096;
    const initialSrc = root.dataset.initialSrc || '';
    const initialInitials = root.dataset.initialInitials || '?';
    const userName = root.dataset.userName || 'usuário';

    const picker = document.createElement('input');
    picker.type = 'file';
    picker.accept = input.accept;

    let pendingUrl = null;
    let pendingFile = null;
    let isSyncing = false;

    const showError = (message) => {
        if (!errorEl) {
            return;
        }

        errorEl.textContent = message;
        errorEl.hidden = !message;
    };

    const showFeedback = (message) => {
        if (!feedbackEl) {
            return;
        }

        feedbackEl.textContent = message;
        feedbackEl.hidden = !message;
    };

    const renderAvatar = (src) => {
        previewEl.innerHTML = '';

        if (src) {
            const img = document.createElement('img');
            img.className = 'avatar-img';
            img.src = src;
            img.alt = `Foto de perfil de ${userName}`;
            previewEl.classList.add('has-image');
            previewEl.appendChild(img);
        } else {
            const span = document.createElement('span');
            span.className = 'avatar-initials';
            span.setAttribute('aria-hidden', 'true');
            span.textContent = initialInitials;
            previewEl.classList.remove('has-image');
            previewEl.appendChild(span);
        }
    };

    const clearPending = (announce = false, focusTrigger = false) => {
        if (pendingUrl) {
            URL.revokeObjectURL(pendingUrl);
            pendingUrl = null;
        }

        pendingFile = null;
        isSyncing = true;
        syncInputFiles(input, []);
        input.value = '';
        isSyncing = false;

        renderAvatar(initialSrc);

        if (previewBadge) {
            previewBadge.hidden = true;
        }

        if (fileMeta) {
            fileMeta.textContent = '';
            fileMeta.hidden = true;
        }

        pendingActions.hidden = true;
        showError('');
        showFeedback(announce ? 'Seleção de foto cancelada.' : '');

        if (focusTrigger) {
            triggerBtn.focus();
        }
    };

    const handleFile = async (file) => {
        showError('');
        showFeedback('');

        const validationError = validateImageFile(file, {
            maxSize,
            sizeErrorMessage: 'A foto deve ter até 2 MB.',
        });

        if (validationError) {
            showError(validationError);
            isSyncing = true;
            syncInputFiles(input, pendingFile ? [pendingFile] : []);
            isSyncing = false;

            return;
        }

        const blobUrl = URL.createObjectURL(file);
        const dims = await readImageDimensions(blobUrl);

        if (!dims.ok) {
            URL.revokeObjectURL(blobUrl);
            showError('Envie uma imagem JPG, PNG ou WebP.');
            isSyncing = true;
            syncInputFiles(input, pendingFile ? [pendingFile] : []);
            isSyncing = false;

            return;
        }

        if (
            dims.width < minDimension
            || dims.height < minDimension
            || dims.width > maxDimension
            || dims.height > maxDimension
        ) {
            URL.revokeObjectURL(blobUrl);
            showError(`A foto deve ter de ${minDimension} a ${maxDimension} pixels de largura e altura.`);
            isSyncing = true;
            syncInputFiles(input, pendingFile ? [pendingFile] : []);
            isSyncing = false;

            return;
        }

        if (pendingUrl) {
            URL.revokeObjectURL(pendingUrl);
        }

        pendingUrl = blobUrl;
        pendingFile = file;

        isSyncing = true;
        syncInputFiles(input, [file]);
        isSyncing = false;

        if (removeForm) {
            removeForm.dispatchEvent(new CustomEvent('close-confirm'));
        }

        renderAvatar(blobUrl);

        if (previewBadge) {
            previewBadge.hidden = false;
        }

        if (fileMeta) {
            fileMeta.textContent = `${file.name} • ${formatFileSize(file.size)} (${dims.width}×${dims.height} px)`;
            fileMeta.hidden = false;
        }

        pendingActions.hidden = false;
        showFeedback(`Pré-visualização pronta: ${file.name}. Clique em Salvar foto para aplicar.`);
    };

    triggerBtn.addEventListener('click', () => {
        picker.value = '';
        picker.click();
    });

    picker.addEventListener('change', () => {
        if (picker.files && picker.files[0]) {
            handleFile(picker.files[0]);
        }
    });

    input.addEventListener('change', () => {
        if (isSyncing) {
            return;
        }

        if (input.files && input.files[0]) {
            handleFile(input.files[0]);
        }
    });

    cancelBtn.addEventListener('click', () => {
        clearPending(true, true);
    });

    bindDropzone(dropzone, (files) => {
        if (files && files[0]) {
            handleFile(files[0]);
        }
    });

    window.addEventListener('beforeunload', () => {
        if (pendingUrl) {
            URL.revokeObjectURL(pendingUrl);
        }
    });
};

const initCampaignCoverUploader = () => {
    const root = document.querySelector('[data-cover-uploader]');

    if (!root) {
        return;
    }

    const dropzone = root.querySelector('[data-cover-dropzone]');
    const input = root.querySelector('[data-cover-input]');
    const removeInput = root.querySelector('[data-cover-remove-input]');
    const previewWrap = root.querySelector('[data-cover-preview-wrap]');
    const previewImg = root.querySelector('[data-cover-preview]');
    const pill = root.querySelector('[data-cover-pill]');
    const removedOverlay = root.querySelector('[data-cover-removed-overlay]');
    const emptyTrigger = root.querySelector('[data-cover-empty-trigger]');
    const triggerBtn = root.querySelector('[data-cover-trigger]');
    const triggerLabel = root.querySelector('[data-cover-trigger-label]');
    const removeBtn = root.querySelector('[data-cover-remove]');
    const undoBtn = root.querySelector('[data-cover-undo]');
    const discardBtn = root.querySelector('[data-cover-discard]');
    const metaEl = root.querySelector('[data-cover-meta]');
    const feedbackEl = root.querySelector('[data-cover-feedback]');
    const errorEl = root.querySelector('[data-cover-error]');

    if (!dropzone || !input || !removeInput || !previewWrap || !previewImg || !emptyTrigger || !triggerBtn) {
        return;
    }

    const maxSize = Number(root.dataset.maxSize) || 2097152;
    const maxDimension = Number(root.dataset.maxDimension) || 4096;
    const hasExisting = root.dataset.hasExisting === 'true';
    const existingUrl = root.dataset.existingUrl || '';

    const picker = document.createElement('input');
    picker.type = 'file';
    picker.accept = input.accept;

    let pendingUrl = null;
    let pendingFile = null;
    let isMarkedRemoved = removeInput.value === '1';
    let isSyncing = false;

    const showError = (message) => {
        if (!errorEl) {
            return;
        }

        errorEl.textContent = message;
        errorEl.hidden = !message;
    };

    const showFeedback = (message) => {
        if (!feedbackEl) {
            return;
        }

        feedbackEl.textContent = message;
        feedbackEl.hidden = !message;
    };

    const syncView = () => {
        if (pendingUrl) {
            dropzone.classList.add('has-preview');
            dropzone.classList.remove('is-removed');
            previewWrap.hidden = false;
            emptyTrigger.hidden = true;
            if (removedOverlay) {
                removedOverlay.hidden = true;
            }
            previewImg.src = pendingUrl;
            if (pill) {
                pill.textContent = 'Nova capa';
            }
            if (triggerLabel) {
                triggerLabel.textContent = 'Trocar capa';
            }
            if (removeBtn) {
                removeBtn.hidden = true;
            }
            if (undoBtn) {
                undoBtn.hidden = true;
            }
            if (discardBtn) {
                discardBtn.hidden = false;
            }
            removeInput.value = '0';

            return;
        }

        if (metaEl) {
            metaEl.textContent = '';
            metaEl.hidden = true;
        }

        if (hasExisting && isMarkedRemoved) {
            dropzone.classList.remove('has-preview');
            dropzone.classList.add('is-removed');
            previewWrap.hidden = false;
            emptyTrigger.hidden = true;
            if (removedOverlay) {
                removedOverlay.hidden = false;
            }
            previewImg.src = existingUrl;
            if (pill) {
                pill.textContent = 'Será removida ao salvar';
            }
            if (triggerLabel) {
                triggerLabel.textContent = 'Trocar capa';
            }
            if (removeBtn) {
                removeBtn.hidden = true;
            }
            if (undoBtn) {
                undoBtn.hidden = false;
            }
            if (discardBtn) {
                discardBtn.hidden = true;
            }
            removeInput.value = '1';

            return;
        }

        if (hasExisting) {
            dropzone.classList.add('has-preview');
            dropzone.classList.remove('is-removed');
            previewWrap.hidden = false;
            emptyTrigger.hidden = true;
            if (removedOverlay) {
                removedOverlay.hidden = true;
            }
            previewImg.src = existingUrl;
            if (pill) {
                pill.textContent = 'Capa atual';
            }
            if (triggerLabel) {
                triggerLabel.textContent = 'Trocar capa';
            }
            if (removeBtn) {
                removeBtn.hidden = false;
            }
            if (undoBtn) {
                undoBtn.hidden = true;
            }
            if (discardBtn) {
                discardBtn.hidden = true;
            }
            removeInput.value = '0';

            return;
        }

        dropzone.classList.remove('has-preview', 'is-removed');
        previewWrap.hidden = true;
        emptyTrigger.hidden = false;
        if (removedOverlay) {
            removedOverlay.hidden = true;
        }
        if (triggerLabel) {
            triggerLabel.textContent = 'Escolher capa';
        }
        if (removeBtn) {
            removeBtn.hidden = true;
        }
        if (undoBtn) {
            undoBtn.hidden = true;
        }
        if (discardBtn) {
            discardBtn.hidden = true;
        }
        removeInput.value = '0';
    };

    const handleCoverFile = async (file) => {
        showError('');
        showFeedback('');

        const validationError = validateImageFile(file, {
            maxSize,
            sizeErrorMessage: 'A imagem deve ter até 2 MB.',
        });

        if (validationError) {
            showError(validationError);
            isSyncing = true;
            syncInputFiles(input, pendingFile ? [pendingFile] : []);
            isSyncing = false;

            return;
        }

        const blobUrl = URL.createObjectURL(file);
        const dims = await readImageDimensions(blobUrl);

        if (!dims.ok) {
            URL.revokeObjectURL(blobUrl);
            showError('Envie uma imagem JPG, PNG ou WebP.');
            isSyncing = true;
            syncInputFiles(input, pendingFile ? [pendingFile] : []);
            isSyncing = false;

            return;
        }

        if (dims.width > maxDimension || dims.height > maxDimension) {
            URL.revokeObjectURL(blobUrl);
            showError(`Use uma imagem com no máximo ${maxDimension} pixels de largura e altura.`);
            isSyncing = true;
            syncInputFiles(input, pendingFile ? [pendingFile] : []);
            isSyncing = false;

            return;
        }

        if (pendingUrl) {
            URL.revokeObjectURL(pendingUrl);
        }

        pendingUrl = blobUrl;
        pendingFile = file;
        isMarkedRemoved = false;

        isSyncing = true;
        syncInputFiles(input, [file]);
        isSyncing = false;

        if (metaEl) {
            metaEl.textContent = `${file.name} • ${formatFileSize(file.size)}`;
            metaEl.hidden = false;
        }

        syncView();
        showFeedback(`Nova imagem de capa pronta para envio: ${file.name}.`);
    };

    const openPicker = () => {
        picker.value = '';
        picker.click();
    };

    emptyTrigger.addEventListener('click', openPicker);
    triggerBtn.addEventListener('click', openPicker);

    picker.addEventListener('change', () => {
        if (picker.files && picker.files[0]) {
            handleCoverFile(picker.files[0]);
        }
    });

    input.addEventListener('change', () => {
        if (isSyncing) {
            return;
        }

        if (input.files && input.files[0]) {
            handleCoverFile(input.files[0]);
        }
    });

    if (removeBtn) {
        removeBtn.addEventListener('click', () => {
            showError('');
            isMarkedRemoved = true;
            syncView();
            showFeedback('Imagem de capa marcada para remoção ao salvar.');
            if (undoBtn) {
                undoBtn.focus();
            }
        });
    }

    if (undoBtn) {
        undoBtn.addEventListener('click', () => {
            showError('');
            isMarkedRemoved = false;
            syncView();
            showFeedback('Remoção da imagem de capa desfeita.');
            if (removeBtn) {
                removeBtn.focus();
            }
        });
    }

    if (discardBtn) {
        discardBtn.addEventListener('click', () => {
            if (pendingUrl) {
                URL.revokeObjectURL(pendingUrl);
                pendingUrl = null;
            }

            pendingFile = null;
            isMarkedRemoved = false;
            isSyncing = true;
            syncInputFiles(input, []);
            input.value = '';
            isSyncing = false;

            showError('');
            syncView();
            showFeedback('Seleção de nova capa descartada.');
            triggerBtn.focus();
        });
    }

    bindDropzone(dropzone, (files) => {
        if (files && files[0]) {
            handleCoverFile(files[0]);
        }
    });

    window.addEventListener('beforeunload', () => {
        if (pendingUrl) {
            URL.revokeObjectURL(pendingUrl);
        }
    });

    syncView();
};

const initCampaignGalleryManager = () => {
    const root = document.querySelector('[data-gallery-manager]');

    if (!root) {
        return;
    }

    const maxImages = Number(root.dataset.maxImages) || 8;
    const maxSize = Number(root.dataset.maxSize) || 2097152;
    const maxDimension = Number(root.dataset.maxDimension) || 4096;

    const dropzone = root.querySelector('[data-gallery-dropzone]');
    const grid = root.querySelector('[data-gallery-grid]');
    const input = root.querySelector('[data-gallery-input]');
    const addTile = root.querySelector('[data-gallery-add-tile]');
    const addTrigger = root.querySelector('[data-gallery-add-trigger]');
    const addLabel = root.querySelector('[data-gallery-add-label]');
    const addHint = root.querySelector('[data-gallery-add-hint]');
    const counterEl = root.querySelector('[data-gallery-counter]');
    const countEl = root.querySelector('[data-gallery-count]');
    const feedbackEl = root.querySelector('[data-gallery-feedback]');
    const errorEl = root.querySelector('[data-gallery-error]');

    if (!dropzone || !grid || !input || !addTile || !addTrigger || !counterEl || !countEl) {
        return;
    }

    const picker = document.createElement('input');
    picker.type = 'file';
    picker.multiple = true;
    picker.accept = input.accept;

    let pendingItems = [];
    let nextPendingId = 1;
    let isSyncing = false;

    const showError = (message) => {
        if (!errorEl) {
            return;
        }

        errorEl.textContent = message;
        errorEl.hidden = !message;
    };

    const showFeedback = (message) => {
        if (!feedbackEl) {
            return;
        }

        feedbackEl.textContent = message;
        feedbackEl.hidden = !message;
    };

    const getExistingKeptCount = () => {
        let kept = 0;

        grid.querySelectorAll('[data-gallery-existing]').forEach((tile) => {
            const checkbox = tile.querySelector('[data-gallery-remove-checkbox]');

            if (checkbox && !checkbox.checked) {
                kept += 1;
            }
        });

        return kept;
    };

    const getActiveCount = () => getExistingKeptCount() + pendingItems.length;

    const syncGalleryInput = () => {
        isSyncing = true;
        syncInputFiles(input, pendingItems.map((item) => item.file));
        isSyncing = false;
    };

    const updateCounterAndLimits = () => {
        const count = getActiveCount();
        const atLimit = count >= maxImages;

        countEl.textContent = String(count);
        counterEl.classList.toggle('is-limit', atLimit);
        addTrigger.disabled = atLimit;

        if (addLabel) {
            addLabel.textContent = atLimit ? `Limite de ${maxImages} atingido` : 'Adicionar imagens';
        }

        if (addHint) {
            addHint.textContent = atLimit ? 'Remova uma imagem para liberar espaço' : 'Arraste ou clique';
        }
    };

    const createPendingTile = (item) => {
        const tile = document.createElement('div');
        tile.className = 'gallery-tile is-pending';
        tile.dataset.galleryPending = String(item.id);

        const img = document.createElement('img');
        img.className = 'gallery-tile-img';
        img.src = item.url;
        img.alt = `Pré-visualização de ${item.file.name}`;
        img.decoding = 'async';

        const badge = document.createElement('span');
        badge.className = 'gallery-tile-badge';
        badge.textContent = 'Nova';

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'gallery-tile-remove';
        removeBtn.setAttribute('aria-label', `Remover ${item.file.name} da galeria`);
        removeBtn.title = 'Remover imagem';
        removeBtn.appendChild(createSvgIcon('<path d="M18 6 6 18"/><path d="m6 6 12 12"/>', 'icon'));

        removeBtn.addEventListener('click', () => {
            URL.revokeObjectURL(item.url);
            pendingItems = pendingItems.filter((entry) => entry.id !== item.id);
            tile.remove();
            syncGalleryInput();
            updateCounterAndLimits();
            showError('');
            showFeedback(`${item.file.name} removida da fila de envio.`);
            if (!addTrigger.disabled) {
                addTrigger.focus();
            }
        });

        const caption = document.createElement('span');
        caption.className = 'gallery-tile-caption';
        caption.textContent = item.file.name;

        tile.append(img, badge, removeBtn, caption);

        return tile;
    };

    const addGalleryFiles = async (fileList) => {
        const files = Array.from(fileList ?? []);

        if (files.length === 0) {
            return;
        }

        showError('');
        showFeedback('');

        const remaining = maxImages - getActiveCount();

        if (remaining <= 0) {
            showError(`A galeria aceita no máximo ${maxImages} imagens. Remova alguma imagem para adicionar outra.`);
            syncGalleryInput();

            return;
        }

        const accepted = [];
        const errors = [];
        let overflowCount = 0;

        for (const file of files) {
            const validationError = validateImageFile(file, {
                maxSize,
                sizeErrorMessage: 'A imagem deve ter até 2 MB.',
            });

            if (validationError) {
                errors.push(`${file.name}: ${validationError}`);
                continue;
            }

            if (accepted.length >= remaining) {
                overflowCount += 1;
                continue;
            }

            const blobUrl = URL.createObjectURL(file);
            const dims = await readImageDimensions(blobUrl);

            if (!dims.ok) {
                URL.revokeObjectURL(blobUrl);
                errors.push(`${file.name}: Envie uma imagem JPG, PNG ou WebP.`);
                continue;
            }

            if (dims.width > maxDimension || dims.height > maxDimension) {
                URL.revokeObjectURL(blobUrl);
                errors.push(`${file.name}: Use uma imagem de até ${maxDimension}×${maxDimension} px.`);
                continue;
            }

            accepted.push({ id: nextPendingId++, file, url: blobUrl });
        }

        accepted.forEach((item) => {
            const tile = createPendingTile(item);
            item.el = tile;
            pendingItems.push(item);
            grid.insertBefore(tile, addTile);
        });

        syncGalleryInput();
        updateCounterAndLimits();

        if (overflowCount > 0) {
            errors.push(
                `Limite de ${maxImages} imagens atingido. ${overflowCount} ${overflowCount === 1 ? 'arquivo excedente não foi adicionado' : 'arquivos excedentes não foram adicionados'}.`,
            );
        }

        if (errors.length > 0) {
            showError(errors.join(' '));
        }

        if (accepted.length > 0) {
            showFeedback(
                `${accepted.length} ${accepted.length === 1 ? 'imagem adicionada' : 'imagens adicionadas'} à galeria (${getActiveCount()} de ${maxImages}).`,
            );
        }
    };

    grid.querySelectorAll('[data-gallery-existing]').forEach((tile) => {
        const checkbox = tile.querySelector('[data-gallery-remove-checkbox]');
        const removeBtn = tile.querySelector('[data-gallery-mark-remove]');
        const undoBtn = tile.querySelector('[data-gallery-undo-remove]');
        const overlay = tile.querySelector('[data-gallery-removed-overlay]');

        if (!checkbox || !removeBtn || !undoBtn || !overlay) {
            return;
        }

        removeBtn.addEventListener('click', () => {
            checkbox.checked = true;
            tile.classList.add('is-marked-removal');
            removeBtn.hidden = true;
            overlay.hidden = false;
            updateCounterAndLimits();
            showError('');
            showFeedback('Imagem marcada para remoção ao salvar.');
            undoBtn.focus();
        });

        undoBtn.addEventListener('click', () => {
            if (getActiveCount() >= maxImages) {
                showError(`Limite de ${maxImages} imagens atingido. Remova outra imagem antes de desfazer.`);

                return;
            }

            checkbox.checked = false;
            tile.classList.remove('is-marked-removal');
            overlay.hidden = true;
            removeBtn.hidden = false;
            updateCounterAndLimits();
            showError('');
            showFeedback('Remoção da imagem desfeita.');
            removeBtn.focus();
        });
    });

    addTrigger.addEventListener('click', () => {
        if (addTrigger.disabled) {
            return;
        }

        picker.value = '';
        picker.click();
    });

    picker.addEventListener('change', () => {
        if (picker.files && picker.files.length > 0) {
            addGalleryFiles(picker.files);
        }
    });

    input.addEventListener('change', () => {
        if (isSyncing) {
            return;
        }

        if (input.files && input.files.length > 0) {
            addGalleryFiles(input.files);
        }
    });

    bindDropzone(dropzone, (files) => {
        if (files && files.length > 0) {
            addGalleryFiles(files);
        }
    });

    window.addEventListener('beforeunload', () => {
        pendingItems.forEach((item) => {
            URL.revokeObjectURL(item.url);
        });
    });

    updateCounterAndLimits();
};

const initLightboxes = () => {
    const galleries = document.querySelectorAll('[data-lightbox-gallery]');

    if (galleries.length === 0) {
        return;
    }

    const modal = document.createElement('div');
    modal.className = 'lightbox';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-label', 'Galeria de imagens');
    modal.hidden = true;

    const topbar = document.createElement('div');
    topbar.className = 'lightbox-topbar';

    const meta = document.createElement('div');
    meta.className = 'lightbox-meta';

    const counter = document.createElement('span');
    counter.className = 'lightbox-counter';
    counter.setAttribute('aria-live', 'polite');
    counter.setAttribute('aria-atomic', 'true');

    const caption = document.createElement('p');
    caption.className = 'lightbox-caption';

    meta.append(counter, caption);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'lightbox-btn lightbox-close';
    closeBtn.setAttribute('aria-label', 'Fechar galeria');
    closeBtn.appendChild(createSvgIcon('<path d="M18 6 6 18"/><path d="m6 6 12 12"/>', 'icon'));

    topbar.append(meta, closeBtn);

    const stage = document.createElement('div');
    stage.className = 'lightbox-stage';

    const prevBtn = document.createElement('button');
    prevBtn.type = 'button';
    prevBtn.className = 'lightbox-btn lightbox-nav lightbox-prev';
    prevBtn.setAttribute('aria-label', 'Imagem anterior');
    prevBtn.appendChild(createSvgIcon('<path d="m15 18-6-6 6-6"/>', 'icon'));

    const figure = document.createElement('figure');
    figure.className = 'lightbox-figure';

    const imgEl = document.createElement('img');
    imgEl.className = 'lightbox-img';
    imgEl.alt = '';
    imgEl.decoding = 'async';

    figure.appendChild(imgEl);

    const nextBtn = document.createElement('button');
    nextBtn.type = 'button';
    nextBtn.className = 'lightbox-btn lightbox-nav lightbox-next';
    nextBtn.setAttribute('aria-label', 'Próxima imagem');
    nextBtn.appendChild(createSvgIcon('<path d="m9 18 6-6-6-6"/>', 'icon'));

    stage.append(prevBtn, figure, nextBtn);

    const thumbsBar = document.createElement('div');
    thumbsBar.className = 'lightbox-thumbs';
    thumbsBar.setAttribute('role', 'list');

    modal.append(topbar, stage, thumbsBar);
    document.body.appendChild(modal);

    const backgroundShells = Array.from(document.querySelectorAll('.public-shell, .admin-shell'));

    let currentItems = [];
    let currentIndex = 0;
    let lastFocused = null;
    let touchStartX = null;
    let touchStartY = null;

    const getFocusableElements = () => Array.from(
        modal.querySelectorAll('button:not([disabled]), [tabindex]:not([tabindex="-1"])'),
    ).filter((el) => !el.hidden && el.offsetParent !== null);

    const renderSlide = (index) => {
        if (currentItems.length === 0) {
            return;
        }

        const total = currentItems.length;
        currentIndex = ((index % total) + total) % total;
        const item = currentItems[currentIndex];

        imgEl.src = item.src;
        imgEl.alt = item.alt;
        caption.textContent = item.alt;
        counter.textContent = `${currentIndex + 1} / ${total}`;

        const hasMultiple = total > 1;
        prevBtn.hidden = !hasMultiple;
        nextBtn.hidden = !hasMultiple;
        thumbsBar.hidden = !hasMultiple;

        thumbsBar.querySelectorAll('.lightbox-thumb').forEach((thumb, idx) => {
            const active = idx === currentIndex;
            thumb.classList.toggle('is-active', active);
            thumb.setAttribute('aria-current', active ? 'true' : 'false');

            if (active) {
                thumb.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
            }
        });
    };

    const buildThumbs = () => {
        thumbsBar.innerHTML = '';

        currentItems.forEach((item, idx) => {
            const wrapper = document.createElement('div');
            wrapper.setAttribute('role', 'listitem');

            const thumbBtn = document.createElement('button');
            thumbBtn.type = 'button';
            thumbBtn.className = 'lightbox-thumb';
            thumbBtn.setAttribute('aria-label', `Ver imagem ${idx + 1} de ${currentItems.length}`);

            const thumbImg = document.createElement('img');
            thumbImg.src = item.src;
            thumbImg.alt = '';
            thumbImg.loading = 'lazy';
            thumbImg.decoding = 'async';

            thumbBtn.appendChild(thumbImg);
            thumbBtn.addEventListener('click', () => {
                renderSlide(idx);
            });

            wrapper.appendChild(thumbBtn);
            thumbsBar.appendChild(wrapper);
        });
    };

    const closeModal = () => {
        if (modal.hidden) {
            return;
        }

        modal.hidden = true;
        document.body.classList.remove('is-lightbox-open');
        backgroundShells.forEach((shell) => {
            shell.removeAttribute('aria-hidden');
            if ('inert' in shell) {
                shell.inert = false;
            }
        });

        if (lastFocused && typeof lastFocused.focus === 'function') {
            lastFocused.focus();
        }

        lastFocused = null;
    };

    const openModal = (galleryEl, startIndex, triggerEl) => {
        const items = Array.from(galleryEl.querySelectorAll('[data-lightbox-item]')).map((el, idx) => ({
            src: el.dataset.lightboxSrc || el.querySelector('img')?.src || '',
            alt: el.dataset.lightboxAlt || el.querySelector('img')?.alt || `Imagem ${idx + 1}`,
        })).filter((item) => item.src !== '');

        if (items.length === 0) {
            return;
        }

        currentItems = items;
        lastFocused = triggerEl || document.activeElement;
        modal.setAttribute('aria-label', galleryEl.dataset.lightboxTitle || 'Galeria de imagens');

        buildThumbs();
        renderSlide(startIndex);

        modal.hidden = false;
        document.body.classList.add('is-lightbox-open');
        backgroundShells.forEach((shell) => {
            shell.setAttribute('aria-hidden', 'true');
            if ('inert' in shell) {
                shell.inert = true;
            }
        });

        closeBtn.focus();
    };

    closeBtn.addEventListener('click', closeModal);
    prevBtn.addEventListener('click', () => renderSlide(currentIndex - 1));
    nextBtn.addEventListener('click', () => renderSlide(currentIndex + 1));

    modal.addEventListener('click', (event) => {
        if (event.target === modal || event.target === stage || event.target === figure) {
            closeModal();
        }
    });

    stage.addEventListener('touchstart', (event) => {
        if (event.touches.length !== 1) {
            return;
        }

        touchStartX = event.touches[0].clientX;
        touchStartY = event.touches[0].clientY;
    }, { passive: true });

    stage.addEventListener('touchend', (event) => {
        if (touchStartX === null || touchStartY === null || event.changedTouches.length !== 1) {
            return;
        }

        const dx = event.changedTouches[0].clientX - touchStartX;
        const dy = event.changedTouches[0].clientY - touchStartY;
        touchStartX = null;
        touchStartY = null;

        if (currentItems.length > 1 && Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.2) {
            renderSlide(dx < 0 ? currentIndex + 1 : currentIndex - 1);
        }
    }, { passive: true });

    document.addEventListener('keydown', (event) => {
        if (modal.hidden) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            closeModal();

            return;
        }

        if (event.key === 'ArrowRight' && currentItems.length > 1) {
            event.preventDefault();
            renderSlide(currentIndex + 1);

            return;
        }

        if (event.key === 'ArrowLeft' && currentItems.length > 1) {
            event.preventDefault();
            renderSlide(currentIndex - 1);

            return;
        }

        if (event.key === 'Home' && currentItems.length > 1) {
            event.preventDefault();
            renderSlide(0);

            return;
        }

        if (event.key === 'End' && currentItems.length > 1) {
            event.preventDefault();
            renderSlide(currentItems.length - 1);

            return;
        }

        if (event.key === 'Tab') {
            const focusables = getFocusableElements();

            if (focusables.length === 0) {
                event.preventDefault();

                return;
            }

            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (event.shiftKey && (document.activeElement === first || !modal.contains(document.activeElement))) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && (document.activeElement === last || !modal.contains(document.activeElement))) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    galleries.forEach((galleryEl) => {
        const triggers = Array.from(galleryEl.querySelectorAll('[data-lightbox-item]'));

        triggers.forEach((trigger, idx) => {
            trigger.addEventListener('click', () => {
                openModal(galleryEl, idx, trigger);
            });
        });
    });
};

const initUserEditModal = () => {
    const dialog = document.querySelector('[data-user-edit-modal]');

    if (!dialog) {
        return;
    }

    const form = dialog.querySelector('[data-user-edit-form]');
    const avatarEl = dialog.querySelector('[data-modal-avatar]');
    const nameEl = dialog.querySelector('[data-modal-name]');
    const emailEl = dialog.querySelector('[data-modal-email]');
    const userIdInput = dialog.querySelector('[data-modal-user-id]');
    const selfNotice = dialog.querySelector('[data-modal-self-notice]');
    const roleSelect = dialog.querySelector('[data-modal-role]');
    const institutionsGroup = dialog.querySelector('[data-modal-institutions-group]');
    const institutionSearch = dialog.querySelector('[data-modal-institution-search]');
    const institutionItems = Array.from(dialog.querySelectorAll('[data-institution-item]'));
    const institutionCheckboxes = Array.from(dialog.querySelectorAll('[data-modal-institution-checkbox]'));
    const activeHidden = dialog.querySelector('[data-modal-active-hidden]');
    const activeCheckbox = dialog.querySelector('[data-modal-active]');
    const activeStateEl = dialog.querySelector('[data-modal-active-state]');
    const activeHelpEl = dialog.querySelector('[data-modal-active-help]');
    const submitBtn = dialog.querySelector('[data-modal-submit]');
    const closeBtns = Array.from(dialog.querySelectorAll('[data-modal-close]'));
    const serverErrors = Array.from(dialog.querySelectorAll('[data-modal-server-error]'));
    const triggerRows = Array.from(document.querySelectorAll('[data-user-edit-trigger]'));

    if (!form || !roleSelect || !activeCheckbox || !activeHidden || !submitBtn) {
        return;
    }

    let lastTrigger = null;
    let pointerStartedOnBackdrop = false;

    const renderAvatar = (url, initials, name) => {
        if (!avatarEl) {
            return;
        }

        avatarEl.innerHTML = '';

        if (url) {
            const img = document.createElement('img');
            img.className = 'avatar-img';
            img.src = url;
            img.alt = `Foto de perfil de ${name}`;
            avatarEl.classList.add('has-image');
            avatarEl.appendChild(img);
        } else {
            const span = document.createElement('span');
            span.className = 'avatar-initials';
            span.setAttribute('aria-hidden', 'true');
            span.textContent = initials || '?';
            avatarEl.classList.remove('has-image');
            avatarEl.appendChild(span);
        }
    };

    const syncInstitutionsVisibility = () => {
        if (!institutionsGroup) {
            return;
        }

        institutionsGroup.hidden = roleSelect.value !== 'institution';
    };

    const syncActiveLabel = () => {
        const isActive = activeCheckbox.checked;

        if (activeStateEl) {
            activeStateEl.textContent = isActive ? 'Ativo' : 'Inativo';
        }

        if (activeHelpEl) {
            activeHelpEl.textContent = isActive
                ? 'Usuários ativos podem acessar a plataforma normalmente.'
                : 'Usuários inativos não conseguem entrar na plataforma.';
        }
    };

    const filterInstitutions = (query) => {
        const term = normalizeSearchText(query);

        institutionItems.forEach((item) => {
            const haystack = normalizeSearchText(item.dataset.searchText || item.textContent);
            item.hidden = term !== '' && !haystack.includes(term);
        });
    };

    const focusInitialElement = (isSelf) => {
        if (!isSelf) {
            const customTrigger = roleSelect.closest('.custom-select')?.querySelector('.custom-select-trigger');

            if (customTrigger && !customTrigger.disabled) {
                customTrigger.focus();

                return;
            }

            if (!roleSelect.disabled) {
                roleSelect.focus();

                return;
            }
        }

        const cancelBtn = dialog.querySelector('.modal-footer [data-modal-close]') || closeBtns[0];

        if (cancelBtn) {
            cancelBtn.focus();
        }
    };

    const openForRow = (row, { useOldValues = false, preserveErrors = false } = {}) => {
        const userId = row.dataset.userId || '';
        const name = row.dataset.userName || 'Usuário';
        const email = row.dataset.userEmail || '';
        const avatarUrl = row.dataset.userAvatarUrl || '';
        const initials = row.dataset.userInitials || '?';
        const isSelf = row.dataset.userIsSelf === 'true';

        lastTrigger = row;
        form.action = row.dataset.userUpdateUrl || '';

        if (userIdInput) {
            userIdInput.value = userId;
        }

        if (nameEl) {
            nameEl.textContent = name;
        }

        if (emailEl) {
            emailEl.textContent = email;
        }

        renderAvatar(avatarUrl, initials, name);

        serverErrors.forEach((errorEl) => {
            errorEl.hidden = !preserveErrors;
        });

        if (!preserveErrors) {
            roleSelect.removeAttribute('aria-invalid');
        }

        let targetRole = row.dataset.userRole || 'donor';

        if (useOldValues && dialog.dataset.oldRole) {
            const validRoles = Array.from(roleSelect.options).map((opt) => opt.value);

            if (validRoles.includes(dialog.dataset.oldRole)) {
                targetRole = dialog.dataset.oldRole;
            }
        }

        const targetActive = useOldValues && dialog.dataset.oldActive !== ''
            ? dialog.dataset.oldActive === '1'
            : row.dataset.userActive === '1';

        const rawInstitutions = useOldValues
            ? (dialog.dataset.oldInstitutions || '')
            : (row.dataset.userInstitutions || '');
        const selectedInstitutions = new Set(
            rawInstitutions
                .split(',')
                .map((id) => id.trim())
                .filter(Boolean),
        );

        roleSelect.value = targetRole;
        activeCheckbox.checked = targetActive;

        institutionCheckboxes.forEach((checkbox) => {
            checkbox.checked = selectedInstitutions.has(checkbox.value);
        });

        if (institutionSearch) {
            institutionSearch.value = '';
            filterInstitutions('');
        }

        syncInstitutionsVisibility();
        syncActiveLabel();

        if (selfNotice) {
            selfNotice.hidden = !isSelf;
        }

        roleSelect.disabled = isSelf;
        institutionCheckboxes.forEach((checkbox) => {
            checkbox.disabled = isSelf;
        });

        if (institutionSearch) {
            institutionSearch.disabled = isSelf;
        }

        activeCheckbox.disabled = isSelf;
        activeHidden.disabled = isSelf;
        submitBtn.disabled = isSelf;

        const impersonateForm = dialog.querySelector('[data-user-impersonate-form]');
        const impersonateBtn = dialog.querySelector('[data-modal-impersonate]');
        const impersonateUrl = row.dataset.userImpersonateUrl || '';

        if (impersonateForm && impersonateBtn) {
            impersonateForm.action = impersonateUrl;
            impersonateBtn.hidden = impersonateUrl === '';
        }

        if (!dialog.open) {
            dialog.showModal();
        }

        requestAnimationFrame(() => {
            focusInitialElement(isSelf);
        });
    };

    roleSelect.addEventListener('change', syncInstitutionsVisibility);
    activeCheckbox.addEventListener('change', syncActiveLabel);

    if (institutionSearch) {
        institutionSearch.addEventListener('input', () => {
            filterInstitutions(institutionSearch.value);
        });
    }

    closeBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            dialog.close();
        });
    });

    dialog.addEventListener('pointerdown', (event) => {
        pointerStartedOnBackdrop = event.target === dialog;
    });

    dialog.addEventListener('click', (event) => {
        if (pointerStartedOnBackdrop && event.target === dialog) {
            dialog.close();
        }

        pointerStartedOnBackdrop = false;
    });

    dialog.addEventListener('close', () => {
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
    });

    triggerRows.forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target.closest('a, button, input, select, textarea, label')) {
                return;
            }

            openForRow(row);
        });

        row.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openForRow(row);
            }
        });
    });

    const reopenUserId = dialog.dataset.reopenUserId;

    if (reopenUserId) {
        const targetRow = triggerRows.find((row) => row.dataset.userId === reopenUserId);

        if (targetRow) {
            delete dialog.dataset.reopenUserId;
            openForRow(targetRow, { useOldValues: true, preserveErrors: true });
        }
    }
};

document.addEventListener('DOMContentLoaded', () => {
    syncThemeControls(readTheme());
    initCustomSelects();
    initConfirmForms();
    initAvatarUploader();
    initCampaignCoverUploader();
    initCampaignGalleryManager();
    initLightboxes();
    initUserEditModal();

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

/* PWA: opção de instalação e página offline */
const installState = { prompt: null };

const isStandaloneDisplay = () => ['standalone', 'fullscreen', 'minimal-ui']
    .some((mode) => window.matchMedia(`(display-mode: ${mode})`).matches)
    || window.navigator.standalone === true;

const isAppleMobile = () => /iphone|ipad|ipod/i.test(navigator.userAgent)
    || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

const syncInstallControls = () => {
    // Chromium/Android: só com o evento de elegibilidade. iOS/Safari: instruções manuais (exige HTTPS).
    const canInstall = !isStandaloneDisplay()
        && (installState.prompt !== null || (isAppleMobile() && window.isSecureContext));

    document.querySelectorAll('[data-install-app]').forEach((element) => {
        element.hidden = !canInstall;
    });
};

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installState.prompt = event;
    syncInstallControls();
});

window.addEventListener('appinstalled', () => {
    installState.prompt = null;
    syncInstallControls();
});

document.addEventListener('DOMContentLoaded', () => {
    syncInstallControls();

    window.matchMedia('(display-mode: standalone)').addEventListener?.('change', syncInstallControls);

    document.querySelectorAll('[data-install-app]').forEach((root) => {
        const dialog = root.querySelector('[data-install-dialog]');

        root.querySelector('[data-install-trigger]')?.addEventListener('click', async () => {
            if (installState.prompt) {
                const promptEvent = installState.prompt;

                installState.prompt = null;
                promptEvent.prompt();
                await promptEvent.userChoice.catch(() => null);
                syncInstallControls();

                return;
            }

            if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
                dialog.showModal();
            }
        });

        dialog?.querySelectorAll('[data-install-close]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });

        dialog?.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    if (document.body.hasAttribute('data-offline-page')) {
        const status = document.querySelector('[data-offline-status]');

        document.querySelector('[data-offline-retry]')?.addEventListener('click', () => {
            if (navigator.onLine) {
                window.location.reload();
            } else if (status) {
                status.textContent = 'Ainda sem conexão. Verifique a rede e tente novamente.';
            }
        });

        window.addEventListener('online', () => window.location.reload());
    }
});
