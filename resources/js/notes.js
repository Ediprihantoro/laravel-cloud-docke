/**
 * Catatan Cloud — Notes Interactions (Modal CRUD, Search, Tags, Pin, Checklists, Markdown)
 */

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function updateHeaderNode(containerName) {
    const el = document.getElementById('header-node-name');
    if (el && containerName) {
        el.textContent = containerName;
    }
}

function readNotePayload(noteId) {
    const script = document.querySelector(`script[data-note-json="${noteId}"]`);
    if (!script) return null;
    try {
        return JSON.parse(script.textContent || '{}');
    } catch {
        return null;
    }
}

function writeNotePayload(noteId, payload) {
    const script = document.querySelector(`script[data-note-json="${noteId}"]`);
    if (script) {
        script.textContent = JSON.stringify(payload);
    }
}

/* ==========================================================================
   Tag Editor Widget
   ========================================================================== */
function initTagEditors() {
    document.querySelectorAll('[data-tag-editor]').forEach((root) => {
        const maxTags = Number(root.dataset.maxTags || 5);
        const pillsWrap = root.querySelector('[data-tag-pills]');
        const inputsWrap = root.querySelector('[data-tag-inputs]');
        const entryInput = root.querySelector('[data-tag-entry]');
        const suggestionsEl = root.querySelector('[data-tag-suggestions]');
        const addBtn = root.querySelector('[data-tag-add-btn]');
        const counterEl = root.querySelector('[data-tag-counter]');
        const errorEl = root.querySelector('[data-tag-limit-error]');
        const colorBtns = Array.from(root.querySelectorAll('[data-color-choice]'));

        let allTags = [];
        let selectedTags = [];
        let activeColor = colorBtns[0]?.dataset.colorChoice || 'indigo';

        try {
            allTags = JSON.parse(root.dataset.allTags || '[]');
        } catch {
            allTags = [];
        }

        try {
            const initial = JSON.parse(root.dataset.initialTags || '[]');
            if (Array.isArray(initial)) {
                selectedTags = initial
                    .filter((t) => t && t.name)
                    .slice(0, maxTags)
                    .map((t) => ({
                        name: String(t.name).trim(),
                        color: String(t.color || 'indigo'),
                    }));
            }
        } catch {
            selectedTags = [];
        }

        function setError(message) {
            if (!errorEl) return;
            if (!message) {
                errorEl.textContent = '';
                errorEl.setAttribute('hidden', '');
            } else {
                errorEl.textContent = message;
                errorEl.removeAttribute('hidden');
            }
        }

        function setActiveColor(color) {
            activeColor = color;
            colorBtns.forEach((btn) => {
                const match = btn.dataset.colorChoice === color;
                btn.classList.toggle('is-selected', match);
                btn.setAttribute('aria-pressed', match ? 'true' : 'false');
            });
        }

        function render() {
            if (!pillsWrap || !inputsWrap) return;
            pillsWrap.innerHTML = '';
            inputsWrap.innerHTML = '';

            selectedTags.forEach((tag, idx) => {
                const pill = document.createElement('span');
                pill.className = 'tag-editor-pill tag-chip';
                pill.dataset.tagColor = tag.color || 'indigo';

                const dot = document.createElement('span');
                dot.className = 'tag-dot';
                dot.setAttribute('aria-hidden', 'true');

                const label = document.createElement('span');
                label.textContent = tag.name;

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'tag-editor-remove';
                removeBtn.setAttribute('aria-label', `Hapus tag ${tag.name}`);
                removeBtn.textContent = '×';
                removeBtn.addEventListener('click', () => {
                    selectedTags.splice(idx, 1);
                    setError('');
                    render();
                });

                pill.appendChild(dot);
                pill.appendChild(label);
                pill.appendChild(removeBtn);
                pillsWrap.appendChild(pill);

                const nameInput = document.createElement('input');
                nameInput.type = 'hidden';
                nameInput.name = `tags[${idx}][name]`;
                nameInput.value = tag.name;

                const colorInput = document.createElement('input');
                colorInput.type = 'hidden';
                colorInput.name = `tags[${idx}][color]`;
                colorInput.value = tag.color || 'indigo';

                inputsWrap.appendChild(nameInput);
                inputsWrap.appendChild(colorInput);
            });

            if (counterEl) {
                counterEl.textContent = `${selectedTags.length}/${maxTags} tag`;
            }
        }

        function addTag(rawName, explicitColor = null) {
            const clean = String(rawName || '').trim().replace(/\s+/g, ' ').slice(0, 40);
            if (!clean) return false;

            const exists = selectedTags.some((t) => t.name.toLowerCase() === clean.toLowerCase());
            if (exists) {
                setError(`Tag "${clean}" sudah ditambahkan.`);
                return false;
            }

            if (selectedTags.length >= maxTags) {
                setError(`Maksimal ${maxTags} tag per catatan.`);
                return false;
            }

            const existingCatalog = allTags.find((t) => t.name.toLowerCase() === clean.toLowerCase());
            const chosenColor = explicitColor || existingCatalog?.color || activeColor || 'indigo';

            selectedTags.push({
                name: existingCatalog ? existingCatalog.name : clean,
                color: chosenColor,
            });

            setError('');
            if (entryInput) entryInput.value = '';
            hideSuggestions();
            render();
            return true;
        }

        function hideSuggestions() {
            if (suggestionsEl) {
                suggestionsEl.setAttribute('hidden', '');
                suggestionsEl.innerHTML = '';
            }
        }

        function showSuggestions(query) {
            if (!suggestionsEl) return;
            const q = String(query || '').trim().toLowerCase();
            const matches = allTags.filter((tag) => {
                const already = selectedTags.some((s) => s.name.toLowerCase() === tag.name.toLowerCase());
                if (already) return false;
                return q === '' || tag.name.toLowerCase().includes(q);
            }).slice(0, 8);

            if (matches.length === 0) {
                hideSuggestions();
                return;
            }

            suggestionsEl.innerHTML = '';
            matches.forEach((tag) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'tag-suggestion-btn';

                const left = document.createElement('span');
                left.className = 'tag-chip';
                left.dataset.tagColor = tag.color;

                const dot = document.createElement('span');
                dot.className = 'tag-dot';

                const text = document.createElement('span');
                text.textContent = tag.name;

                left.appendChild(dot);
                left.appendChild(text);

                const hint = document.createElement('span');
                hint.style.fontSize = '0.75rem';
                hint.style.color = 'var(--text-muted)';
                hint.textContent = 'Pilih';

                btn.appendChild(left);
                btn.appendChild(hint);

                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    addTag(tag.name, tag.color);
                });

                suggestionsEl.appendChild(btn);
            });

            suggestionsEl.removeAttribute('hidden');
        }

        colorBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                setActiveColor(btn.dataset.colorChoice || 'indigo');
            });
        });

        addBtn?.addEventListener('click', () => {
            if (entryInput) {
                addTag(entryInput.value);
                entryInput.focus();
            }
        });

        entryInput?.addEventListener('focus', () => {
            showSuggestions(entryInput.value);
        });

        entryInput?.addEventListener('input', () => {
            setError('');
            if (entryInput.value.includes(',')) {
                const parts = entryInput.value.split(',');
                parts.slice(0, -1).forEach((p) => addTag(p));
                entryInput.value = parts[parts.length - 1] || '';
            }
            showSuggestions(entryInput.value);
        });

        entryInput?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                addTag(entryInput.value);
            } else if (event.key === 'Backspace' && entryInput.value === '' && selectedTags.length > 0) {
                selectedTags.pop();
                setError('');
                render();
            } else if (event.key === 'Escape') {
                hideSuggestions();
            }
        });

        entryInput?.addEventListener('blur', () => {
            window.setTimeout(hideSuggestions, 150);
        });

        const parentForm = root.closest('form');
        parentForm?.addEventListener('submit', () => {
            if (entryInput && entryInput.value.trim() !== '') {
                addTag(entryInput.value);
                entryInput.value = '';
            }
            if (entryInput) {
                entryInput.disabled = true;
                window.setTimeout(() => {
                    entryInput.disabled = false;
                }, 0);
            }
        });

        root.__tagApi = {
            setTags(tags) {
                selectedTags = Array.isArray(tags)
                    ? tags.slice(0, maxTags).map((t) => ({
                        name: String(t.name || '').trim(),
                        color: String(t.color || 'indigo'),
                    })).filter((t) => t.name !== '')
                    : [];
                if (entryInput) entryInput.value = '';
                setError('');
                hideSuggestions();
                render();
            },
        };

        render();
    });
}

/* ==========================================================================
   Markdown Editor Tabs & Quick Formatting
   ========================================================================== */
function insertMarkdownSnippet(textarea, type) {
    const start = textarea.selectionStart ?? 0;
    const end = textarea.selectionEnd ?? 0;
    const value = textarea.value;
    const selected = value.slice(start, end);

    let replacement = '';
    let cursorOffset = 0;

    switch (type) {
        case 'bold': {
            const text = selected || 'teks tebal';
            replacement = `**${text}**`;
            cursorOffset = selected ? replacement.length : 2;
            break;
        }
        case 'italic': {
            const text = selected || 'teks miring';
            replacement = `_${text}_`;
            cursorOffset = selected ? replacement.length : 1;
            break;
        }
        case 'heading': {
            const prefix = start > 0 && value[start - 1] !== '\n' ? '\n' : '';
            replacement = `${prefix}## ${selected || 'Judul bagian'}`;
            cursorOffset = replacement.length;
            break;
        }
        case 'checklist': {
            const prefix = start > 0 && value[start - 1] !== '\n' ? '\n' : '';
            replacement = `${prefix}- [ ] ${selected || 'Tugas baru'}`;
            cursorOffset = replacement.length;
            break;
        }
        case 'code': {
            if (selected.includes('\n')) {
                replacement = `\`\`\`\n${selected}\n\`\`\``;
            } else {
                replacement = `\`${selected || 'kode'}\``;
            }
            cursorOffset = replacement.length;
            break;
        }
        case 'link': {
            const text = selected || 'judul tautan';
            replacement = `[${text}](https://)`;
            cursorOffset = replacement.length - 1;
            break;
        }
        default:
            return;
    }

    textarea.setRangeText(replacement, start, end, 'end');
    if (!selected && (type === 'bold' || type === 'italic' || type === 'link')) {
        const pos = start + cursorOffset;
        textarea.setSelectionRange(pos, pos);
    }
    textarea.focus();
}

function initMarkdownEditors() {
    document.querySelectorAll('[data-markdown-editor]').forEach((root) => {
        const previewUrl = root.dataset.previewUrl;
        const tabBtns = Array.from(root.querySelectorAll('[data-editor-tab]'));
        const writePanel = root.querySelector('[data-editor-write-panel]');
        const previewPanel = root.querySelector('[data-editor-preview-panel]');
        const toolbar = root.querySelector('[data-md-toolbar]');
        const textarea = root.querySelector('[data-note-content-input]');

        async function switchTab(tab) {
            const isPreview = tab === 'preview';

            tabBtns.forEach((btn) => {
                const active = btn.dataset.editorTab === tab;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            if (toolbar) {
                toolbar.style.visibility = isPreview ? 'hidden' : 'visible';
            }

            if (!isPreview) {
                previewPanel?.setAttribute('hidden', '');
                writePanel?.removeAttribute('hidden');
                textarea?.focus();
                return;
            }

            writePanel?.setAttribute('hidden', '');
            previewPanel?.removeAttribute('hidden');

            if (!previewPanel || !textarea) return;
            const raw = textarea.value;
            if (raw.trim() === '') {
                previewPanel.innerHTML = '<p style="color: var(--text-muted); margin: 0;">Belum ada isi untuk dipratinjau.</p>';
                return;
            }

            previewPanel.innerHTML = '<p style="color: var(--text-muted); margin: 0;">Merender Markdown dengan aman...</p>';

            try {
                const res = await fetch(previewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ content: raw }),
                });

                if (!res.ok) throw new Error('Gagal merender pratinjau');
                const data = await res.json();
                previewPanel.innerHTML = data.html || '<p style="color: var(--text-muted); margin: 0;">Tidak ada konten.</p>';
            } catch {
                previewPanel.innerHTML = '<p style="color: var(--danger-text); margin: 0;">Gagal memuat pratinjau. Silakan coba lagi.</p>';
            }
        }

        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                switchTab(btn.dataset.editorTab || 'write');
            });
        });

        root.querySelectorAll('[data-md-insert]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (textarea) {
                    insertMarkdownSnippet(textarea, btn.dataset.mdInsert || '');
                }
            });
        });

        root.__mdApi = {
            resetToWrite: () => switchTab('write'),
        };
    });

    document.querySelectorAll('[data-note-title-input]').forEach((input) => {
        const form = input.closest('form');
        const counter = form?.querySelector('[data-title-counter]');
        const updateCounter = () => {
            if (counter) {
                counter.textContent = `${input.value.length}/150`;
            }
        };
        input.addEventListener('input', updateCounter);
        updateCounter();
    });
}

/* ==========================================================================
   Editor Modal & Detail Modal
   ========================================================================== */
function initNoteModals() {
    const editorModal = document.getElementById('note-editor-modal');
    const editorForm = document.getElementById('note-editor-form');
    const editorTitleEl = document.getElementById('note-editor-modal-title');
    const detailModal = document.getElementById('note-detail-modal');

    function openCreateModal() {
        if (!editorModal || !editorForm) return;

        editorForm.action = editorModal.dataset.storeUrl || '/notes';
        const methodInput = editorForm.querySelector('[data-method-spoof]');
        if (methodInput) methodInput.value = 'POST';

        const modeInput = editorForm.querySelector('[data-modal-mode-input]');
        const noteIdInput = editorForm.querySelector('[data-modal-note-id-input]');
        if (modeInput) modeInput.value = 'create';
        if (noteIdInput) noteIdInput.value = '';

        const titleInput = editorForm.querySelector('[data-note-title-input]');
        const contentInput = editorForm.querySelector('[data-note-content-input]');
        const pinInput = editorForm.querySelector('[data-note-pin-input]');
        const submitBtn = editorForm.querySelector('[data-note-submit-btn]');
        const counter = editorForm.querySelector('[data-title-counter]');

        if (titleInput) titleInput.value = '';
        if (contentInput) contentInput.value = '';
        if (pinInput) pinInput.checked = false;
        if (submitBtn) submitBtn.textContent = 'Simpan';
        if (editorTitleEl) editorTitleEl.textContent = 'Catatan Baru';
        if (counter) counter.textContent = '0/150';

        editorForm.querySelectorAll('.field-error:not([data-tag-limit-error])').forEach((el) => el.remove());

        const tagEditor = editorForm.querySelector('[data-tag-editor]');
        tagEditor?.__tagApi?.setTags([]);

        const mdEditor = editorForm.querySelector('[data-markdown-editor]');
        mdEditor?.__mdApi?.resetToWrite();

        window.AppModal.open(editorModal, titleInput);
    }

    function openEditModal(noteId) {
        const payload = readNotePayload(noteId);
        if (!payload || !editorModal || !editorForm) return false;

        const template = editorModal.dataset.updateUrlTemplate || '/notes/__ID__';
        editorForm.action = payload.update_url || template.replace('__ID__', String(noteId));

        const methodInput = editorForm.querySelector('[data-method-spoof]');
        if (methodInput) methodInput.value = 'PUT';

        const modeInput = editorForm.querySelector('[data-modal-mode-input]');
        const noteIdInput = editorForm.querySelector('[data-modal-note-id-input]');
        if (modeInput) modeInput.value = 'edit';
        if (noteIdInput) noteIdInput.value = String(noteId);

        const titleInput = editorForm.querySelector('[data-note-title-input]');
        const contentInput = editorForm.querySelector('[data-note-content-input]');
        const pinInput = editorForm.querySelector('[data-note-pin-input]');
        const submitBtn = editorForm.querySelector('[data-note-submit-btn]');
        const counter = editorForm.querySelector('[data-title-counter]');

        if (titleInput) titleInput.value = payload.title || '';
        if (contentInput) contentInput.value = payload.content || '';
        if (pinInput) pinInput.checked = Boolean(payload.is_pinned);
        if (submitBtn) submitBtn.textContent = 'Perbarui';
        if (editorTitleEl) editorTitleEl.textContent = 'Ubah Catatan';
        if (counter) counter.textContent = `${(payload.title || '').length}/150`;

        editorForm.querySelectorAll('.field-error:not([data-tag-limit-error])').forEach((el) => el.remove());

        const tagEditor = editorForm.querySelector('[data-tag-editor]');
        tagEditor?.__tagApi?.setTags(payload.tags || []);

        const mdEditor = editorForm.querySelector('[data-markdown-editor]');
        mdEditor?.__mdApi?.resetToWrite();

        window.AppModal.open(editorModal, titleInput);
        return true;
    }

    function openDetailModal(noteId) {
        const payload = readNotePayload(noteId);
        if (!payload || !detailModal) return false;

        const titleEl = document.getElementById('note-detail-title');
        const metaEl = document.getElementById('note-detail-meta');
        const tagsEl = document.getElementById('note-detail-tags');
        const bodyEl = document.getElementById('note-detail-body');
        const exportMdEl = document.getElementById('note-detail-export-md');
        const exportJsonEl = document.getElementById('note-detail-export-json');
        const fullLinkEl = document.getElementById('note-detail-full-link');
        const editBtn = document.getElementById('note-detail-edit-btn');

        if (titleEl) titleEl.textContent = payload.title || 'Detail Catatan';
        if (metaEl) metaEl.textContent = `Diperbarui ${payload.updated_human || ''} (${payload.updated_full || ''})`;

        if (tagsEl) {
            tagsEl.innerHTML = '';
            (payload.tags || []).forEach((tag) => {
                const chip = document.createElement('span');
                chip.className = 'tag-chip';
                chip.dataset.tagColor = tag.color || 'indigo';

                const dot = document.createElement('span');
                dot.className = 'tag-dot';
                const label = document.createElement('span');
                label.textContent = tag.name;

                chip.appendChild(dot);
                chip.appendChild(label);
                tagsEl.appendChild(chip);
            });
            tagsEl.toggleAttribute('hidden', (payload.tags || []).length === 0);
        }

        if (bodyEl) {
            bodyEl.innerHTML = (payload.rendered_html || '').trim() !== ''
                ? payload.rendered_html
                : '<p style="color: var(--text-muted); margin: 0;">Catatan ini belum memiliki isi.</p>';
        }

        if (exportMdEl) exportMdEl.setAttribute('href', payload.export_md_url || '#');
        if (exportJsonEl) exportJsonEl.setAttribute('href', payload.export_json_url || '#');
        if (fullLinkEl) fullLinkEl.setAttribute('href', payload.show_url || '#');
        if (editBtn) {
            editBtn.dataset.editNoteId = String(noteId);
        }

        window.AppModal.open(detailModal);
        return true;
    }

    document.addEventListener('click', (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const createTrigger = event.target.closest('[data-open-create-note]');
        if (createTrigger && editorModal) {
            event.preventDefault();
            openCreateModal();
            return;
        }

        const editTrigger = event.target.closest('[data-open-edit-note]');
        if (editTrigger && editorModal) {
            const id = editTrigger.getAttribute('data-open-edit-note');
            if (id && openEditModal(id)) {
                event.preventDefault();
            }
            return;
        }

        const detailTrigger = event.target.closest('[data-open-detail-note]');
        if (detailTrigger && detailModal) {
            const id = detailTrigger.getAttribute('data-open-detail-note');
            if (id && openDetailModal(id)) {
                event.preventDefault();
            }
            return;
        }

        if (event.target.id === 'note-detail-edit-btn') {
            const id = event.target.dataset.editNoteId;
            window.AppModal.close(detailModal);
            if (id) openEditModal(id);
        }
    });

    if (editorModal?.dataset.autoOpen === '1') {
        const titleInput = editorForm?.querySelector('[data-note-title-input]');
        window.AppModal.open(editorModal, titleInput);
    }
}

/* ==========================================================================
   Debounced Search, Filter & Sort with Skeleton State
   ========================================================================== */
function initSearchAndFilters() {
    const form = document.getElementById('notes-filter-form');
    const searchInput = document.getElementById('search-input');
    const tagSelect = document.getElementById('tag-filter');
    const sortSelect = document.getElementById('sort-filter');
    const skeletonEl = document.getElementById('notes-skeleton');
    const workspaceEl = document.getElementById('notes-workspace');

    if (!form || !workspaceEl) return;

    let debounceTimer = null;
    let activeAbort = null;

    function buildFilterUrl() {
        const url = new URL(form.action, window.location.origin);
        const data = new FormData(form);

        for (const [key, value] of data.entries()) {
            const str = String(value).trim();
            if (str === '') continue;
            if (key === 'sort' && str === 'updated_desc') continue;
            url.searchParams.set(key, str);
        }

        return url.toString();
    }

    async function fetchAndSwap(targetUrl) {
        if (activeAbort) {
            activeAbort.abort();
        }
        activeAbort = new AbortController();

        workspaceEl.setAttribute('aria-busy', 'true');
        workspaceEl.setAttribute('hidden', '');
        skeletonEl?.removeAttribute('hidden');

        try {
            const response = await fetch(targetUrl, {
                headers: { 'Accept': 'text/html' },
                signal: activeAbort.signal,
            });
            if (!response.ok) throw new Error('HTTP ' + response.status);

            const html = await response.text();
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const newWorkspace = parsed.getElementById('notes-workspace');
            if (!newWorkspace) throw new Error('Workspace tidak ditemukan');

            workspaceEl.innerHTML = newWorkspace.innerHTML;

            ['notes-count-pill', 'export-menu-links'].forEach((id) => {
                const oldNode = document.getElementById(id);
                const newNode = parsed.getElementById(id);
                if (oldNode && newNode) {
                    oldNode.innerHTML = newNode.innerHTML;
                }
            });

            const newNodeName = parsed.getElementById('header-node-name')?.textContent;
            if (newNodeName) {
                updateHeaderNode(newNodeName);
            }

            window.history.replaceState({}, '', targetUrl);
        } catch (err) {
            if (err.name === 'AbortError') return;
            window.location.assign(targetUrl);
        } finally {
            skeletonEl?.setAttribute('hidden', '');
            workspaceEl.removeAttribute('hidden');
            workspaceEl.removeAttribute('aria-busy');
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        fetchAndSwap(buildFilterUrl());
    });

    searchInput?.addEventListener('input', () => {
        if (debounceTimer) window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(() => {
            fetchAndSwap(buildFilterUrl());
        }, 300);
    });

    tagSelect?.addEventListener('change', () => {
        fetchAndSwap(buildFilterUrl());
    });

    sortSelect?.addEventListener('change', () => {
        fetchAndSwap(buildFilterUrl());
    });
}

/* ==========================================================================
   Pin Toggle (AJAX + DOM Section Move + Form Fallback)
   ========================================================================== */
function syncPinSections() {
    const pinnedSection = document.getElementById('pinned-section');
    const pinnedGrid = document.getElementById('pinned-grid');
    const otherSection = document.getElementById('other-section');
    const otherGrid = document.getElementById('other-grid');
    const otherLabel = document.getElementById('other-section-label');

    if (!pinnedSection || !pinnedGrid || !otherSection || !otherGrid) return;

    const hasPinned = pinnedGrid.querySelectorAll('[data-note-card]').length > 0;
    const hasOther = otherGrid.querySelectorAll('[data-note-card]').length > 0;

    pinnedSection.toggleAttribute('hidden', !hasPinned);
    otherSection.toggleAttribute('hidden', !hasOther);
    if (otherLabel) {
        otherLabel.toggleAttribute('hidden', !hasPinned);
    }
}

function initPinToggle() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-pin-form')) {
            return;
        }

        if (form.dataset.fallback === '1') {
            return;
        }

        event.preventDefault();

        const noteId = form.dataset.noteId;
        const card = form.closest('[data-note-card]');
        const pinBtn = form.querySelector('[data-pin-btn]');

        try {
            const response = await fetch(form.action, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) throw new Error('HTTP ' + response.status);
            const data = await response.json();
            const isPinned = Boolean(data.is_pinned);

            updateHeaderNode(data.container);

            if (card) {
                card.classList.toggle('is-pinned', isPinned);
                card.dataset.pinned = isPinned ? '1' : '0';

                const badge = card.querySelector('[data-card-pin-badge]');
                badge?.toggleAttribute('hidden', !isPinned);

                const pinnedGrid = document.getElementById('pinned-grid');
                const otherGrid = document.getElementById('other-grid');
                if (pinnedGrid && otherGrid) {
                    if (isPinned) {
                        pinnedGrid.prepend(card);
                    } else {
                        otherGrid.prepend(card);
                    }
                    syncPinSections();
                }
            }

            if (pinBtn) {
                pinBtn.classList.toggle('is-active', isPinned);
                pinBtn.setAttribute('aria-pressed', isPinned ? 'true' : 'false');
                pinBtn.setAttribute('title', isPinned ? 'Lepas sematan' : 'Sematkan');
                const svg = pinBtn.querySelector('svg');
                svg?.setAttribute('fill', isPinned ? 'currentColor' : 'none');
            }

            if (noteId) {
                const payload = readNotePayload(noteId);
                if (payload) {
                    payload.is_pinned = isPinned;
                    writeNotePayload(noteId, payload);
                }
            }

            window.AppToast?.show(data.message || 'Status sematan diperbarui.', 'success');
        } catch {
            form.dataset.fallback = '1';
            form.submit();
        }
    });
}

/* ==========================================================================
   Interactive Checklists (Card + Detail Modal + Show Page)
   ========================================================================== */
function syncChecklistUi(noteId, index, checked, progress, newContent) {
    document
        .querySelectorAll(`[data-checklist-toggle][data-note-id="${noteId}"][data-checklist-index="${index}"]`)
        .forEach((checkbox) => {
            checkbox.checked = checked;
            if (checked) {
                checkbox.setAttribute('checked', '');
            } else {
                checkbox.removeAttribute('checked');
            }
            const row = checkbox.closest('.checklist-item, .task-list-item');
            row?.classList.toggle('is-checked', checked);
        });

    const cardBox = document.querySelector(`[data-card-checklist="${noteId}"]`);
    if (cardBox && progress) {
        const label = cardBox.querySelector('[data-checklist-label]');
        const bar = cardBox.querySelector('[data-checklist-bar]');
        if (label) label.textContent = progress.label;
        if (bar) bar.style.width = `${progress.percent}%`;
    }

    const detailProgress = document.querySelector(`[data-detail-progress="${noteId}"]`);
    if (detailProgress && progress) {
        detailProgress.textContent = progress.label;
    }

    const payload = readNotePayload(noteId);
    if (payload) {
        if (typeof newContent === 'string') {
            payload.content = newContent;
        }
        if (payload.checklists && Array.isArray(payload.checklists.items)) {
            const targetItem = payload.checklists.items.find((i) => Number(i.index) === Number(index));
            if (targetItem) targetItem.checked = checked;
            if (progress) {
                payload.checklists.completed = progress.completed;
                payload.checklists.total = progress.total;
            }
        }
        const detailBody = document.getElementById('note-detail-body');
        if (detailBody && !document.getElementById('note-detail-modal')?.hasAttribute('hidden')) {
            payload.rendered_html = detailBody.innerHTML;
        }
        writeNotePayload(noteId, payload);
    }
}

function initInteractiveChecklists() {
    document.addEventListener('change', async (event) => {
        const checkbox = event.target;
        if (!(checkbox instanceof HTMLInputElement) || !checkbox.hasAttribute('data-checklist-toggle')) {
            return;
        }

        const noteId = checkbox.dataset.noteId;
        const index = Number(checkbox.dataset.checklistIndex);
        const desiredChecked = checkbox.checked;

        if (!noteId || Number.isNaN(index)) return;

        checkbox.closest('.checklist-item')?.classList.toggle('is-checked', desiredChecked);
        checkbox.disabled = true;

        try {
            const response = await fetch(`/notes/${encodeURIComponent(noteId)}/checklist`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ index, checked: desiredChecked }),
            });

            if (!response.ok) throw new Error('HTTP ' + response.status);
            const data = await response.json();

            updateHeaderNode(data.container);
            syncChecklistUi(noteId, index, Boolean(data.checked), data.progress, data.content);
        } catch {
            checkbox.checked = !desiredChecked;
            checkbox.closest('.checklist-item')?.classList.toggle('is-checked', !desiredChecked);
            window.AppToast?.show('Gagal menyimpan perubahan daftar tugas.', 'error');
        } finally {
            checkbox.disabled = false;
        }
    });
}

export function initNotesModule() {
    initTagEditors();
    initMarkdownEditors();
    initNoteModals();
    initSearchAndFilters();
    initPinToggle();
    initInteractiveChecklists();
}
