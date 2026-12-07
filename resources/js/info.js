/**
 * Catatan Cloud — Dashboard Status /info Auto-Refresh (5 detik)
 */

const SVG_NS = 'http://www.w3.org/2000/svg';

function renderNodeSparkline(node) {
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('class', 'sparkline-svg');
    svg.setAttribute('viewBox', '0 0 360 64');
    svg.setAttribute('preserveAspectRatio', 'none');
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', `Grafik request 60 menit terakhir untuk ${node.name}`);

    const points = Array.isArray(node.per_minute) ? node.per_minute : [];
    const peak = Math.max(1, Number(node.peak_rpm || 0));

    points.forEach((pt, idx) => {
        const count = Number(pt.count || 0);
        const barHeight = count > 0 ? Math.max(4, Math.round((count / peak) * 56)) : 2;
        const rect = document.createElementNS(SVG_NS, 'rect');
        rect.setAttribute('x', String(idx * 6));
        rect.setAttribute('y', String(62 - barHeight));
        rect.setAttribute('width', '4');
        rect.setAttribute('height', String(barHeight));
        rect.setAttribute('rx', '1.5');
        rect.setAttribute('fill', node.active ? 'var(--accent)' : 'var(--danger)');
        rect.setAttribute('opacity', count > 0 ? '0.9' : '0.22');

        const title = document.createElementNS(SVG_NS, 'title');
        title.textContent = `${pt.label}: ${count} request`;
        rect.appendChild(title);
        svg.appendChild(rect);
    });

    return svg;
}

function buildNodeCard(node) {
    const card = document.createElement('article');
    card.className = 'panel-card';
    if (!node.active) {
        card.style.borderColor = 'var(--danger-border)';
        card.style.opacity = '0.88';
    } else if (node.is_current) {
        card.style.borderColor = 'var(--accent-border)';
    }

    const topRow = document.createElement('div');
    topRow.style.cssText = 'display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;';

    const nameGroup = document.createElement('div');
    nameGroup.style.cssText = 'display: flex; align-items: center; gap: 8px;';

    const heading = document.createElement('h2');
    heading.style.cssText = 'margin: 0; font-size: 1.15rem; font-family: var(--font-mono);';
    heading.textContent = node.name;
    nameGroup.appendChild(heading);

    if (node.is_current) {
        const currentPill = document.createElement('span');
        currentPill.className = 'count-pill';
        currentPill.textContent = 'Melayani request ini';
        nameGroup.appendChild(currentPill);
    }

    const statusPill = document.createElement('span');
    statusPill.className = `status-pill ${node.active ? 'is-ok' : 'is-down'}`;
    statusPill.textContent = node.active ? 'Aktif' : 'Mati / Tidak aktif';

    topRow.appendChild(nameGroup);
    topRow.appendChild(statusPill);
    card.appendChild(topRow);

    const metricsGrid = document.createElement('div');
    metricsGrid.style.cssText = 'display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 14px; font-size: 0.86rem;';

    const items = [
        ['Total Request', Number(node.total_requests || 0).toLocaleString('id-ID'), true],
        ['Request Menit Ini', `${Number(node.current_rpm || 0)} req/mnt`, true],
        ['Terlihat Terakhir', node.last_seen_human || '-', false],
        ['Uptime Proses', node.uptime_human || '-', false],
    ];

    items.forEach(([label, val, bold]) => {
        const cell = document.createElement('div');
        const labelEl = document.createElement('div');
        labelEl.style.cssText = 'color: var(--text-muted); font-size: 0.78rem;';
        labelEl.textContent = label;

        const valEl = document.createElement('div');
        valEl.style.fontWeight = bold ? '700' : '600';
        if (bold) valEl.style.fontSize = '1.05rem';
        valEl.textContent = val;

        cell.appendChild(labelEl);
        cell.appendChild(valEl);
        metricsGrid.appendChild(cell);
    });

    card.appendChild(metricsGrid);

    const sparkWrap = document.createElement('div');
    sparkWrap.className = 'sparkline-wrap';

    const sparkHeader = document.createElement('div');
    sparkHeader.style.cssText = 'display: flex; justify-content: space-between; align-items: center; font-size: 0.75rem; color: var(--text-muted); margin-bottom: 6px;';

    const leftCap = document.createElement('span');
    leftCap.textContent = 'Trafik 60 menit terakhir';
    const rightCap = document.createElement('span');
    rightCap.textContent = `Puncak: ${Number(node.peak_rpm || 0)} req/mnt`;

    sparkHeader.appendChild(leftCap);
    sparkHeader.appendChild(rightCap);
    sparkWrap.appendChild(sparkHeader);
    sparkWrap.appendChild(renderNodeSparkline(node));

    card.appendChild(sparkWrap);
    return card;
}

export function initStatusDashboard() {
    const root = document.getElementById('status-dashboard');
    if (!root) return;

    const statusUrl = root.dataset.statusUrl;
    const toggleBtn = document.getElementById('dash-toggle-auto');
    const refreshBtn = document.getElementById('dash-refresh-now');
    const livePill = document.getElementById('dash-live-pill');
    const lastSyncEl = document.getElementById('dash-last-sync');
    const currentNodeEl = document.getElementById('dash-current-node');
    const headerNodeEl = document.getElementById('header-node-name');
    const dbBadge = document.getElementById('dash-db-badge');
    const dbLatency = document.getElementById('dash-db-latency');
    const dbMeta = document.getElementById('dash-db-meta');
    const cacheBadge = document.getElementById('dash-cache-badge');
    const cacheMeta = document.getElementById('dash-cache-meta');
    const nodesGrid = document.getElementById('dash-nodes-grid');

    let autoEnabled = true;
    let timerId = null;

    async function refreshStatus() {
        if (!statusUrl) return;

        try {
            const response = await fetch(statusUrl, {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store',
            });

            if (!response.ok) throw new Error('HTTP ' + response.status);
            const data = await response.json();

            if (currentNodeEl) currentNodeEl.textContent = data.current_node || 'app';
            if (headerNodeEl) headerNodeEl.textContent = data.current_node || 'app';
            if (lastSyncEl) lastSyncEl.textContent = `Diperbarui ${data.waktu_server_human || ''}`;

            if (data.database && dbBadge) {
                dbBadge.className = `status-pill ${data.database.ok ? 'is-ok' : 'is-down'}`;
                const st = String(data.database.status || '');
                dbBadge.textContent = st.charAt(0).toUpperCase() + st.slice(1);
                if (dbLatency) {
                    dbLatency.textContent = data.database.latency_ms !== null
                        ? `${data.database.latency_ms} ms`
                        : '';
                }
                if (dbMeta) {
                    dbMeta.textContent = `${data.database.driver} · ${data.database.host || 'lokal'} / ${data.database.nama}`;
                }
            }

            if (data.cache && data.session && cacheBadge) {
                const ok = Boolean(data.cache.ok && data.session.ok);
                cacheBadge.className = `status-pill ${ok ? 'is-ok' : 'is-down'}`;
                cacheBadge.textContent = ok ? 'Terhubung' : 'Bermasalah';
                if (cacheMeta) {
                    cacheMeta.textContent = `Cache: ${data.cache.driver} (${data.cache.status}) · Session: ${data.session.driver} (${data.session.status})`;
                }
            }

            if (nodesGrid && Array.isArray(data.nodes)) {
                nodesGrid.innerHTML = '';
                data.nodes.forEach((node) => {
                    nodesGrid.appendChild(buildNodeCard(node));
                });
            }
        } catch {
            // Biarkan state terakhir tampil dan tunggu interval berikutnya.
        }
    }

    function scheduleNext() {
        if (timerId) window.clearInterval(timerId);
        if (autoEnabled) {
            timerId = window.setInterval(refreshStatus, 5000);
        }
    }

    toggleBtn?.addEventListener('click', () => {
        autoEnabled = !autoEnabled;
        toggleBtn.setAttribute('aria-pressed', autoEnabled ? 'true' : 'false');
        toggleBtn.textContent = autoEnabled ? 'Jeda otomatis' : 'Lanjutkan otomatis';
        if (livePill) {
            livePill.className = `status-pill ${autoEnabled ? 'is-ok' : 'is-down'}`;
            const label = livePill.querySelector('span:last-child');
            if (label) label.textContent = autoEnabled ? 'Auto-refresh 5 detik' : 'Auto-refresh dijeda';
        }
        scheduleNext();
    });

    refreshBtn?.addEventListener('click', () => {
        refreshStatus();
    });

    scheduleNext();
}
