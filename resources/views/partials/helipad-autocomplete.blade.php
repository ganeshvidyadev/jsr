<style>
    .helipad-autocomplete-wrap {
        position: relative;
    }
    .helipad-dropdown {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 6px);
        z-index: 60;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        box-shadow: 0 14px 32px -6px rgba(15, 23, 42, 0.16);
        max-height: 290px;
        overflow-y: auto;
        padding: 6px;
        text-align: left;
    }
    .helipad-dropdown[hidden] {
        display: none;
    }
    .helipad-option {
        width: 100%;
        border: 0;
        background: transparent;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 11px;
        border-radius: 8px;
        cursor: pointer;
        text-align: left;
        color: #0f172a;
    }
    .helipad-option:hover,
    .helipad-option.is-active {
        background: #f0f7ff;
    }
    .helipad-option-title {
        font-size: 13.5px;
        font-weight: 600;
        color: #0b2e4f;
        line-height: 1.3;
    }
    .helipad-option-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 2px;
    }
    .helipad-badge {
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 9999px;
        white-space: nowrap;
        flex-shrink: 0;
        background: #eff6ff;
        color: #1e40af;
        border: 1px solid #bfdbfe;
    }
    .helipad-badge-airport {
        background: #f1f5f9;
        color: #334155;
        border-color: #cbd5e1;
    }
    .helipad-badge-private {
        background: #fffbeb;
        color: #92400e;
        border-color: #fde68a;
    }
    .helipad-badge-city {
        background: #f8fafc;
        color: #475569;
        border-color: #e2e8f0;
    }
    .helipad-empty {
        padding: 10px 12px;
        font-size: 12px;
        color: #64748b;
    }
</style>

<script>
(() => {
    const searchUrl = @json(route('locations.search'));
    const cache = new Map();

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[char]);

    const badgeClass = (item) => {
        if (item.kind === 'city') return 'helipad-badge helipad-badge-city';
        if (item.badge === 'Airport') return 'helipad-badge helipad-badge-airport';
        if (item.badge === 'Private Helipad') return 'helipad-badge helipad-badge-private';
        return 'helipad-badge';
    };

    const fetchSuggestions = async (query) => {
        const key = query.trim().toLowerCase();
        if (cache.has(key)) {
            return cache.get(key);
        }
        const url = new URL(searchUrl, window.location.origin);
        if (key !== '') {
            url.searchParams.set('q', query.trim());
        }
        const response = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            return [];
        }
        const data = await response.json();
        cache.set(key, data);
        return data;
    };

    document.querySelectorAll('input[data-helipad-search]').forEach((input) => {
        const container = input.closest('.helipad-autocomplete-wrap') || input.parentElement;
        if (!container) return;
        container.classList.add('helipad-autocomplete-wrap');

        const targetId = input.dataset.targetId ? document.getElementById(input.dataset.targetId) : null;
        const locationsOnly = input.dataset.locationsOnly === 'true';
        const strict = input.dataset.strict === 'true';

        const dropdown = document.createElement('div');
        dropdown.className = 'helipad-dropdown';
        dropdown.hidden = true;
        dropdown.setAttribute('role', 'listbox');
        container.appendChild(dropdown);

        let items = [];
        let activeIndex = -1;
        let debounceTimer = null;
        let requestToken = 0;

        const close = () => {
            dropdown.hidden = true;
            activeIndex = -1;
        };

        const selectItem = (item) => {
            input.value = strict ? item.name : item.value;
            if (targetId) {
                targetId.value = item.id ?? '';
            }
            if (strict) {
                input.setCustomValidity(item.id ? '' : 'Please choose a listed helipad or airport.');
            }
            close();
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };

        const highlightOption = (index) => {
            const options = dropdown.querySelectorAll('.helipad-option');
            options.forEach((opt, i) => opt.classList.toggle('is-active', i === index));
            activeIndex = index;
        };

        const render = (list) => {
            items = locationsOnly ? list.filter((item) => item.kind === 'location') : list;
            activeIndex = -1;

            if (items.length === 0) {
                dropdown.innerHTML = `<div class="helipad-empty">${strict ? 'No matching helipad or airport found.' : 'No listed helipads matched — you can continue with custom location text.'}</div>`;
                dropdown.hidden = false;
                return;
            }

            dropdown.innerHTML = items.map((item, idx) => {
                const codeText = item.code ? ` · ${escapeHtml(item.code)}` : '';
                return `
                    <button type="button" class="helipad-option" data-index="${idx}" role="option">
                        <div>
                            <div class="helipad-option-title">${escapeHtml(item.name)}</div>
                            <div class="helipad-option-sub">${escapeHtml(item.subtitle)}${codeText}</div>
                        </div>
                        <span class="${badgeClass(item)}">${escapeHtml(item.badge)}</span>
                    </button>
                `;
            }).join('');

            dropdown.hidden = false;
        };

        const triggerSearch = async (query) => {
            const currentToken = ++requestToken;
            try {
                const list = await fetchSuggestions(query);
                if (currentToken !== requestToken) return;
                render(list);
            } catch {
                close();
            }
        };

        dropdown.addEventListener('mousedown', (event) => {
            const button = event.target.closest('.helipad-option');
            if (!button) return;
            event.preventDefault();
            const item = items[Number(button.dataset.index)];
            if (item) selectItem(item);
        });

        input.addEventListener('focus', () => {
            triggerSearch(input.value);
        });

        input.addEventListener('input', () => {
            if (targetId) {
                targetId.value = '';
            }
            if (strict) {
                input.setCustomValidity(input.value.trim() ? 'Please choose a listed helipad or airport.' : '');
            }
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => triggerSearch(input.value), 140);
        });

        input.addEventListener('keydown', (event) => {
            if (dropdown.hidden) return;
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                highlightOption(Math.min(activeIndex + 1, items.length - 1));
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                highlightOption(Math.max(activeIndex - 1, 0));
            } else if (event.key === 'Enter' && activeIndex >= 0 && items[activeIndex]) {
                event.preventDefault();
                selectItem(items[activeIndex]);
            } else if (event.key === 'Escape') {
                close();
            }
        });

        input.addEventListener('blur', () => {
            setTimeout(close, 120);
        });
    });
})();
</script>
