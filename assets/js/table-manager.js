/**
 * ASTO FABRIKASI - Reusable Client-Side Table Pagination, Search, Filter & Bulk Selection Manager
 */
(function (window) {
    'use strict';

    class AstoTableManager {
        constructor(config) {
            this.tbody = document.querySelector(config.tbody);
            if (!this.tbody) return;

            this.rowsPerPage = config.rowsPerPage || 10;
            this.colspan = config.colspan || 6;
            this.searchInput = config.searchInput ? document.querySelector(config.searchInput) : null;
            this.filterTabs = config.filterTabs ? document.querySelectorAll(config.filterTabs) : [];
            this.paginationList = config.paginationList ? document.querySelector(config.paginationList) : null;
            this.paginationInfo = config.paginationInfo ? document.querySelector(config.paginationInfo) : null;
            this.totalCountEl = config.totalCountEl ? document.querySelector(config.totalCountEl) : null;

            this.selectAllCheckbox = config.selectAllCheckbox ? document.querySelector(config.selectAllCheckbox) : null;
            this.rowCheckboxSelector = config.rowCheckboxSelector || '.row-select-check';
            this.bulkBar = config.bulkBar ? document.querySelector(config.bulkBar) : null;
            this.selectedBadge = config.selectedBadge ? document.querySelector(config.selectedBadge) : null;
            this.bulkCancelBtn = config.bulkCancelBtn ? document.querySelector(config.bulkCancelBtn) : null;

            this.allRows = Array.from(this.tbody.querySelectorAll('tr:not(.no-data-row):not(.no-data):not(.no-match-row)'));
            this.currentFilter = 'all';
            this.currentSearch = '';
            this.currentPage = 1;
            this.selectedIds = new Set();

            this.bindEvents();
            this.render();
        }

        refreshRows() {
            this.allRows = Array.from(this.tbody.querySelectorAll('tr:not(.no-data-row):not(.no-data):not(.no-match-row)'));
            // Drop selected IDs that no longer exist in DOM
            const validIds = new Set();
            this.allRows.forEach((tr) => {
                const cb = tr.querySelector(this.rowCheckboxSelector);
                if (cb && this.selectedIds.has(cb.value)) {
                    cb.checked = true;
                    tr.classList.add('row-selected');
                    validIds.add(cb.value);
                }
            });
            this.selectedIds = validIds;
            this.updateBulkBar();
            this.render();
        }

        bindEvents() {
            if (this.searchInput) {
                this.searchInput.addEventListener('input', () => {
                    this.currentSearch = this.searchInput.value.trim().toLowerCase();
                    this.currentPage = 1;
                    this.render();
                });
            }

            this.filterTabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    this.filterTabs.forEach((t) => t.classList.remove('active'));
                    tab.classList.add('active');
                    this.currentFilter = tab.dataset.filter || 'all';
                    this.currentPage = 1;
                    this.render();
                });
            });

            if (this.selectAllCheckbox) {
                this.selectAllCheckbox.addEventListener('change', () => {
                    const checked = this.selectAllCheckbox.checked;
                    this.getVisiblePageRows().forEach((tr) => {
                        const cb = tr.querySelector(this.rowCheckboxSelector);
                        if (!cb) return;
                        cb.checked = checked;
                        if (checked) {
                            this.selectedIds.add(cb.value);
                            tr.classList.add('row-selected');
                        } else {
                            this.selectedIds.delete(cb.value);
                            tr.classList.remove('row-selected');
                        }
                    });
                    this.updateBulkBar();
                });
            }

            this.tbody.addEventListener('change', (e) => {
                if (e.target.matches(this.rowCheckboxSelector)) {
                    const cb = e.target;
                    const tr = cb.closest('tr');
                    if (cb.checked) {
                        this.selectedIds.add(cb.value);
                        tr?.classList.add('row-selected');
                    } else {
                        this.selectedIds.delete(cb.value);
                        tr?.classList.remove('row-selected');
                    }
                    this.syncSelectAllState();
                    this.updateBulkBar();
                }
            });

            if (this.bulkCancelBtn) {
                this.bulkCancelBtn.addEventListener('click', () => this.clearSelection());
            }
        }

        clearSelection() {
            this.selectedIds.clear();
            this.tbody.querySelectorAll(this.rowCheckboxSelector).forEach((cb) => {
                cb.checked = false;
                cb.closest('tr')?.classList.remove('row-selected');
            });
            if (this.selectAllCheckbox) {
                this.selectAllCheckbox.checked = false;
                this.selectAllCheckbox.indeterminate = false;
            }
            this.updateBulkBar();
        }

        getFilteredRows() {
            return this.allRows.filter((row) => {
                const matchesFilter = this.currentFilter === 'all' || row.dataset.statusCategory === this.currentFilter;
                const haystack = row.dataset.searchText || row.textContent.toLowerCase();
                const matchesSearch = !this.currentSearch || haystack.includes(this.currentSearch);
                return matchesFilter && matchesSearch;
            });
        }

        getVisiblePageRows() {
            return Array.from(this.tbody.querySelectorAll('tr:not(.no-data-row):not(.no-match-row):not(.no-data)'))
                .filter((tr) => tr.style.display !== 'none');
        }

        render() {
            const filtered = this.getFilteredRows();
            const totalRows = filtered.length;
            const totalPages = Math.max(1, Math.ceil(totalRows / this.rowsPerPage));

            if (this.currentPage > totalPages) this.currentPage = totalPages;
            if (this.currentPage < 1) this.currentPage = 1;

            const start = (this.currentPage - 1) * this.rowsPerPage;
            const end = start + this.rowsPerPage;

            this.allRows.forEach((row) => {
                row.style.display = 'none';
            });

            filtered.forEach((row, idx) => {
                if (idx >= start && idx < end) {
                    row.style.display = '';
                    const numEl = row.querySelector('.row-number');
                    if (numEl) numEl.textContent = String(idx + 1);
                }
            });

            const existingEmpty = this.tbody.querySelector('.no-data-row, .no-data');
            let noMatchRow = this.tbody.querySelector('.no-match-row');

            if (this.allRows.length === 0 && existingEmpty) {
                existingEmpty.style.display = '';
                if (noMatchRow) noMatchRow.style.display = 'none';
            } else {
                if (existingEmpty) existingEmpty.style.display = 'none';
                if (totalRows === 0) {
                    if (!noMatchRow) {
                        noMatchRow = document.createElement('tr');
                        noMatchRow.className = 'no-match-row';
                        noMatchRow.innerHTML = `<td colspan="${this.colspan}" class="text-center py-4 text-muted"><i class="fas fa-search me-2"></i> Tidak ditemukan data yang sesuai pencarian/filter.</td>`;
                        this.tbody.appendChild(noMatchRow);
                    }
                    noMatchRow.style.display = '';
                } else if (noMatchRow) {
                    noMatchRow.style.display = 'none';
                }
            }

            if (this.paginationInfo) {
                if (totalRows === 0) {
                    this.paginationInfo.innerHTML = 'Menampilkan <b>0</b> entri';
                } else {
                    this.paginationInfo.innerHTML = `Menampilkan <b>${start + 1} - ${Math.min(end, totalRows)}</b> dari <b>${totalRows}</b> entri`;
                }
            }

            if (this.totalCountEl) {
                this.totalCountEl.textContent = String(totalRows);
            }

            this.renderPaginationButtons(totalPages);
            this.syncSelectAllState();
        }

        renderPaginationButtons(totalPages) {
            if (!this.paginationList) return;
            this.paginationList.innerHTML = '';
            if (totalPages <= 1) return;

            const addBtn = (label, page, disabled = false, active = false) => {
                const li = document.createElement('li');
                li.className = 'custom-pagination-item';
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `custom-pagination-btn ${active ? 'active' : ''}`;
                btn.innerHTML = label;
                btn.disabled = disabled;
                if (!disabled) {
                    btn.addEventListener('click', () => {
                        this.currentPage = page;
                        this.render();
                    });
                }
                li.appendChild(btn);
                this.paginationList.appendChild(li);
            };

            addBtn('<i class="fas fa-chevron-left me-1"></i> Prev', this.currentPage - 1, this.currentPage === 1);

            const maxButtons = 5;
            let startPage = Math.max(1, this.currentPage - 2);
            let endPage = Math.min(totalPages, startPage + maxButtons - 1);
            if (endPage - startPage < maxButtons - 1) {
                startPage = Math.max(1, endPage - maxButtons + 1);
            }

            if (startPage > 1) {
                addBtn('1', 1, false, this.currentPage === 1);
                if (startPage > 2) this.addEllipsis();
            }

            for (let p = startPage; p <= endPage; p++) {
                addBtn(String(p), p, false, p === this.currentPage);
            }

            if (endPage < totalPages) {
                if (endPage < totalPages - 1) this.addEllipsis();
                addBtn(String(totalPages), totalPages, false, this.currentPage === totalPages);
            }

            addBtn('Next <i class="fas fa-chevron-right ms-1"></i>', this.currentPage + 1, this.currentPage === totalPages);
        }

        addEllipsis() {
            const li = document.createElement('li');
            li.className = 'custom-pagination-item';
            li.innerHTML = '<span class="px-2 text-muted">...</span>';
            this.paginationList.appendChild(li);
        }

        syncSelectAllState() {
            if (!this.selectAllCheckbox) return;
            const visibleCheckboxes = this.getVisiblePageRows()
                .map((tr) => tr.querySelector(this.rowCheckboxSelector))
                .filter(Boolean);

            if (visibleCheckboxes.length === 0) {
                this.selectAllCheckbox.checked = false;
                this.selectAllCheckbox.indeterminate = false;
                return;
            }
            const checkedCount = visibleCheckboxes.filter((cb) => cb.checked).length;
            this.selectAllCheckbox.checked = checkedCount === visibleCheckboxes.length;
            this.selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < visibleCheckboxes.length;
        }

        updateBulkBar() {
            if (!this.bulkBar || !this.selectedBadge) return;
            const count = this.selectedIds.size;
            this.selectedBadge.textContent = `${count} Dipilih`;
            this.bulkBar.classList.toggle('show', count > 0);
        }
    }

    window.AstoTableManager = AstoTableManager;
})(window);
