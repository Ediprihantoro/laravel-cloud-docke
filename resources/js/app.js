/**
 * Catatan Cloud — Core UI Interactions (Vanilla JS)
 */

import { initNotesModule } from './notes';
import { initStatusDashboard } from './info';

const THEME_STORAGE_KEY = 'catatan-theme';

function getPreferredTheme() {
    try {
        const saved = localStorage.getItem(THEME_STORAGE_KEY);
        if (saved === 'light' || saved === 'dark') {
            return saved;
        }
    } catch {
        // Abaikan bila localStorage tidak tersedia
    }

    return window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
}

function applyTheme(theme, persist = false) {
    document.documentElement.dataset.theme = theme;

    const btn = document.getElementById('theme-toggle');
    if (btn) {
        btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
        btn.setAttribute(
            'title',
            theme === 'dark' ? 'Ubah ke mode terang' : 'Ubah ke mode gelap',
        );
    }

    if (persist) {
        try {
            localStorage.setItem(THEME_STORAGE_KEY, theme);
        } catch {
            // Abaikan bila gagal menyimpan preferensi
        }
    }
}

function initThemeToggle() {
    applyTheme(document.documentElement.dataset.theme || getPreferredTheme(), false);

    const btn = document.getElementById('theme-toggle');
    if (btn) {
        btn.addEventListener('click', () => {
            const current = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark', true);
        });
    }

    const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    mediaQuery.addEventListener?.('change', () => {
        try {
            if (!localStorage.getItem(THEME_STORAGE_KEY)) {
                applyTheme(getPreferredTheme(), false);
            }
        } catch {
            applyTheme(getPreferredTheme(), false);
        }
    });
}

/* ==========================================================================
   Toast Manager
   ========================================================================== */
const AppToast = (() => {
    function getRegion() {
        return document.getElementById('toast-region');
    }

    function dismiss(toastEl) {
        if (!toastEl || toastEl.dataset.dismissing === '1') {
            return;
        }
        toastEl.dataset.dismissing = '1';
        toastEl.classList.add('is-leaving');
        window.setTimeout(() => {
            toastEl.remove();
        }, 190);
    }

    function show(message, type = 'success', duration = 4500) {
        const region = getRegion();
        if (!region || !message) {
            return;
        }

        const toast = document.createElement('div');
        toast.className = `toast toast--${type === 'error' ? 'error' : 'success'}`;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

        const iconSvg = type === 'error'
            ? '<svg class="toast-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>'
            : '<svg class="toast-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';

        const body = document.createElement('div');
        body.className = 'toast-body';
        body.textContent = message;

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'toast-close';
        closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
        closeBtn.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

        toast.innerHTML = iconSvg;
        toast.appendChild(body);
        toast.appendChild(closeBtn);
        region.appendChild(toast);

        let timer = null;
        const scheduleDismiss = () => {
            if (duration > 0) {
                timer = window.setTimeout(() => dismiss(toast), duration);
            }
        };

        closeBtn.addEventListener('click', () => {
            if (timer) window.clearTimeout(timer);
            dismiss(toast);
        });

        toast.addEventListener('mouseenter', () => {
            if (timer) window.clearTimeout(timer);
        });

        toast.addEventListener('mouseleave', scheduleDismiss);
        scheduleDismiss();
    }

    function initFlashToasts() {
        document.querySelectorAll('[data-flash-toast]').forEach((el) => {
            const message = el.dataset.message || '';
            const type = el.dataset.type || 'success';
            el.remove();
            show(message, type);
        });
    }

    return { show, dismiss, initFlashToasts };
})();

window.AppToast = AppToast;

/* ==========================================================================
   Accessible Modal Controller (Stack + Focus Trap + Esc)
   ========================================================================== */
const AppModal = (() => {
    const stack = [];

    function getFocusable(container) {
        const selector = [
            'a[href]',
            'button:not([disabled]):not([tabindex="-1"])',
            'input:not([disabled]):not([type="hidden"]):not([tabindex="-1"])',
            'select:not([disabled]):not([tabindex="-1"])',
            'textarea:not([disabled]):not([tabindex="-1"])',
            '[tabindex]:not([tabindex="-1"])',
        ].join(', ');

        return Array.from(container.querySelectorAll(selector)).filter(
            (el) => !el.hasAttribute('hidden') && el.offsetParent !== null,
        );
    }

    function open(modalEl, focusTarget = null) {
        if (!modalEl || !modalEl.hasAttribute('hidden')) {
            return;
        }

        const opener = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        modalEl.removeAttribute('hidden');
        document.body.style.overflow = 'hidden';

        stack.push({ modalEl, opener });

        window.requestAnimationFrame(() => {
            const target = focusTarget || getFocusable(modalEl)[0];
            if (target && typeof target.focus === 'function') {
                target.focus();
            }
        });
    }

    function close(modalEl = null) {
        if (stack.length === 0) {
            return;
        }

        let entry;
        if (modalEl) {
            const idx = stack.findIndex((item) => item.modalEl === modalEl);
            if (idx === -1) return;
            entry = stack.splice(idx, 1)[0];
        } else {
            entry = stack.pop();
        }

        entry.modalEl.setAttribute('hidden', '');

        if (stack.length === 0) {
            document.body.style.overflow = '';
        }

        if (entry.opener && document.contains(entry.opener)) {
            entry.opener.focus();
        }
    }

    function hasOpenModal() {
        return stack.length > 0;
    }

    function topModal() {
        return stack.length > 0 ? stack[stack.length - 1].modalEl : null;
    }

    function init() {
        document.addEventListener('click', (event) => {
            const closeTrigger = event.target.closest('[data-modal-close]');
            if (closeTrigger) {
                const modal = closeTrigger.closest('.modal-backdrop');
                if (modal) {
                    close(modal);
                }
                return;
            }

            if (event.target.classList.contains('modal-backdrop')) {
                close(event.target);
            }
        });

        document.addEventListener('keydown', (event) => {
            const current = topModal();
            if (!current) {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                close(current);
                return;
            }

            if (event.key === 'Tab') {
                const focusables = getFocusable(current);
                if (focusables.length === 0) {
                    event.preventDefault();
                    return;
                }

                const first = focusables[0];
                const last = focusables[focusables.length - 1];

                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    }

    return { open, close, hasOpenModal, topModal, init };
})();

window.AppModal = AppModal;

/* ==========================================================================
   Confirmation Modal (Replaces browser confirm())
   ========================================================================== */
function initConfirmModal() {
    const modal = document.getElementById('confirm-modal');
    if (!modal) return;

    const titleEl = document.getElementById('confirm-modal-title');
    const messageEl = document.getElementById('confirm-modal-message');
    const confirmBtn = document.getElementById('confirm-modal-submit');
    let pendingForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmMessage) {
            return;
        }

        if (form.dataset.confirmed === '1') {
            form.dataset.confirmed = '';
            return;
        }

        event.preventDefault();
        pendingForm = form;

        if (titleEl) {
            titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi tindakan';
        }
        if (messageEl) {
            messageEl.textContent = form.dataset.confirmMessage;
        }
        if (confirmBtn) {
            confirmBtn.textContent = form.dataset.confirmButton || 'Lanjutkan';
            confirmBtn.className = form.dataset.confirmTone === 'primary'
                ? 'btn btn-primary'
                : 'btn btn-danger';
        }

        AppModal.open(modal, confirmBtn);
    });

    confirmBtn?.addEventListener('click', () => {
        const form = pendingForm;
        pendingForm = null;
        AppModal.close(modal);
        if (form) {
            form.dataset.confirmed = '1';
            form.requestSubmit();
        }
    });
}

/* ==========================================================================
   Dropdown Menus
   ========================================================================== */
function closeAllDropdowns(except = null) {
    document.querySelectorAll('.dropdown-menu').forEach((menu) => {
        if (menu !== except) {
            menu.setAttribute('hidden', '');
            const trigger = menu.closest('.dropdown')?.querySelector('[data-dropdown-toggle]');
            trigger?.setAttribute('aria-expanded', 'false');
        }
    });
}

function initDropdowns() {
    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-dropdown-toggle]');
        if (toggle) {
            event.stopPropagation();
            const menu = toggle.closest('.dropdown')?.querySelector('.dropdown-menu');
            if (!menu) return;

            const isHidden = menu.hasAttribute('hidden');
            closeAllDropdowns(isHidden ? menu : null);

            if (isHidden) {
                menu.removeAttribute('hidden');
                toggle.setAttribute('aria-expanded', 'true');
            } else {
                menu.setAttribute('hidden', '');
                toggle.setAttribute('aria-expanded', 'false');
            }
            return;
        }

        if (!event.target.closest('.dropdown-menu')) {
            closeAllDropdowns();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllDropdowns();
        }
    });
}

/* ==========================================================================
   Global Keyboard Shortcuts
   ========================================================================== */
function isEditableTarget(target) {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    const tag = target.tagName;
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
        return true;
    }

    return target.isContentEditable;
}

function initKeyboardShortcuts() {
    const shortcutsModal = document.getElementById('shortcuts-modal');

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-open-shortcuts]') && shortcutsModal) {
            AppModal.open(shortcutsModal);
        }
    });

    document.addEventListener('keydown', (event) => {
        // Ctrl/Cmd + Enter submits active note form
        if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
            const activeForm = document.activeElement?.closest('form[data-note-form]');
            if (activeForm instanceof HTMLFormElement) {
                event.preventDefault();
                activeForm.requestSubmit();
            }
            return;
        }

        if (event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        if (isEditableTarget(event.target)) {
            return;
        }

        if (event.key === '?') {
            if (shortcutsModal) {
                event.preventDefault();
                if (AppModal.topModal() === shortcutsModal) {
                    AppModal.close(shortcutsModal);
                } else {
                    AppModal.open(shortcutsModal);
                }
            }
            return;
        }

        if (AppModal.hasOpenModal()) {
            return;
        }

        if (event.key === '/' && !event.shiftKey) {
            const searchInput = document.getElementById('search-input');
            if (searchInput instanceof HTMLInputElement) {
                event.preventDefault();
                searchInput.focus();
                searchInput.select();
            }
            return;
        }

        if ((event.key === 'n' || event.key === 'N') && !event.shiftKey) {
            const createTrigger = document.querySelector('[data-open-create-note]');
            if (createTrigger instanceof HTMLElement) {
                event.preventDefault();
                createTrigger.click();
            } else {
                const createUrl = document.body.dataset.createUrl;
                if (createUrl) {
                    event.preventDefault();
                    window.location.href = createUrl;
                }
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initThemeToggle();
    AppToast.initFlashToasts();
    AppModal.init();
    initConfirmModal();
    initDropdowns();
    initKeyboardShortcuts();
    initNotesModule();
    initStatusDashboard();
});
