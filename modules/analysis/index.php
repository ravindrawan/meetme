<?php
require '../../core/config.php';
if (!isset($_SESSION['user'])) {
    header('Location: ../../index.php');
    exit;
}
if (!hasPrivilege('tile_information_analysis')) {
    die('Access denied');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VMS | Information Analysis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/sidebar_layout.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f4f6f9; }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06); }
        .kpi-card { transition: transform .15s ease; }
        .kpi-card:hover { transform: translateY(-2px); }
        .kpi-icon {
            width: 48px; height: 48px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; flex-shrink: 0;
        }
        .institute-card {
            cursor: pointer;
            transition: all .18s ease;
            border: 1px solid #e9ecef;
            border-radius: 12px;
            background: #fff;
        }
        .institute-card:hover {
            transform: translateY(-3px);
            border-color: #0d6efd;
            box-shadow: 0 6px 18px rgba(13, 110, 253, 0.12);
        }
        .clickable-row { cursor: pointer; }
        .clickable-row:hover { background-color: #eef5ff !important; }
        .level-badge { font-size: 0.7rem; font-weight: 600; padding: 3px 9px; border-radius: 20px; }
        .lvl-1 { background: #e7f1ff; color: #0d6efd; }
        .lvl-2 { background: #fff3cd; color: #856404; }
        .lvl-3 { background: #d1e7dd; color: #0f5132; }
        .lvl-4 { background: #f8d7da; color: #842029; }
        .lvl-5 { background: #e2e3e5; color: #41464b; }
        .rank-badge {
            width: 28px; height: 28px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 0.8rem;
        }
        .rank-1 { background: #ffc107; color: #212529; }
        .rank-2 { background: #ced4da; color: #212529; }
        .rank-3 { background: #e09f6d; color: #fff; }
        .rank-other { background: #f1f3f5; color: #495057; }
        .share-bar { height: 6px; border-radius: 4px; background: #e9ecef; overflow: hidden; }
        .share-bar > span { display: block; height: 100%; border-radius: 4px; }
        .loading-box { min-height: 160px; display: flex; align-items: center; justify-content: center; }
        .breadcrumb-item a { text-decoration: none; cursor: pointer; }
        .nav-pills .nav-link { font-size: 0.9rem; font-weight: 500; }
        .mini-stat { font-size: 0.75rem; padding: 2px 8px; border-radius: 6px; }
    </style>
</head>
<body>
<?php include '../../includes/navbar.php'; ?>

<div class="d-flex">
    <div class="sidebar-container d-none d-lg-block">
        <?php include '../../includes/sidebar.php'; ?>
    </div>

    <div class="main-content">
        <div class="container-fluid">
            <!-- Header & Date Filter -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h4 class="fw-bold text-dark mb-0">
                        <i class="fas fa-sitemap me-2 text-primary"></i> Information Analysis
                    </h4>
                    <small class="text-muted">Level 1–5 institute drill-down &amp; visitor insights</small>
                </div>

                <!-- Quick Date Filter -->
                <div class="d-flex flex-wrap align-items-center gap-2 bg-white p-2 rounded-3 shadow-sm">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-primary active" data-range="all">All Time</button>
                        <button type="button" class="btn btn-outline-primary" data-range="today">Today</button>
                        <button type="button" class="btn btn-outline-primary" data-range="7d">7 Days</button>
                        <button type="button" class="btn btn-outline-primary" data-range="30d">30 Days</button>
                        <button type="button" class="btn btn-outline-primary" data-range="month">This Month</button>
                    </div>
                    <input type="date" id="dateFrom" class="form-control form-control-sm" style="width: 138px;" title="From Date">
                    <span class="text-muted small">to</span>
                    <input type="date" id="dateTo" class="form-control form-control-sm" style="width: 138px;" title="To Date">
                    <button type="button" id="applyDateBtn" class="btn btn-primary btn-sm">
                        <i class="fas fa-filter me-1"></i> Apply
                    </button>
                </div>
            </div>

            <!-- Breadcrumb Navigation -->
            <nav aria-label="breadcrumb" id="breadcrumbWrap" class="mb-3 d-none">
                <div class="bg-white px-3 py-2 rounded-3 shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <ol class="breadcrumb mb-0" id="breadcrumbList"></ol>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="backToOverviewBtn">
                        <i class="fas fa-arrow-left me-1"></i> Back to Overview
                    </button>
                </div>
            </nav>

            <!-- Error Banner -->
            <div id="errorAlert" class="alert alert-danger d-none"></div>

            <!-- Dynamic Content Container -->
            <div id="analysisContent">
                <div class="loading-box bg-white rounded-3 shadow-sm">
                    <div class="text-center text-muted">
                        <div class="spinner-border text-primary mb-2" role="status"></div>
                        <div>Loading analysis data...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(() => {
    const state = {
        officeId: null,
        scope: 'subtree',
        dateFrom: '',
        dateTo: '',
        childPage: 1,
        childSearch: '',
        activeTab: 'sections',
    };

    const contentEl = document.getElementById('analysisContent');
    const errorEl = document.getElementById('errorAlert');
    const breadcrumbWrap = document.getElementById('breadcrumbWrap');
    const breadcrumbList = document.getElementById('breadcrumbList');
    const dateFromEl = document.getElementById('dateFrom');
    const dateToEl = document.getElementById('dateTo');

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fmtNum(n) {
        return Number(n || 0).toLocaleString();
    }

    function pct(part, total) {
        if (!total || total <= 0) return 0;
        return Math.round((part / total) * 100);
    }

    function levelBadgeClass(level) {
        const m = String(level || '').match(/(\d+)/);
        return m ? 'lvl-' + m[1] : 'lvl-5';
    }

    function showError(msg) {
        errorEl.textContent = msg;
        errorEl.classList.remove('d-none');
    }

    function clearError() {
        errorEl.classList.add('d-none');
        errorEl.textContent = '';
    }

    function showLoading() {
        contentEl.innerHTML = `
            <div class="loading-box bg-white rounded-3 shadow-sm">
                <div class="text-center text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <div>Loading data...</div>
                </div>
            </div>
        `;
    }

    function renderKpiCards(stats, subtitle = '') {
        const compPct = pct(stats.completed, stats.total);
        return `
            <div class="row g-3 mb-4">
                <div class="col-6 col-xl-3">
                    <div class="card kpi-card h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="kpi-icon bg-primary-subtle text-primary"><i class="fas fa-users"></i></div>
                            <div>
                                <div class="text-muted small">Total Visitors</div>
                                <div class="h4 fw-bold mb-0">${fmtNum(stats.total)}</div>
                                ${subtitle ? `<div class="text-muted" style="font-size:.7rem;">${escapeHtml(subtitle)}</div>` : ''}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card kpi-card h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="kpi-icon bg-warning-subtle text-warning"><i class="fas fa-clock"></i></div>
                            <div>
                                <div class="text-muted small">Pending</div>
                                <div class="h4 fw-bold mb-0 text-warning-emphasis">${fmtNum(stats.pending)}</div>
                                <div class="text-muted" style="font-size:.7rem;">${pct(stats.pending, stats.total)}% of total</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card kpi-card h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="kpi-icon bg-info-subtle text-info"><i class="fas fa-spinner"></i></div>
                            <div>
                                <div class="text-muted small">Ongoing</div>
                                <div class="h4 fw-bold mb-0 text-info-emphasis">${fmtNum(stats.ongoing)}</div>
                                <div class="text-muted" style="font-size:.7rem;">${pct(stats.ongoing, stats.total)}% of total</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl-3">
                    <div class="card kpi-card h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="kpi-icon bg-success-subtle text-success"><i class="fas fa-check-circle"></i></div>
                            <div class="flex-grow-1">
                                <div class="text-muted small">Completed</div>
                                <div class="h4 fw-bold mb-0 text-success">${fmtNum(stats.completed)}</div>
                                <div class="share-bar mt-1"><span class="bg-success" style="width:${compPct}%;"></span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    function updateUrl(push = true) {
        const params = new URLSearchParams();
        if (state.officeId) params.set('office_id', state.officeId);
        if (state.dateFrom) params.set('date_from', state.dateFrom);
        if (state.dateTo) params.set('date_to', state.dateTo);
        if (state.officeId && state.scope === 'direct') params.set('scope', 'direct');
        const qs = params.toString();
        const url = window.location.pathname + (qs ? '?' + qs : '');
        if (push) history.pushState({ ...state }, '', url);
    }

    async function loadOverview(pushUrl = true) {
        state.officeId = null;
        state.childPage = 1;
        state.childSearch = '';
        if (pushUrl) updateUrl(true);

        breadcrumbWrap.classList.add('d-none');
        clearError();
        showLoading();

        try {
            const params = new URLSearchParams({ action: 'overview' });
            if (state.dateFrom) params.set('date_from', state.dateFrom);
            if (state.dateTo) params.set('date_to', state.dateTo);

            const res = await fetch('api.php?' + params.toString());
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Failed to load overview');

            renderOverview(data);
        } catch (err) {
            showError(err.message);
            contentEl.innerHTML = '';
        }
    }

    function renderOverview(data) {
        const rangeLabel = (data.date_from || data.date_to)
            ? `${data.date_from || 'Start'} → ${data.date_to || 'Today'}`
            : 'All recorded visits';

        const top10Rows = data.top10.length ? data.top10.map((item, idx) => {
            const rank = idx + 1;
            const rankCls = rank <= 3 ? `rank-${rank}` : 'rank-other';
            const compPct = pct(item.completed, item.total);
            return `
                <tr class="clickable-row" data-office-id="${escapeHtml(item.id)}">
                    <td class="text-center"><span class="rank-badge ${rankCls}">${rank}</span></td>
                    <td>
                        <div class="fw-semibold text-dark">${escapeHtml(item.office_name)}</div>
                        ${item.parent_name ? `<small class="text-muted"><i class="fas fa-level-up-alt fa-rotate-90 me-1"></i>${escapeHtml(item.parent_name)}</small>` : ''}
                    </td>
                    <td><span class="level-badge ${levelBadgeClass(item.office_level)}">${escapeHtml(item.office_level)}</span></td>
                    <td class="text-end fw-bold text-primary">${fmtNum(item.total)}</td>
                    <td class="text-end text-warning-emphasis">${fmtNum(item.pending)}</td>
                    <td class="text-end text-info-emphasis">${fmtNum(item.ongoing)}</td>
                    <td class="text-end text-success">${fmtNum(item.completed)}</td>
                    <td style="width: 120px;">
                        <div class="d-flex align-items-center gap-2">
                            <div class="share-bar flex-grow-1"><span class="bg-success" style="width:${compPct}%;"></span></div>
                            <small class="text-muted">${compPct}%</small>
                        </div>
                    </td>
                </tr>
            `;
        }).join('') : `<tr><td colspan="8" class="text-center text-muted py-4">No visits found for the selected date range.</td></tr>`;

        const l1Cards = data.level1.length ? data.level1.map(item => `
            <div class="col-12 col-md-6 col-xl-4">
                <div class="institute-card p-3 h-100 d-flex flex-column" data-office-id="${escapeHtml(item.id)}">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <span class="level-badge lvl-1">${escapeHtml(item.office_level)}</span>
                        <span class="badge bg-light text-dark border">
                            <i class="fas fa-sitemap me-1 text-primary"></i>${fmtNum(item.child_count)} child
                        </span>
                    </div>
                    <h6 class="fw-semibold text-dark mb-3 flex-grow-1">${escapeHtml(item.office_name)}</h6>
                    <div class="d-flex justify-content-between align-items-center border-top pt-2">
                        <div>
                            <div class="fw-bold text-primary fs-5 mb-0">${fmtNum(item.subtree.total)}</div>
                            <div class="text-muted" style="font-size: 0.7rem;">Total (incl. children)</div>
                        </div>
                        <div class="d-flex gap-1 flex-wrap justify-content-end">
                            <span class="mini-stat bg-warning-subtle text-warning-emphasis" title="Pending">P: ${fmtNum(item.subtree.pending)}</span>
                            <span class="mini-stat bg-info-subtle text-info-emphasis" title="Ongoing">O: ${fmtNum(item.subtree.ongoing)}</span>
                            <span class="mini-stat bg-success-subtle text-success" title="Completed">C: ${fmtNum(item.subtree.completed)}</span>
                        </div>
                    </div>
                </div>
            </div>
        `).join('') : `<div class="col-12 text-muted text-center py-4">No Level 1 institutes found.</div>`;

        contentEl.innerHTML = `
            ${renderKpiCards(data.summary, rangeLabel)}

            <!-- Top 10 Institutes -->
            <div class="card mb-4">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-trophy text-warning me-2"></i> Top 10 Institutes by Visitors
                    </h6>
                    <small class="text-muted">Click any row to inspect details</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 55px;">#</th>
                                    <th>Institute</th>
                                    <th style="width: 95px;">Level</th>
                                    <th class="text-end" style="width: 85px;">Total</th>
                                    <th class="text-end" style="width: 85px;">Pending</th>
                                    <th class="text-end" style="width: 85px;">Ongoing</th>
                                    <th class="text-end" style="width: 95px;">Completed</th>
                                    <th style="width: 120px;">Completion</th>
                                </tr>
                            </thead>
                            <tbody>${top10Rows}</tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Level 1 Institutes -->
            <div class="card mb-4">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-building text-primary me-2"></i> Level 1 Institutes (${data.level1.length})
                    </h6>
                    <small class="text-muted">Click an institute to drill down up to Level 5</small>
                </div>
                <div class="card-body">
                    <div class="row g-3">${l1Cards}</div>
                </div>
            </div>
        `;

        bindOfficeClicks();
    }

    async function loadInstitute(officeId, pushUrl = true) {
        state.officeId = String(officeId);
        if (pushUrl) updateUrl(true);

        clearError();
        showLoading();

        try {
            const params = new URLSearchParams({
                action: 'institute',
                office_id: state.officeId,
                scope: state.scope,
                child_page: String(state.childPage),
            });
            if (state.dateFrom) params.set('date_from', state.dateFrom);
            if (state.dateTo) params.set('date_to', state.dateTo);
            if (state.childSearch) params.set('child_search', state.childSearch);

            const res = await fetch('api.php?' + params.toString());
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Failed to load institute data');

            renderBreadcrumb(data.breadcrumb);
            renderInstitute(data);
        } catch (err) {
            showError(err.message);
            contentEl.innerHTML = '';
        }
    }

    function renderBreadcrumb(trail) {
        breadcrumbWrap.classList.remove('d-none');
        let html = `<li class="breadcrumb-item"><a data-nav-overview="1"><i class="fas fa-home me-1"></i>Overview</a></li>`;
        trail.forEach((node, idx) => {
            const isLast = idx === trail.length - 1;
            if (isLast) {
                html += `<li class="breadcrumb-item active" aria-current="page">${escapeHtml(node.office_name)} <span class="level-badge ${levelBadgeClass(node.office_level)} ms-1">${escapeHtml(node.office_level)}</span></li>`;
            } else {
                html += `<li class="breadcrumb-item"><a data-office-id="${escapeHtml(node.id)}">${escapeHtml(node.office_name)}</a></li>`;
            }
        });
        breadcrumbList.innerHTML = html;

        breadcrumbList.querySelectorAll('[data-nav-overview]').forEach(el => {
            el.addEventListener('click', () => loadOverview(true));
        });
        breadcrumbList.querySelectorAll('[data-office-id]').forEach(el => {
            el.addEventListener('click', () => {
                state.childPage = 1;
                state.childSearch = '';
                loadInstitute(el.getAttribute('data-office-id'), true);
            });
        });
    }

    function renderBreakdownTable(items, labelHeader, getLabel, extraColHeader, getExtraCol, totalSum) {
        if (!items.length) {
            return `<div class="text-center text-muted py-4">No records found for this institute.</div>`;
        }
        const rows = items.map(item => {
            const share = pct(item.total, totalSum);
            return `
                <tr>
                    <td class="fw-medium text-dark">${escapeHtml(getLabel(item))}</td>
                    ${extraColHeader ? `<td class="text-muted small">${escapeHtml(getExtraCol(item))}</td>` : ''}
                    <td class="text-end fw-bold text-primary">${fmtNum(item.total)}</td>
                    <td class="text-end text-warning-emphasis">${fmtNum(item.pending)}</td>
                    <td class="text-end text-info-emphasis">${fmtNum(item.ongoing)}</td>
                    <td class="text-end text-success">${fmtNum(item.completed)}</td>
                    <td style="width: 140px;">
                        <div class="d-flex align-items-center gap-2">
                            <div class="share-bar flex-grow-1"><span class="bg-primary" style="width:${share}%;"></span></div>
                            <small class="text-muted" style="width:32px; text-align:right;">${share}%</small>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        return `
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>${escapeHtml(labelHeader)}</th>
                            ${extraColHeader ? `<th>${escapeHtml(extraColHeader)}</th>` : ''}
                            <th class="text-end" style="width:80px;">Total</th>
                            <th class="text-end" style="width:85px;">Pending</th>
                            <th class="text-end" style="width:85px;">Ongoing</th>
                            <th class="text-end" style="width:95px;">Completed</th>
                            <th style="width:140px;">Share</th>
                        </tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>
        `;
    }

    function renderInstitute(data) {
        const { office, stats, direct_stats, sections, reasons, officers, children } = data;
        const showScopeToggle = office.has_subtree;

        const childRows = children.items.length ? children.items.map(c => `
            <tr class="clickable-row" data-office-id="${escapeHtml(c.id)}">
                <td>
                    <div class="fw-semibold text-dark">${escapeHtml(c.office_name)}</div>
                </td>
                <td><span class="level-badge ${levelBadgeClass(c.office_level)}">${escapeHtml(c.office_level)}</span></td>
                <td class="text-center">
                    ${c.child_count > 0
                        ? `<span class="badge bg-primary-subtle text-primary">${fmtNum(c.child_count)}</span>`
                        : `<span class="text-muted small">-</span>`}
                </td>
                <td class="text-end fw-bold text-primary">${fmtNum(c.total)}</td>
                <td class="text-end text-warning-emphasis">${fmtNum(c.pending)}</td>
                <td class="text-end text-info-emphasis">${fmtNum(c.ongoing)}</td>
                <td class="text-end text-success">${fmtNum(c.completed)}</td>
                <td class="text-end">
                    <span class="btn btn-sm btn-outline-primary py-0 px-2">View <i class="fas fa-chevron-right ms-1" style="font-size:.7rem;"></i></span>
                </td>
            </tr>
        `).join('') : `<tr><td colspan="8" class="text-center text-muted py-4">No child institutes found.</td></tr>`;

        // Pagination for child institutes
        let childPagination = '';
        if (children.total_pages > 1) {
            const p = children.page;
            const tp = children.total_pages;
            const start = Math.max(1, p - 2);
            const end = Math.min(tp, p + 2);
            let btns = `
                <li class="page-item ${p <= 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-child-page="${p - 1}">Prev</a>
                </li>
            `;
            for (let i = start; i <= end; i++) {
                btns += `
                    <li class="page-item ${i === p ? 'active' : ''}">
                        <a class="page-link" href="#" data-child-page="${i}">${i}</a>
                    </li>
                `;
            }
            btns += `
                <li class="page-item ${p >= tp ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-child-page="${p + 1}">Next</a>
                </li>
            `;
            childPagination = `<nav class="mt-3"><ul class="pagination pagination-sm justify-content-center mb-0">${btns}</ul></nav>`;
        }

        const secHtml = renderBreakdownTable(
            sections,
            'Section',
            i => i.section_name,
            (data.scope === 'subtree' && office.has_subtree) ? 'Institute' : null,
            i => i.office_name || '-',
            stats.total
        );
        const reasHtml = renderBreakdownTable(
            reasons,
            'Visit Reason',
            i => i.reason,
            null,
            null,
            stats.total
        );
        const offHtml = renderBreakdownTable(
            officers,
            'Subject Officer',
            i => i.officer_name,
            'Section',
            i => i.section_name || '-',
            stats.total
        );

        const scopeSubtitle = showScopeToggle
            ? (state.scope === 'subtree'
                ? `Includes ${fmtNum(office.subtree_count)} sub-institute(s) (Direct: ${fmtNum(direct_stats.total)})`
                : 'Direct visits to this institute only')
            : 'Direct visits to this institute';

        contentEl.innerHTML = `
            <!-- Institute Header -->
            <div class="card mb-4">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <span class="level-badge ${levelBadgeClass(office.office_level)} mb-2 d-inline-block">${escapeHtml(office.office_level)}</span>
                        <h4 class="fw-bold text-dark mb-1">${escapeHtml(office.office_name)}</h4>
                        <div class="text-muted small">${escapeHtml(scopeSubtitle)}</div>
                    </div>
                    ${showScopeToggle ? `
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-primary ${state.scope === 'subtree' ? 'active' : ''}" data-scope="subtree">
                                <i class="fas fa-sitemap me-1"></i> Incl. Child Institutes
                            </button>
                            <button type="button" class="btn btn-outline-primary ${state.scope === 'direct' ? 'active' : ''}" data-scope="direct">
                                <i class="fas fa-building me-1"></i> Direct Only
                            </button>
                        </div>
                    ` : ''}
                </div>
            </div>

            ${renderKpiCards(stats, scopeSubtitle)}

            <!-- Breakdowns Tabs -->
            <div class="card mb-4">
                <div class="card-header bg-white border-0 pt-3 pb-2">
                    <ul class="nav nav-pills gap-1" id="breakdownTabs">
                        <li class="nav-item">
                            <button class="nav-link ${state.activeTab === 'sections' ? 'active' : ''}" data-tab="sections">
                                <i class="fas fa-layer-group me-1"></i> Sections (${sections.length})
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link ${state.activeTab === 'reasons' ? 'active' : ''}" data-tab="reasons">
                                <i class="fas fa-clipboard-list me-1"></i> Visit Reasons (${reasons.length})
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link ${state.activeTab === 'officers' ? 'active' : ''}" data-tab="officers">
                                <i class="fas fa-user-tie me-1"></i> Subject Officers (${officers.length})
                            </button>
                        </li>
                    </ul>
                </div>
                <div class="card-body p-0">
                    <div id="tab-sections" class="${state.activeTab === 'sections' ? '' : 'd-none'}">${secHtml}</div>
                    <div id="tab-reasons" class="${state.activeTab === 'reasons' ? '' : 'd-none'}">${reasHtml}</div>
                    <div id="tab-officers" class="${state.activeTab === 'officers' ? '' : 'd-none'}">${offHtml}</div>
                </div>
            </div>

            <!-- Child Institutes -->
            <div class="card mb-4">
                <div class="card-header bg-white border-0 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-sitemap text-primary me-2"></i> Child Institutes (${fmtNum(children.total)})
                    </h6>
                    ${children.total > 0 || state.childSearch ? `
                        <form id="childSearchForm" class="d-flex gap-2">
                            <input type="text" id="childSearchInput" class="form-control form-control-sm" placeholder="Search child institute..." value="${escapeHtml(state.childSearch)}" style="width: 220px;">
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i></button>
                            ${state.childSearch ? `<button type="button" id="childSearchClear" class="btn btn-sm btn-outline-secondary">Clear</button>` : ''}
                        </form>
                    ` : ''}
                </div>
                <div class="card-body p-0">
                    ${children.total > 0 || state.childSearch ? `
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Child Institute</th>
                                        <th style="width: 95px;">Level</th>
                                        <th class="text-center" style="width: 90px;">Sub-items</th>
                                        <th class="text-end" style="width: 80px;">Total</th>
                                        <th class="text-end" style="width: 85px;">Pending</th>
                                        <th class="text-end" style="width: 85px;">Ongoing</th>
                                        <th class="text-end" style="width: 95px;">Completed</th>
                                        <th class="text-end" style="width: 95px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>${childRows}</tbody>
                            </table>
                        </div>
                        <div class="pb-3">${childPagination}</div>
                    ` : `<div class="text-center text-muted py-4"><i class="fas fa-info-circle me-1"></i> This institute has no child institutes (leaf level).</div>`}
                </div>
            </div>
        `;

        // Bind scope buttons
        contentEl.querySelectorAll('[data-scope]').forEach(btn => {
            btn.addEventListener('click', () => {
                state.scope = btn.getAttribute('data-scope');
                loadInstitute(state.officeId, true);
            });
        });

        // Bind breakdown tabs
        contentEl.querySelectorAll('#breakdownTabs [data-tab]').forEach(btn => {
            btn.addEventListener('click', () => {
                state.activeTab = btn.getAttribute('data-tab');
                contentEl.querySelectorAll('#breakdownTabs [data-tab]').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                ['sections', 'reasons', 'officers'].forEach(t => {
                    document.getElementById('tab-' + t).classList.toggle('d-none', t !== state.activeTab);
                });
            });
        });

        // Bind child pagination
        contentEl.querySelectorAll('[data-child-page]').forEach(a => {
            a.addEventListener('click', (e) => {
                e.preventDefault();
                const page = parseInt(a.getAttribute('data-child-page'), 10);
                if (!isNaN(page) && page >= 1 && page <= children.total_pages) {
                    state.childPage = page;
                    loadInstitute(state.officeId, false);
                }
            });
        });

        // Bind child search
        const childSearchForm = document.getElementById('childSearchForm');
        if (childSearchForm) {
            childSearchForm.addEventListener('submit', (e) => {
                e.preventDefault();
                state.childSearch = document.getElementById('childSearchInput').value.trim();
                state.childPage = 1;
                loadInstitute(state.officeId, false);
            });
        }
        const clearBtn = document.getElementById('childSearchClear');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                state.childSearch = '';
                state.childPage = 1;
                loadInstitute(state.officeId, false);
            });
        }

        bindOfficeClicks();
    }

    function bindOfficeClicks() {
        contentEl.querySelectorAll('[data-office-id]').forEach(el => {
            el.addEventListener('click', () => {
                state.childPage = 1;
                state.childSearch = '';
                loadInstitute(el.getAttribute('data-office-id'), true);
            });
        });
    }

    function refreshCurrentView(pushUrl = true) {
        if (state.officeId) {
            loadInstitute(state.officeId, pushUrl);
        } else {
            loadOverview(pushUrl);
        }
    }

    // Back to Overview
    document.getElementById('backToOverviewBtn').addEventListener('click', () => loadOverview(true));

    // Quick Date Range Buttons
    document.querySelectorAll('[data-range]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-range]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const range = btn.getAttribute('data-range');
            const today = new Date();
            const fmt = d => d.toISOString().slice(0, 10);

            if (range === 'all') {
                state.dateFrom = '';
                state.dateTo = '';
            } else if (range === 'today') {
                state.dateFrom = fmt(today);
                state.dateTo = fmt(today);
            } else if (range === '7d') {
                const start = new Date(today);
                start.setDate(today.getDate() - 6);
                state.dateFrom = fmt(start);
                state.dateTo = fmt(today);
            } else if (range === '30d') {
                const start = new Date(today);
                start.setDate(today.getDate() - 29);
                state.dateFrom = fmt(start);
                state.dateTo = fmt(today);
            } else if (range === 'month') {
                const start = new Date(today.getFullYear(), today.getMonth(), 1);
                state.dateFrom = fmt(start);
                state.dateTo = fmt(today);
            }
            dateFromEl.value = state.dateFrom;
            dateToEl.value = state.dateTo;
            state.childPage = 1;
            refreshCurrentView(true);
        });
    });

    // Apply Custom Dates
    document.getElementById('applyDateBtn').addEventListener('click', () => {
        document.querySelectorAll('[data-range]').forEach(b => b.classList.remove('active'));
        state.dateFrom = dateFromEl.value;
        state.dateTo = dateToEl.value;
        state.childPage = 1;
        refreshCurrentView(true);
    });

    // Browser Back/Forward support
    window.addEventListener('popstate', () => {
        readInitialParams();
        refreshCurrentView(false);
    });

    function readInitialParams() {
        const params = new URLSearchParams(window.location.search);
        state.officeId = params.get('office_id') || null;
        state.dateFrom = params.get('date_from') || '';
        state.dateTo = params.get('date_to') || '';
        state.scope = params.get('scope') === 'direct' ? 'direct' : 'subtree';
        dateFromEl.value = state.dateFrom;
        dateToEl.value = state.dateTo;
    }

    // Boot
    readInitialParams();
    refreshCurrentView(false);
})();
</script>
</body>
</html>
