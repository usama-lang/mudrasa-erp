@pushOnce('scripts')
<script>
class SchoolDatatable {
    constructor({ url, tableId, bodyId, paginationId, columns, renderRow, perPage = 15 }) {
        this.url = url;
        this.tableId = tableId;
        this.bodyId = bodyId || tableId + '-body';
        this.paginationId = paginationId || tableId + '-pagination';
        this.columns = columns;
        this.renderRow = renderRow;
        this.perPage = perPage;
        this.currentPage = 1;
        this.sort = 'id';
        this.direction = 'asc';
        this.search = '';
        this.filters = {};
        this._searchTimer = null;
    }

    get table() { return document.getElementById(this.tableId); }
    get tbody() { return document.getElementById(this.bodyId); }
    get paginationEl() { return document.getElementById(this.paginationId); }

    init() {
        // Table markup lives inside an Alpine `x-if` template (the card component) and
        // isn't in the DOM yet when this inline script runs, so wait for it.
        this._whenBodyReady(() => {
            this._bindSortHeaders();
            this.load();
        });
    }

    _whenBodyReady(callback) {
        if (this.tbody) {
            callback();
            return;
        }
        const observer = new MutationObserver(() => {
            if (this.tbody) {
                observer.disconnect();
                callback();
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    async load() {
        this._showLoading();
        const params = new URLSearchParams({
            page: this.currentPage,
            per_page: this.perPage,
            sort: this.sort,
            direction: this.direction,
            search: this.search,
            ...this.filters,
        });

        try {
            const resp = await fetch(this.url + '?' + params.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                }
            });

            if (!resp.ok) {
                this.tbody.innerHTML = '<tr><td colspan="100" class="text-center py-8 text-red-500">{{ bi('Error loading data.') }}</td></tr>';
                this._renderPagination(null);
                return;
            }

            const json = await resp.json();
            this._renderRows(json.data);
            this._renderPagination(json.meta);
            this._updateSortIndicators();
        } catch (e) {
            this.tbody.innerHTML = '<tr><td colspan="100" class="text-center py-8 text-gray-500">{{ bi('Failed to fetch data.') }}</td></tr>';
            this._renderPagination(null);
        }
    }

    // Change one loaded row in place, without asking the server for the list again.
    updateRow(id, changes) {
        const item = (this.items || []).find(i => i.id === id);
        const row = this.tbody?.querySelector(`tr[data-id="${id}"]`);
        if (!item || !row) return;
        Object.assign(item, changes);
        row.outerHTML = this.renderRow(item).replace('<tr', `<tr data-id="${id}"`);
    }

    _renderRows(data) {
        this.items = data || [];
        if (!data || data.length === 0) {
            this.tbody.innerHTML = '<tr><td colspan="100" class="text-center py-8 text-gray-500">{{ bi('No records found.') }}</td></tr>';
            return;
        }
        this.tbody.innerHTML = data.map(item => this.renderRow(item).replace('<tr', `<tr data-id="${item.id}"`)).join('');
    }

    _showLoading() {
        const cols = this.columns.length + 1;
        this.tbody.innerHTML = `<tr><td colspan="${cols}" class="text-center py-8"><div class="flex items-center justify-center gap-2 text-gray-400"><svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>{{ bi('Loading...') }}</div></td></tr>`;
    }

    _renderPagination(meta) {
        if (!meta || meta.last_page <= 1) {
            this.paginationEl.innerHTML = '';
            return;
        }

        const { current_page, last_page, total, per_page } = meta;
        const from = (current_page - 1) * per_page + 1;
        const to = Math.min(current_page * per_page, total);

        let pages = '';
        const start = Math.max(1, current_page - 2);
        const end = Math.min(last_page, current_page + 2);

        for (let i = start; i <= end; i++) {
            const active = i === current_page
                ? 'bg-primary text-white border-primary'
                : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700';
            pages += `<button class="px-3 py-1 text-sm border rounded ${active}" onclick="window.__currentDt.goToPage(${i})">${i}</button>`;
        }

        this.paginationEl.innerHTML = `
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ bi('Showing') }} ${from}&ndash;${to} {{ bi('of') }} ${total}</p>
                <div class="flex items-center gap-1">
                    <button class="px-3 py-1 text-sm border rounded bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed" onclick="window.__currentDt.goToPage(${current_page - 1})" ${current_page === 1 ? 'disabled' : ''}>{{ bi('Previous') }}</button>
                    ${pages}
                    <button class="px-3 py-1 text-sm border rounded bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed" onclick="window.__currentDt.goToPage(${current_page + 1})" ${current_page === last_page ? 'disabled' : ''}>{{ bi('Next') }}</button>
                </div>
            </div>`;
    }

    goToPage(page) {
        if (page < 1) return;
        this.currentPage = page;
        this.load();
    }

    // Search/filter controls live inside the card's Alpine `x-if` template, so they are
    // not in the DOM when this script runs. Delegate from `document` instead of binding
    // directly to the element.
    _delegate(eventName, elementId, handler) {
        document.addEventListener(eventName, (e) => {
            if (e.target && e.target.id === elementId) {
                handler(e);
            }
        });
    }

    bindSearch(inputId) {
        const apply = (value, immediate = false) => {
            clearTimeout(this._searchTimer);
            const run = () => {
                const term = value.trim();
                if (term === this.search) return;
                this.search = term;
                this.currentPage = 1;
                this.load();
            };
            immediate ? run() : (this._searchTimer = setTimeout(run, 350));
        };
        this._delegate('input', inputId, (e) => apply(e.target.value));
        // Native "search" event fires on Enter and when the clear (x) button is clicked.
        this._delegate('search', inputId, (e) => apply(e.target.value, true));
    }

    bindFilter(selectId, paramName) {
        this._delegate('change', selectId, (e) => {
            this.filters[paramName] = e.target.value;
            this.currentPage = 1;
            this.load();
        });
    }

    _bindSortHeaders() {
        if (!this.table) return;
        this.table.querySelectorAll('th[data-sort]').forEach(th => {
            th.style.cursor = 'pointer';
            th.addEventListener('click', () => {
                const col = th.dataset.sort;
                if (this.sort === col) {
                    this.direction = this.direction === 'asc' ? 'desc' : 'asc';
                } else {
                    this.sort = col;
                    this.direction = 'asc';
                }
                this.currentPage = 1;
                this.load();
            });
        });
    }

    _updateSortIndicators() {
        if (!this.table) return;
        this.table.querySelectorAll('th[data-sort]').forEach(th => {
            th.querySelector('.sort-icon')?.remove();
            if (th.dataset.sort === this.sort) {
                const icon = document.createElement('span');
                icon.className = 'sort-icon ms-1';
                icon.textContent = this.direction === 'asc' ? '↑' : '↓';
                th.appendChild(icon);
            }
        });
    }

    // Escape a value before putting it into row HTML.
    static e(value) {
        return String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    static badge(active, label, activeClass = 'badge-success', inactiveClass = 'badge-default') {
        const cls = active ? activeClass : inactiveClass;
        return `<span class="badge ${cls}">${label}</span>`;
    }

    static actions({ viewUrl, editUrl, deleteUrl, canEdit, canDelete, deleteConfirm }) {
        let html = '<div class="flex items-center gap-1">';
        if (viewUrl) {
            html += `<a href="${viewUrl}" class="btn btn-default btn-xs" title="{{ bi('View') }}"><iconify-icon icon="lucide:eye" width="14"></iconify-icon></a>`;
        }
        if (canEdit && editUrl) {
            html += `<a href="${editUrl}" class="btn btn-default btn-xs" title="{{ bi('Edit') }}"><iconify-icon icon="lucide:pencil" width="14"></iconify-icon></a>`;
        }
        if (canDelete && deleteUrl) {
            const confirmMessage = (deleteConfirm || '{{ bi('Delete this record?') }}').replace(/'/g, "\\'");
            html += `<button type="button" class="btn btn-danger btn-xs" title="{{ bi('Delete') }}" onclick="SchoolDatatable.deleteRecord('${deleteUrl}', '${confirmMessage}')"><iconify-icon icon="lucide:trash-2" width="14"></iconify-icon></button>`;
        }
        html += '</div>';
        return html;
    }

    static async deleteRecord(url, confirmMessage) {
        if (!confirm(confirmMessage)) return;

        try {
            const response = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
            });

            if (!response.ok) {
                alert('{{ bi('Failed to delete the record.') }}');
                return;
            }

            window.__currentDt?.load();
        } catch (e) {
            alert('{{ bi('Failed to delete the record.') }}');
        }
    }
}
</script>
@endPushOnce

