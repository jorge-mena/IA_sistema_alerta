<?php
/**
 * Alertas Automáticas - PagAlumnosP
 * Gestión de alertas de riesgo estudiantil
 */
$pageTitle = 'Alertas';
require_once __DIR__ . '/../includes/header.php';
Auth::requirePermission('alertas.ver');
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Toolbar -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="filter-bar">
            <select id="filter-estado" onchange="loadAlertas()">
                <option value="">Todos los estados</option>
                <option value="pendiente" selected>🔴 Pendiente</option>
                <option value="en_seguimiento">🟡 En seguimiento</option>
                <option value="atendida">🟢 Atendida</option>
                <option value="cerrada">⚫ Cerrada</option>
            </select>
            <select id="filter-nivel" onchange="loadAlertas()">
                <option value="">Todos los niveles</option>
                <option value="critico">🔴 Crítico</option>
                <option value="alto">🟠 Alto</option>
                <option value="medio">🟡 Medio</option>
            </select>
        </div>
    </div>
    <div class="toolbar-right">
        <?php if (Auth::hasPermission('alertas.generar')): ?>
        <button class="btn btn-primary" id="generate-btn" onclick="generarAlertas()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            Generar Alertas
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Stats Summary -->
<div id="alertas-stats" class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 1.25rem;"></div>

<!-- Alerts Table -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Alumno</th>
                        <th>Nivel</th>
                        <th>Motivo</th>
                        <th>Estado</th>
                        <th>Tutor</th>
                        <th>Fecha</th>
                        <th style="text-align:right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="alertas-tbody">
                    <tr><td colspan="7" class="text-center" style="padding:2rem;color:var(--gray-500);">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Cambiar Estado -->
<div id="estado-modal" class="modal-overlay">
    <div class="modal" style="max-width:500px;">
        <div class="modal-header">
            <h3 class="modal-title">Gestionar Alerta</h3>
            <button class="modal-close" onclick="closeModal('estado-modal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="alerta-id">
            <div id="alerta-info" style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--border-radius);padding:1rem;margin-bottom:1rem;"></div>
            <div class="form-group no-icon">
                <label for="alerta-estado">Nuevo Estado *</label>
                <select id="alerta-estado" style="width:100%;padding:0.625rem 0.875rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.875rem;color:var(--gray-700);">
                    <option value="pendiente">Pendiente</option>
                    <option value="en_seguimiento">En seguimiento</option>
                    <option value="atendida">Atendida</option>
                    <option value="cerrada">Cerrada</option>
                </select>
            </div>
            <div class="form-group no-icon">
                <label for="alerta-notas">Notas / Observaciones</label>
                <textarea id="alerta-notas" rows="3" placeholder="Notas sobre la atención o cierre de esta alerta..." style="width:100%;padding:0.625rem 0.875rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.85rem;color:var(--gray-700);resize:vertical;font-family:inherit;"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('estado-modal')">Cancelar</button>
            <button class="btn btn-primary" id="save-estado-btn" onclick="saveEstado()">Guardar</button>
        </div>
    </div>
</div>

<script>
const API_ALERTAS = '<?= BASE_URL ?>/api/api_alertas.php';
let alertasData = [];

const nivelConfig = {
    medio:   { label: 'Medio',   class: 'badge-risk-medium', icon: '🟡' },
    alto:    { label: 'Alto',    class: 'badge-risk-high',   icon: '🟠' },
    critico: { label: 'Crítico', class: 'badge-risk-critical', icon: '🔴' }
};

const estadoConfig = {
    pendiente:       { label: 'Pendiente',       class: 'badge-danger',  icon: '🔴' },
    en_seguimiento:  { label: 'En seguimiento',  class: 'badge-warning', icon: '🟡' },
    atendida:        { label: 'Atendida',        class: 'badge-success', icon: '🟢' },
    cerrada:         { label: 'Cerrada',         class: 'badge-info',    icon: '⚫' }
};

document.addEventListener('DOMContentLoaded', loadAlertas);

async function loadAlertas() {
    try {
        const estado = document.getElementById('filter-estado').value;
        const nivel = document.getElementById('filter-nivel').value;

        let url = API_ALERTAS + '?action=listar';
        if (estado) url += `&estado=${estado}`;
        if (nivel) url += `&nivel=${nivel}`;

        const result = await apiRequest(url);
        alertasData = result.data;
        renderAlertas(alertasData);
        renderStats(alertasData);
    } catch(e) {
        document.getElementById('alertas-tbody').innerHTML =
            '<tr><td colspan="7" class="text-center" style="padding:2rem;color:var(--danger);">Error al cargar alertas</td></tr>';
    }
}

function renderStats(data) {
    // Also count all alerts for stats (load all if filtered)
    const counts = { pendiente: 0, en_seguimiento: 0, atendida: 0, cerrada: 0 };
    data.forEach(a => { if (counts[a.estado] !== undefined) counts[a.estado]++; });

    document.getElementById('alertas-stats').innerHTML = `
        <div class="stat-card" style="cursor:pointer;" onclick="document.getElementById('filter-estado').value='pendiente';loadAlertas();">
            <div class="stat-header">
                <span class="stat-label">Pendientes</span>
                <div class="stat-icon" style="background:var(--danger-bg);color:var(--danger);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </div>
            </div>
            <div class="stat-value" style="color:var(--danger);">${counts.pendiente}</div>
        </div>
        <div class="stat-card" style="cursor:pointer;" onclick="document.getElementById('filter-estado').value='en_seguimiento';loadAlertas();">
            <div class="stat-header">
                <span class="stat-label">En Seguimiento</span>
                <div class="stat-icon" style="background:var(--warning-bg);color:var(--warning);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
            </div>
            <div class="stat-value" style="color:var(--warning);">${counts.en_seguimiento}</div>
        </div>
        <div class="stat-card" style="cursor:pointer;" onclick="document.getElementById('filter-estado').value='atendida';loadAlertas();">
            <div class="stat-header">
                <span class="stat-label">Atendidas</span>
                <div class="stat-icon" style="background:var(--success-bg);color:var(--success);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
            </div>
            <div class="stat-value" style="color:var(--success);">${counts.atendida}</div>
        </div>
        <div class="stat-card" style="cursor:pointer;" onclick="document.getElementById('filter-estado').value='cerrada';loadAlertas();">
            <div class="stat-header">
                <span class="stat-label">Cerradas</span>
                <div class="stat-icon" style="background:var(--info-bg);color:var(--info);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
            </div>
            <div class="stat-value">${counts.cerrada}</div>
        </div>
    `;
}

function renderAlertas(data) {
    const tbody = document.getElementById('alertas-tbody');
    if (data.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7"><div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <h3>No hay alertas</h3><p>No se encontraron alertas con los filtros seleccionados</p>
        </div></td></tr>`;
        return;
    }

    tbody.innerHTML = data.map(a => {
        const nivel = nivelConfig[a.nivel_riesgo] || { label: a.nivel_riesgo, class: 'badge-info', icon: '⚪' };
        const estado = estadoConfig[a.estado] || { label: a.estado, class: 'badge-info', icon: '⚪' };

        return `
        <tr>
            <td>
                <div style="font-weight:500;color:var(--gray-800);">${escapeHtml(a.alumno_nombre)}</div>
                <div style="font-size:0.75rem;color:var(--gray-500);">${escapeHtml(a.alumno_matricula)} — ${escapeHtml(a.carrera_clave)} ${a.semestre}°</div>
            </td>
            <td><span class="badge ${nivel.class} badge-dot">${nivel.label}</span></td>
            <td style="max-width:200px;">
                <div style="font-size:0.8rem;color:var(--gray-700);white-space:normal;">${escapeHtml(a.motivo)}</div>
            </td>
            <td><span class="badge ${estado.class} badge-dot">${estado.label}</span></td>
            <td style="font-size:0.8rem;color:var(--gray-600);">${a.tutor_nombre ? escapeHtml(a.tutor_nombre) : '<span style="color:var(--gray-400);">Sin tutor</span>'}</td>
            <td style="font-size:0.8rem;color:var(--gray-500);">${formatDate(a.created_at)}</td>
            <td style="text-align:right;">
                <?php if (Auth::hasPermission('alertas.gestionar')): ?>
                <button class="btn btn-ghost btn-sm" onclick="openEstadoModal(${a.id})" style="color:var(--primary-600);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Gestionar
                </button>
                <?php endif; ?>
            </td>
        </tr>`;
    }).join('');
}

async function generarAlertas() {
    const btn = document.getElementById('generate-btn');
    setButtonLoading(btn, true);
    try {
        const result = await apiRequest(API_ALERTAS, 'POST', { action: 'generar' });
        showToast(result.message, result.nuevas > 0 ? 'success' : 'info');
        loadAlertas();
        updateAlertBadge();
    } catch(e) {}
    finally { setButtonLoading(btn, false); }
}

function openEstadoModal(id) {
    const alerta = alertasData.find(a => a.id === id);
    if (!alerta) return;

    const nivel = nivelConfig[alerta.nivel_riesgo] || { label: alerta.nivel_riesgo };

    document.getElementById('alerta-id').value = id;
    document.getElementById('alerta-estado').value = alerta.estado;
    document.getElementById('alerta-notas').value = alerta.notas_cierre || '';

    document.getElementById('alerta-info').innerHTML = `
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.5rem;">
            <strong style="color:var(--gray-800);">${escapeHtml(alerta.alumno_nombre)}</strong>
            <span class="badge ${(nivelConfig[alerta.nivel_riesgo] || {}).class || 'badge-info'} badge-dot">${nivel.label}</span>
        </div>
        <div style="font-size:0.8rem;color:var(--gray-600);">${escapeHtml(alerta.alumno_matricula)} — ${escapeHtml(alerta.carrera_clave)} ${alerta.semestre}°</div>
        <div style="font-size:0.8rem;color:var(--gray-700);margin-top:0.5rem;"><strong>Motivo:</strong> ${escapeHtml(alerta.motivo)}</div>
    `;

    openModal('estado-modal');
}

async function saveEstado() {
    const btn = document.getElementById('save-estado-btn');
    const id = document.getElementById('alerta-id').value;
    const estado = document.getElementById('alerta-estado').value;
    const notas = document.getElementById('alerta-notas').value.trim();

    setButtonLoading(btn, true);
    try {
        await apiRequest(API_ALERTAS, 'PUT', {
            id: parseInt(id),
            estado: estado,
            notas_cierre: notas
        });
        showToast('Alerta actualizada exitosamente', 'success');
        closeModal('estado-modal');
        loadAlertas();
        updateAlertBadge();
    } catch(e) {}
    finally { setButtonLoading(btn, false); }
}

// Update badge in sidebar/header
async function updateAlertBadge() {
    try {
        const result = await apiRequest(`${API_ALERTAS}?action=count_pendientes`);
        const badges = document.querySelectorAll('.alert-badge-count');
        badges.forEach(b => {
            b.textContent = result.count;
            b.style.display = result.count > 0 ? 'flex' : 'none';
        });
    } catch(e) {}
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
