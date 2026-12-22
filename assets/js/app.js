/**
 * ASTO FABRIKASI - Shared UI, Security, Lightbox, Toast & Validation Utilities
 */
(function (window, document) {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    // Inject CSRF token, same-origin credentials, and HTTPS upgrade automatically on all fetch requests
    if (window.fetch) {
        const nativeFetch = window.fetch.bind(window);
        window.fetch = function (input, init = {}) {
            if (typeof input === 'string' && window.location.protocol === 'https:' && input.startsWith('http://')) {
                try {
                    const parsed = new URL(input);
                    if (parsed.host === window.location.host) {
                        parsed.protocol = 'https:';
                        input = parsed.toString();
                    }
                } catch (_) {}
            }
            const method = String(init.method || 'GET').toUpperCase();
            const headers = new Headers(init.headers || {});
            if (csrfToken && method !== 'GET' && !headers.has('X-CSRF-TOKEN')) {
                headers.set('X-CSRF-TOKEN', csrfToken);
            }
            if (csrfToken && init.body instanceof FormData && !init.body.has('csrf_token')) {
                init.body.append('csrf_token', csrfToken);
            }
            init.headers = headers;
            if (!init.credentials) {
                init.credentials = 'same-origin';
            }
            if (method !== 'GET' && !init.cache) {
                init.cache = 'no-store';
            }
            return nativeFetch(input, init);
        };
    }

    // Configure Toastr defaults if available
    if (window.toastr) {
        window.toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 3500,
            extendedTimeOut: 1500,
            preventDuplicates: true,
        };
    }

    const AstoUI = {
        csrfToken: csrfToken,

        escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        },

        toast(type, message, title) {
            const normalized = type === 'danger' ? 'error' : (type || 'info');
            if (window.toastr && typeof window.toastr[normalized] === 'function') {
                window.toastr[normalized](message, title || 'Notifikasi');
                return;
            }
            if (window.Swal) {
                window.Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: normalized === 'error' ? 'error' : (normalized === 'warning' ? 'warning' : (normalized === 'success' ? 'success' : 'info')),
                    title: message,
                    showConfirmButton: false,
                    timer: 3500,
                    timerProgressBar: true,
                });
            }
        },

        async confirm(options = {}) {
            if (!window.Swal) {
                return window.confirm(options.text || 'Apakah Anda yakin melanjutkan tindakan ini?');
            }
            const res = await window.Swal.fire({
                title: options.title || 'Konfirmasi Tindakan',
                text: options.html ? undefined : (options.text || 'Apakah Anda yakin ingin melanjutkan?'),
                html: options.html || undefined,
                icon: options.icon || (options.isDanger ? 'warning' : 'question'),
                showCancelButton: true,
                confirmButtonColor: options.isDanger ? '#ef4444' : '#059669',
                cancelButtonColor: '#64748b',
                confirmButtonText: options.confirmText || 'Ya, Lanjutkan',
                cancelButtonText: options.cancelText || 'Batal',
                reverseButtons: true,
                focusCancel: Boolean(options.isDanger),
            });
            return Boolean(res.isConfirmed);
        },

        showLoading(title = 'Memproses Data...', text = 'Mohon tunggu sebentar.') {
            if (window.Swal) {
                window.Swal.fire({
                    title: title,
                    text: text,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => window.Swal.showLoading(),
                });
            }
        },

        closeLoading() {
            if (window.Swal && window.Swal.isVisible()) {
                window.Swal.close();
            }
        },

        setButtonLoading(btn, isLoading, loadingText = 'Memproses...') {
            if (!btn) return;
            if (isLoading) {
                if (!btn.dataset.originalHtml) {
                    btn.dataset.originalHtml = btn.innerHTML;
                }
                btn.disabled = true;
                btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>${this.escapeHtml(loadingText)}`;
            } else {
                btn.disabled = false;
                if (btn.dataset.originalHtml) {
                    btn.innerHTML = btn.dataset.originalHtml;
                }
            }
        },

        openLightbox(src, title = 'Pratinjau Gambar', subtitle = '') {
            if (!src) return;
            const modalEl = document.getElementById('astoLightboxModal');
            if (!modalEl || !window.bootstrap) return;

            const imgEl = document.getElementById('astoLightboxImg');
            const titleEl = document.getElementById('astoLightboxTitle');
            const subEl = document.getElementById('astoLightboxSubtitle');
            const openTabEl = document.getElementById('astoLightboxOpenNew');

            if (imgEl) imgEl.src = src;
            if (titleEl) titleEl.textContent = title || 'Pratinjau Gambar';
            if (subEl) subEl.textContent = subtitle || '';
            if (openTabEl) openTabEl.href = src;

            window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
        },

        bindImagePreview(inputSelector, previewSelector, containerSelector, maxMb = 5) {
            const input = typeof inputSelector === 'string' ? document.querySelector(inputSelector) : inputSelector;
            const preview = typeof previewSelector === 'string' ? document.querySelector(previewSelector) : previewSelector;
            const container = typeof containerSelector === 'string' ? document.querySelector(containerSelector) : containerSelector;
            if (!input) return;

            input.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) {
                    if (preview && preview.dataset.hasExisting && preview.dataset.existingSrc) {
                        preview.src = preview.dataset.existingSrc;
                        preview.dataset.src = preview.dataset.existingSrc;
                        if (container) container.classList.remove('d-none');
                    } else if (container) {
                        container.classList.add('d-none');
                    }
                    return;
                }

                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (!allowedTypes.includes(file.type)) {
                    AstoUI.toast('error', 'Format gambar harus JPG, PNG, GIF, atau WEBP.');
                    this.value = '';
                    return;
                }

                if (file.size > maxMb * 1024 * 1024) {
                    AstoUI.toast('error', `Ukuran gambar maksimal ${maxMb} MB.`);
                    this.value = '';
                    return;
                }

                if (preview) {
                    const reader = new FileReader();
                    reader.onload = function (ev) {
                        preview.src = ev.target.result;
                        preview.dataset.src = ev.target.result;
                        if (container) container.classList.remove('d-none');
                    };
                    reader.readAsDataURL(file);
                }
            });
        },

        validateForm(form) {
            if (!form) return true;
            form.classList.add('was-validated');
            if (!form.checkValidity()) {
                const firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) firstInvalid.focus();
                this.toast('warning', 'Harap lengkapi semua kolom wajib dengan format yang benar.');
                return false;
            }
            return true;
        },

        initSidebarAndNotifications() {
            const toggleBtn = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebarBackdrop');

            if (toggleBtn && sidebar) {
                toggleBtn.addEventListener('click', function () {
                    sidebar.classList.toggle('show');
                    if (backdrop) backdrop.classList.toggle('show', sidebar.classList.contains('show'));
                });
                if (backdrop) {
                    backdrop.addEventListener('click', function () {
                        sidebar.classList.remove('show');
                        backdrop.classList.remove('show');
                    });
                }
                document.addEventListener('click', function (e) {
                    if (window.innerWidth < 992 && sidebar.classList.contains('show')) {
                        if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                            sidebar.classList.remove('show');
                            if (backdrop) backdrop.classList.remove('show');
                        }
                    }
                });
            }

            // Mark all notifications read
            const markAllBtn = document.getElementById('markAllNotifBtn');
            if (markAllBtn) {
                markAllBtn.addEventListener('click', async function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const baseUrl = this.dataset.baseurl || '';
                    const fd = new FormData();
                    fd.append('action', 'mark_all_read');
                    try {
                        const res = await fetch(`${baseUrl}/ajax/notifications`, { method: 'POST', body: fd });
                        const json = await res.json();
                        if (json.status === 'success') {
                            document.getElementById('notifBadgeCount')?.remove();
                            const list = document.getElementById('notifDropdownList');
                            if (list) {
                                list.innerHTML = '<li><span class="dropdown-item-text text-muted small py-3 d-block text-center">Semua notifikasi telah dibaca.</span></li>';
                            }
                            AstoUI.toast('success', 'Semua notifikasi ditandai sudah dibaca.');
                        }
                    } catch (_) {}
                });
            }
        },
    };

    // Global Lightbox delegation
    document.addEventListener('click', function (e) {
        const target = e.target.closest('.js-lightbox, .preview-zoom-img');
        if (!target) return;
        const src = target.dataset.src || target.getAttribute('src') || '';
        if (!src) return;
        e.preventDefault();
        e.stopPropagation();
        AstoUI.openLightbox(
            src,
            target.dataset.title || target.getAttribute('alt') || 'Pratinjau Gambar',
            target.dataset.subtitle || ''
        );
    });

    document.addEventListener('DOMContentLoaded', function () {
        AstoUI.initSidebarAndNotifications();

        // Bind universal Bootstrap validation + loading spinner on standard non-AJAX POST forms
        document.querySelectorAll('form[data-validate="true"]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (!AstoUI.validateForm(form)) {
                    e.preventDefault();
                    e.stopPropagation();
                    return;
                }
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn && !form.dataset.noLoading) {
                    AstoUI.setButtonLoading(submitBtn, true, submitBtn.dataset.loadingText || 'Memproses...');
                }
            });
        });

        // Show flash toast if declared
        const flashEl = document.getElementById('astoFlashData');
        if (flashEl && flashEl.dataset.message) {
            AstoUI.toast(flashEl.dataset.type || 'info', flashEl.dataset.message);
        }
    });

    window.AstoUI = AstoUI;
})(window, document);
