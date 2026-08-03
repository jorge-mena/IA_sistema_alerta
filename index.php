<?php
/**
 * Dashboard de Indicadores - PagAlumnosP
 * Pantalla principal con indicadores, gráficos y filtros dinámicos
 */
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<!-- Dashboard Filters -->
<div class="dashboard-filters">
    <div class="filter-group">
        <label for="dash-periodo">Periodo</label>
        <select id="dash-periodo" onchange="loadDashboard()">
            <option value="2026-1">2026-1</option>
        </select>
    </div>
    <div class="filter-group">
        <label for="dash-grupo">Grupo</label>
        <select id="dash-grupo" onchange="loadDashboard()">
            <option value="">Todos los grupos</option>
        </select>
    </div>
    <button class="btn btn-ghost btn-sm" onclick="loadDashboard()" style="align-self:flex-end;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
        Actualizar
    </button>
    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/admin/carga_estudiantes_ia.php" style="align-self:flex-end;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Cargar Excel IA
    </a>
</div>

<!-- Stats Grid - Indicadores Principales -->
<div class="stats-grid stats-grid-5">
    <div class="stat-card" id="stat-total">
        <div class="stat-header">
            <span class="stat-label">Estudiantes Registrados</span>
            <div class="stat-icon" style="background: var(--primary-50); color: var(--primary-600);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
            </div>
        </div>
        <div class="stat-value" id="val-total">—</div>
        <div class="stat-desc">Alumnos activos</div>
    </div>

    <div class="stat-card" id="stat-riesgo-alto">
        <div class="stat-header">
            <span class="stat-label">Riesgo Alto</span>
            <div class="stat-icon" style="background: #fef3c7; color: #d97706;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                    <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
            </div>
        </div>
        <div class="stat-value" id="val-riesgo-alto" style="color: #d97706;">—</div>
        <div class="stat-desc">Requieren atención</div>
    </div>

    <div class="stat-card" id="stat-riesgo-critico">
        <div class="stat-header">
            <span class="stat-label">Riesgo Crítico</span>
            <div class="stat-icon" style="background: var(--danger-bg); color: var(--danger);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/>
                    <line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
            </div>
        </div>
        <div class="stat-value" id="val-riesgo-critico" style="color: var(--danger);">—</div>
        <div class="stat-desc">Intervención urgente</div>
    </div>

    <div class="stat-card" id="stat-asistencia">
        <div class="stat-header">
            <span class="stat-label">Asistencia Promedio</span>
            <div class="stat-icon" style="background: var(--success-bg); color: var(--success);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
            </div>
        </div>
        <div class="stat-value" id="val-asistencia" style="color: var(--success);">—</div>
        <div class="stat-desc">Porcentaje general</div>
    </div>

    <div class="stat-card" id="stat-alertas">
        <div class="stat-header">
            <span class="stat-label">Alertas Pendientes</span>
            <div class="stat-icon" style="background: var(--info-bg); color: var(--info);">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
            </div>
        </div>
        <div class="stat-value" id="val-alertas" style="color: var(--info);">—</div>
        <div class="stat-desc">Por atender</div>
    </div>
</div>

<div class="card" id="ia-batch-card" style="display:none; margin-bottom: 1rem;">
    <div class="card-body" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem;">
        <div>
            <h3 class="chart-title" style="margin-bottom:0.35rem;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M12 2v20M2 12h20"/></svg>
                Último lote IA
            </h3>
            <div class="stat-desc" id="ia-batch-meta">Sin archivo procesado todavía.</div>
        </div>
        <div style="text-align:right;">
            <div class="stat-value" id="val-ia-alto" style="color: var(--risk-high);">—</div>
            <div class="stat-desc">Alumnos en riesgo alto</div>
        </div>
        <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/admin/expedientes.php">
            Ver expedientes
        </a>
    </div>
</div>

<!-- Charts Row -->
<div class="dashboard-charts-row">
    <!-- Gráfico: Distribución de niveles de riesgo -->
    <div class="card chart-card">
        <div class="card-body">
            <h3 class="chart-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
                Distribución de Niveles de Riesgo
            </h3>
            <div class="chart-container chart-container-sm">
                <canvas id="chart-riesgo"></canvas>
            </div>
            <div id="riesgo-legend" class="chart-legend"></div>
        </div>
    </div>

    <!-- Gráfico: Evolución del rendimiento académico -->
    <div class="card chart-card">
        <div class="card-body">
            <h3 class="chart-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                Evolución del Rendimiento Académico
            </h3>
            <div class="chart-container">
                <canvas id="chart-rendimiento"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Bottom Row -->
<div class="dashboard-bottom-row">
    <!-- Tabla: Materias con mayor reprobación -->
    <div class="card">
        <div class="card-body">
            <h3 class="chart-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                Materias con Mayor Reprobación
            </h3>
            <div class="table-wrapper" style="margin-top: 1rem;">
                <table>
                    <thead>
                        <tr>
                            <th>Materia</th>
                            <th>Alumnos</th>
                            <th>Promedio</th>
                            <th>Reprobados</th>
                            <th>% Reprob.</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-reprobacion">
                        <tr><td colspan="5" class="text-center" style="padding:2rem;color:var(--gray-400);">Cargando...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Alumnos en riesgo recientes -->
    <div class="card">
        <div class="card-body">
            <h3 class="chart-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                Alumnos en Riesgo Recientes
            </h3>
            <div id="risk-students-list" style="color: var(--gray-500); font-size: 0.85rem; margin-top: 1rem;">Cargando...</div>
        </div>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<script>
const API_DASH = '<?= BASE_URL ?>/api/api_dashboard.php';
const API_EXP = '<?= BASE_URL ?>/api/api_expedientes.php';
let chartRiesgo = null;
let chartRendimiento = null;

document.addEventListener('DOMContentLoaded', () => {
    loadDashboard();
    renderIaBatchSummary();
});

window.addEventListener('sat:ia-results-updated', () => {
    renderIaBatchSummary();
});

async function loadDashboard() {
    const periodo = document.getElementById('dash-periodo').value;
    const grupoId = document.getElementById('dash-grupo').value;

    let url = `${API_DASH}?periodo=${encodeURIComponent(periodo)}`;
    if (grupoId) url += `&grupo_id=${grupoId}`;

    try {
        const result = await apiRequest(url);
        const d = result.data;
        const f = result.filtros;

        // ── Actualizar filtros (solo la primera vez) ──
        const periodoSelect = document.getElementById('dash-periodo');
        if (periodoSelect.options.length <= 1 && f.periodos.length > 0) {
            periodoSelect.innerHTML = f.periodos.map(p =>
                `<option value="${p}" ${p === f.periodo_actual ? 'selected' : ''}>${escapeHtml(p)}</option>`
            ).join('');
        }

        const grupoSelect = document.getElementById('dash-grupo');
        if (grupoSelect.options.length <= 1 && f.grupos.length > 0) {
            grupoSelect.innerHTML = '<option value="">Todos los grupos</option>';
            f.grupos.forEach(g => {
                grupoSelect.innerHTML += `<option value="${g.id}" ${g.id == f.grupo_actual ? 'selected' : ''}>${g.carrera_clave} ${g.semestre}° "${g.nombre}" (${g.turno})</option>`;
            });
        }

        // ── Stat Cards ──
        animateValue('val-total', d.total_estudiantes);
        animateValue('val-riesgo-alto', d.riesgo.alto);
        animateValue('val-riesgo-critico', d.riesgo.critico);
        document.getElementById('val-asistencia').textContent = d.promedio_asistencia + '%';
        animateValue('val-alertas', d.alertas_pendientes);

        // ── Gráfico de Riesgo (Donut) ──
        renderRiesgoChart(d.riesgo);

        // ── Gráfico de Rendimiento (Líneas) ──
        renderRendimientoChart(d.evolucion_rendimiento);

        // ── Tabla de Reprobación ──
        renderReprobacion(d.materias_reprobacion);
        renderIaBatchSummary();

    } catch(e) {
        console.error('Error loading dashboard:', e);
        showToast('Error al cargar el dashboard', 'error');
    }

    // Cargar alumnos en riesgo recientes (separado)
    loadRiskStudents();
}

function renderIaBatchSummary() {
    const summary = window.SATIA ? window.SATIA.getIaBatchSummary() : { total: 0, alto: 0, savedAt: null, sourceFile: null };
    const card = document.getElementById('ia-batch-card');
    const altoValue = document.getElementById('val-ia-alto');
    const meta = document.getElementById('ia-batch-meta');

    if (!card || !altoValue || !meta) return;

    if (summary.total === 0) {
        card.style.display = 'none';
        return;
    }

    card.style.display = 'block';
    altoValue.textContent = summary.alto;
    const source = summary.sourceFile ? `Archivo: ${summary.sourceFile}` : 'Archivo cargado desde el microservicio IA';
    meta.textContent = `${source} · ${summary.total} registros · ${window.SATIA.formatIaSavedAt(summary.savedAt)}`;
}

function animateValue(elementId, endValue) {
    const el = document.getElementById(elementId);
    const duration = 600;
    const start = performance.now();
    const startVal = parseInt(el.textContent) || 0;

    function update(currentTime) {
        const elapsed = currentTime - start;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3); // easeOutCubic
        el.textContent = Math.round(startVal + (endValue - startVal) * eased);
        if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
}

function renderRiesgoChart(riesgo) {
    const ctx = document.getElementById('chart-riesgo').getContext('2d');

    if (chartRiesgo) chartRiesgo.destroy();

    const labels = ['Crítico', 'Alto', 'Medio', 'Bajo', 'Sin datos'];
    const data = [riesgo.critico, riesgo.alto, riesgo.medio, riesgo.bajo, riesgo.sin_datos];
    const colors = ['#ef4444', '#f59e0b', '#3b82f6', '#22c55e', '#9ca3af'];
    const total = data.reduce((a, b) => a + b, 0);

    chartRiesgo = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors,
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverBorderWidth: 3,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1a1a2e',
                    titleFont: { size: 13, weight: '600' },
                    bodyFont: { size: 12 },
                    padding: 12,
                    cornerRadius: 8,
                    callbacks: {
                        label: (ctx) => {
                            const pct = total > 0 ? ((ctx.raw / total) * 100).toFixed(1) : 0;
                            return ` ${ctx.label}: ${ctx.raw} (${pct}%)`;
                        }
                    }
                }
            }
        }
    });

    // Custom legend
    const legendEl = document.getElementById('riesgo-legend');
    legendEl.innerHTML = labels.map((label, i) => {
        const pct = total > 0 ? ((data[i] / total) * 100).toFixed(0) : 0;
        return `
            <div class="legend-item">
                <span class="legend-dot" style="background:${colors[i]};"></span>
                <span class="legend-label">${label}</span>
                <span class="legend-value">${data[i]} <small>(${pct}%)</small></span>
            </div>`;
    }).join('');
}

function renderRendimientoChart(evolucion) {
    const ctx = document.getElementById('chart-rendimiento').getContext('2d');

    if (chartRendimiento) chartRendimiento.destroy();

    const labels = evolucion.map(e => `Parcial ${e.parcial}`);
    const promedios = evolucion.map(e => parseFloat(e.promedio_general));
    const aprobados = evolucion.map(e => parseInt(e.aprobados));
    const reprobados = evolucion.map(e => parseInt(e.reprobados));

    chartRendimiento = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Promedio General',
                    data: promedios,
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 6,
                    pointBackgroundColor: '#4361ee',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 8,
                    yAxisID: 'y'
                },
                {
                    label: 'Aprobados',
                    data: aprobados,
                    borderColor: '#22c55e',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    borderDash: [5, 5],
                    pointRadius: 4,
                    pointBackgroundColor: '#22c55e',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    yAxisID: 'y1'
                },
                {
                    label: 'Reprobados',
                    data: reprobados,
                    borderColor: '#ef4444',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    borderDash: [5, 5],
                    pointRadius: 4,
                    pointBackgroundColor: '#ef4444',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 16,
                        font: { size: 12 }
                    }
                },
                tooltip: {
                    backgroundColor: '#1a1a2e',
                    titleFont: { size: 13, weight: '600' },
                    bodyFont: { size: 12 },
                    padding: 12,
                    cornerRadius: 8
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    position: 'left',
                    title: { display: true, text: 'Promedio', font: { size: 12 } },
                    min: 0,
                    max: 100,
                    grid: { color: 'rgba(0,0,0,0.05)' },
                    ticks: { font: { size: 11 } }
                },
                y1: {
                    type: 'linear',
                    position: 'right',
                    title: { display: true, text: 'Alumnos', font: { size: 12 } },
                    grid: { drawOnChartArea: false },
                    ticks: { font: { size: 11 }, stepSize: 1 }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 12 } }
                }
            }
        }
    });
}

function renderReprobacion(materias) {
    const tbody = document.getElementById('tabla-reprobacion');

    if (!materias || materias.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center" style="padding:2rem;color:var(--gray-400);">Sin datos de reprobación disponibles</td></tr>';
        return;
    }

    tbody.innerHTML = materias.map((m, i) => {
        const pct = parseFloat(m.pct_reprobacion);
        const barColor = pct >= 50 ? 'var(--danger)' : pct >= 30 ? '#f59e0b' : 'var(--success)';
        return `
            <tr>
                <td>
                    <div style="font-weight:500;color:var(--gray-800);">${escapeHtml(m.materia)}</div>
                    <div style="font-size:0.75rem;color:var(--gray-500);">${escapeHtml(m.clave)}</div>
                </td>
                <td>${m.total_alumnos}</td>
                <td><span style="font-weight:600;color:${parseFloat(m.promedio) < 70 ? 'var(--danger)' : 'var(--gray-800)'};">${m.promedio}</span></td>
                <td style="color:var(--danger);font-weight:600;">${m.reprobados}</td>
                <td>
                    <div style="display:flex;align-items:center;gap:0.5rem;">
                        <div class="progress-bar-mini">
                            <div class="progress-bar-fill" style="width:${Math.min(pct, 100)}%;background:${barColor};"></div>
                        </div>
                        <span style="font-weight:600;font-size:0.8rem;color:${barColor};">${pct}%</span>
                    </div>
                </td>
            </tr>`;
    }).join('');
}

async function loadRiskStudents() {
    try {
        const result = await apiRequest(`${API_EXP}?limit=5`);
        const container = document.getElementById('risk-students-list');

        if (result.data && result.data.length > 0) {
            const riskStudents = result.data.filter(a => a.nivel_riesgo !== 'bajo' && a.nivel_riesgo !== 'sin_datos').slice(0, 6);
            if (riskStudents.length === 0) {
                container.innerHTML = `
                    <div style="text-align:center;padding:1.5rem;color:var(--gray-400);">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="36" height="36" style="margin-bottom:0.5rem;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <p>No hay alumnos en riesgo actualmente</p>
                    </div>`;
            } else {
                container.innerHTML = riskStudents.map(a => {
                    const riskColors = {critico:'#ef4444', alto:'#f59e0b', medio:'#3b82f6'};
                    const riskLabels = {critico:'Crítico', alto:'Alto', medio:'Medio'};
                    const color = riskColors[a.nivel_riesgo] || '#9ca3af';
                    return `
                    <div class="risk-student-item">
                        <div class="risk-student-info">
                            <div class="user-avatar" style="width:32px;height:32px;font-size:0.65rem;flex-shrink:0;">${(a.nombre[0] || '').toUpperCase()}${(a.apellido_paterno[0] || '').toUpperCase()}</div>
                            <div>
                                <div style="font-weight:500;color:var(--gray-800);font-size:0.85rem;">${escapeHtml(a.nombre + ' ' + a.apellido_paterno)}</div>
                                <div style="font-size:0.7rem;color:var(--gray-500);">${escapeHtml(a.matricula)} — Prom: ${a.promedio_general ?? 'N/A'}</div>
                            </div>
                        </div>
                        <span class="risk-badge" style="background:${color}15;color:${color};border:1px solid ${color}30;">${riskLabels[a.nivel_riesgo] || a.nivel_riesgo}</span>
                    </div>`;
                }).join('');
            }
        } else {
            container.innerHTML = '<p style="color:var(--gray-400);text-align:center;padding:1rem;">Sin datos disponibles.</p>';
        }
    } catch(e) {
        document.getElementById('risk-students-list').innerHTML = '<p style="color:var(--danger);text-align:center;">Error al cargar datos.</p>';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
