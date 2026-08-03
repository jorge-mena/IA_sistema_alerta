<?php
/**
 * Expedientes de Alumnos con Niveles de Riesgo - PagAlumnosP
 * Lista de alumnos con indicadores de riesgo y seguimiento
 */
$pageTitle = 'Expedientes de Alumnos';
require_once __DIR__ . '/../includes/header.php';
Auth::requirePermission('expedientes.ver');
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Toolbar con filtros -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="filter-bar">
            <select id="filter-carrera" onchange="filterByCarrera()">
                <option value="">Todas las carreras</option>
            </select>
            <select id="filter-grupo" onchange="loadExpedientes()">
                <option value="">Todos los grupos</option>
            </select>
            <select id="filter-riesgo" onchange="loadExpedientes()">
                <option value="todos">Todos los niveles</option>
                <option value="critico">🔴 Crítico</option>
                <option value="alto">🟠 Alto</option>
                <option value="medio">🟡 Medio</option>
                <option value="bajo">🟢 Bajo</option>
            </select>
        </div>
    </div>
    <div class="toolbar-right">
        <div class="search-bar" style="min-width:200px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="search-alumnos" placeholder="Buscar alumno...">
        </div>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Alumno</th>
                        <th>Carrera / Grupo</th>
                        <th>Estatus de Riesgo</th>
                        <th>Nivel de Riesgo IA</th>
                        <th>Indicadores</th>
                        <th style="text-align:right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="expedientes-tbody">
                    <tr><td colspan="6" class="text-center" style="padding:2rem;color:var(--gray-500);">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Seguimiento del Alumno -->
<div id="seguimiento-modal" class="modal-overlay">
    <div class="modal" style="max-width:640px;">
        <div class="modal-header">
            <h3 class="modal-title" id="seg-modal-title">Seguimiento del Alumno</h3>
            <button class="modal-close" onclick="closeModal('seguimiento-modal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body" style="max-height:60vh;overflow-y:auto;">
            <!-- Info del alumno -->
            <div id="seg-alumno-info" style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--border-radius);padding:1rem;margin-bottom:1.25rem;"></div>
            
            <!-- Formulario nuevo seguimiento -->
            <?php if (Auth::hasPermission('expedientes.seguimiento')): ?>
            <h4 style="font-size:0.9rem;font-weight:600;color:var(--gray-700);margin-bottom:0.75rem;">Registrar Acción</h4>
            <form id="seg-form" style="margin-bottom:1.5rem;">
                <input type="hidden" id="seg-alumno-id">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;margin-bottom:0.75rem;">
                    <div class="form-group no-icon" style="margin-bottom:0;">
                        <label for="seg-tipo">Tipo *</label>
                        <select id="seg-tipo" style="width:100%;padding:0.5rem 0.75rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.85rem;color:var(--gray-700);">
                            <option value="observacion">Observación</option>
                            <option value="entrevista">Entrevista</option>
                            <option value="canalizacion">Canalización</option>
                            <option value="llamada_tutor">Llamada a tutor</option>
                            <option value="compromiso">Compromiso</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>
                    <div class="form-group no-icon" style="margin-bottom:0;">
                        <label for="seg-fecha">Fecha</label>
                        <input type="date" id="seg-fecha" value="<?= date('Y-m-d') ?>" style="width:100%;padding:0.5rem 0.75rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.85rem;color:var(--gray-700);">
                    </div>
                </div>
                <div class="form-group no-icon" style="margin-bottom:0.75rem;">
                    <label for="seg-descripcion">Descripción / Notas *</label>
                    <textarea id="seg-descripcion" rows="3" placeholder="Describe la acción realizada, observaciones, notas de entrevista..." style="width:100%;padding:0.625rem 0.875rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.85rem;color:var(--gray-700);resize:vertical;font-family:inherit;"></textarea>
                </div>
                <div class="form-group no-icon" style="margin-bottom:0.75rem;">
                    <label for="seg-resultado">Resultado / Conclusión</label>
                    <textarea id="seg-resultado" rows="2" placeholder="Resultado de la acción (opcional)..." style="width:100%;padding:0.625rem 0.875rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.85rem;color:var(--gray-700);resize:vertical;font-family:inherit;"></textarea>
                </div>
                <button type="button" class="btn btn-primary" id="save-seg-btn" onclick="saveSeguimiento()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    Guardar Seguimiento
                </button>
            </form>
            <?php endif; ?>
            
            <!-- Historial de seguimientos -->
            <h4 style="font-size:0.9rem;font-weight:600;color:var(--gray-700);margin-bottom:0.75rem;">Historial de Seguimientos</h4>
            <div id="seg-timeline"></div>
        </div>
    </div>
</div>

<!-- Modal: Factores IA -->
<div id="ia-modal" class="modal-overlay">
    <div class="modal" style="max-width:560px;">
        <div class="modal-header">
            <h3 class="modal-title">Factores clave de IA</h3>
            <button class="modal-close" onclick="closeModal('ia-modal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div id="ia-modal-alumno" style="font-weight:600;color:var(--gray-800);margin-bottom:0.75rem;"></div>
            <div id="ia-modal-risk" style="margin-bottom:1rem;"></div>
            <div class="ia-factor-list" id="ia-modal-factors"></div>
            <div id="ia-modal-empty" class="empty-state" style="display:none;padding:1.5rem 0;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <h3>Sin factores IA</h3>
                <p>No hay resultados cargados para este alumno.</p>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('ia-modal')">Cerrar</button>
        </div>
    </div>
</div>

<script>
const API_EXP = '<?= BASE_URL ?>/api/api_expedientes.php';
const API_SEG = '<?= BASE_URL ?>/api/api_seguimientos.php';
let expedientesData = [];
let allGrupos = [];

const riskConfig = {
    bajo:      { label: 'Bajo',     class: 'badge-risk-low',      dot: '🟢' },
    medio:     { label: 'Medio',    class: 'badge-risk-medium',   dot: '🟡' },
    alto:      { label: 'Alto',     class: 'badge-risk-high',     dot: '🟠' },
    critico:   { label: 'Crítico',  class: 'badge-risk-critical', dot: '🔴' },
    sin_datos: { label: 'Sin datos', class: 'badge-info',         dot: '⚪' }
};

const tipoLabels = {
    observacion: 'Observación', entrevista: 'Entrevista', canalizacion: 'Canalización',
    llamada_tutor: 'Llamada a tutor', compromiso: 'Compromiso', otro: 'Otro'
};

function normalizeMatricula(matricula) {
    return window.SATIA ? window.SATIA.normalizeSatMatricula(matricula) : String(matricula ?? '').trim();
}

function getIaRiskConfig(value) {
    const normalized = window.SATIA ? window.SATIA.normalizeRiskLevel(value) : String(value ?? '').toLowerCase();
    return riskConfig[normalized] || riskConfig.sin_datos;
}

document.addEventListener('DOMContentLoaded', () => {
    loadExpedientes();
    document.getElementById('search-alumnos').addEventListener('input', (e) => filterAlumnos(e.target.value));
});

async function loadExpedientes() {
    try {
        const carrera = document.getElementById('filter-carrera').value;
        const grupo = document.getElementById('filter-grupo').value;
        const riesgo = document.getElementById('filter-riesgo').value;
        
        let url = `${API_EXP}?riesgo=${riesgo}`;
        if (carrera) url += `&carrera_id=${carrera}`;
        if (grupo) url += `&grupo_id=${grupo}`;
        
        const result = await apiRequest(url);
        expedientesData = result.data;
        allGrupos = result.grupos;
        
        renderExpedientes(expedientesData);
        populateFilters(result.carreras, result.grupos);
    } catch (error) {
        document.getElementById('expedientes-tbody').innerHTML =
            '<tr><td colspan="6" class="text-center" style="padding:2rem;color:var(--danger);">Error al cargar expedientes</td></tr>';
    }
}

function populateFilters(carreras, grupos) {
    const carreraSelect = document.getElementById('filter-carrera');
    const currentVal = carreraSelect.value;
    if (carreraSelect.options.length <= 1) {
        carreras.forEach(c => {
            carreraSelect.innerHTML += `<option value="${c.id}">${escapeHtml(c.clave)} - ${escapeHtml(c.nombre)}</option>`;
        });
        if (currentVal) carreraSelect.value = currentVal;
    }
}

function filterByCarrera() {
    const carreraId = document.getElementById('filter-carrera').value;
    const grupoSelect = document.getElementById('filter-grupo');
    grupoSelect.innerHTML = '<option value="">Todos los grupos</option>';
    
    if (carreraId) {
        const filtered = allGrupos.filter(g => g.carrera_id == carreraId);
        filtered.forEach(g => {
            grupoSelect.innerHTML += `<option value="${g.id}">${g.carrera_clave} ${g.semestre}° "${g.nombre}" - ${g.turno}</option>`;
        });
    }
    
    loadExpedientes();
}

function renderExpedientes(alumnos) {
    const tbody = document.getElementById('expedientes-tbody');
    const iaMap = new Map(((window.SATIA && window.SATIA.getIaBatchResults()) || []).map(item => [normalizeMatricula(item.matricula), item]));
    
    if (alumnos.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6"><div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <h3>No hay expedientes</h3><p>No se encontraron alumnos con los filtros seleccionados</p>
        </div></td></tr>`;
        return;
    }

    tbody.innerHTML = alumnos.map(a => {
        const risk = riskConfig[a.nivel_riesgo] || riskConfig.sin_datos;
        const iaData = iaMap.get(normalizeMatricula(a.matricula));
        const iaRisk = getIaRiskConfig(iaData ? iaData.riesgo_predicho : null);
        const iaFactors = iaData && window.SATIA ? window.SATIA.formatIaFactors(iaData) : [];
        const promedio = a.promedio_general !== null ? parseFloat(a.promedio_general).toFixed(1) : 'N/A';
        const asistencia = a.porcentaje_asistencia !== null ? a.porcentaje_asistencia + '%' : 'N/A';
        
        // Indicator classes based on values
        const promClass = a.promedio_general === null ? '' : (a.promedio_general >= 85 ? 'success' : a.promedio_general >= 70 ? 'warning' : 'danger');
        const asistClass = a.porcentaje_asistencia === null ? '' : (a.porcentaje_asistencia >= 90 ? 'success' : a.porcentaje_asistencia >= 75 ? 'warning' : 'danger');
        
        return `
        <tr>
            <td>
                <div style="display:flex;align-items:center;gap:0.75rem;">
                    <div class="user-avatar" style="width:36px;height:36px;font-size:0.7rem;">
                        ${(a.nombre[0] || '').toUpperCase()}${(a.apellido_paterno[0] || '').toUpperCase()}
                    </div>
                    <div>
                        <div style="font-weight:500;color:var(--gray-800);">${escapeHtml(a.nombre + ' ' + a.apellido_paterno + ' ' + (a.apellido_materno || ''))}</div>
                        <div style="font-size:0.75rem;color:var(--gray-500);">${escapeHtml(a.matricula)}</div>
                    </div>
                </div>
            </td>
            <td>
                <div style="font-size:0.85rem;color:var(--gray-700);">${escapeHtml(a.carrera_clave)}</div>
                <div style="font-size:0.75rem;color:var(--gray-500);">${a.semestre}° Sem — Grupo ${escapeHtml(a.grupo_nombre)}</div>
            </td>
            <td>
                <span class="badge ${risk.class} badge-dot">${risk.label}</span>
            </td>
            <td>
                <div style="display:flex;flex-direction:column;gap:0.35rem;align-items:flex-start;">
                    <span class="badge ${iaRisk.class} badge-dot">${iaData ? iaRisk.label : 'Sin IA'}</span>
                    ${iaData ? `
                        <button class="btn btn-ghost btn-sm" type="button" title="${escapeHtml(iaFactors.join(' · '))}" onclick="openIaModal('${escapeHtml(a.matricula)}')" style="padding-left:0;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                            Factores IA
                        </button>` : '<span style="font-size:0.75rem;color:var(--gray-400);">Pendiente de carga</span>'}
                </div>
            </td>
            <td>
                <div class="indicators">
                    <span class="indicator ${promClass}" title="Promedio general">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        Prom: ${promedio}
                    </span>
                    <span class="indicator ${asistClass}" title="Porcentaje de asistencia">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        Asist: ${asistencia}
                    </span>
                </div>
            </td>
            <td style="text-align:right;">
                <button class="btn btn-ghost btn-sm" onclick="openSeguimiento(${a.id})" title="Ver seguimiento" style="color:var(--primary-600);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    Seguimiento
                </button>
            </td>
        </tr>`;
    }).join('');
}

function openIaModal(matricula) {
    const iaData = window.SATIA ? window.SATIA.getIaResultByMatricula(matricula) : null;
    const alumno = expedientesData.find(a => normalizeMatricula(a.matricula) === normalizeMatricula(matricula));

    const title = document.getElementById('ia-modal-alumno');
    const riskBox = document.getElementById('ia-modal-risk');
    const factors = document.getElementById('ia-modal-factors');
    const empty = document.getElementById('ia-modal-empty');

    if (!iaData) {
        title.textContent = alumno ? `${alumno.nombre} ${alumno.apellido_paterno}` : 'Alumno';
        riskBox.innerHTML = '<span class="ia-risk-pill medium">Sin resultados IA</span>';
        factors.innerHTML = '';
        empty.style.display = 'block';
        factors.style.display = 'none';
        openModal('ia-modal');
        return;
    }

    const risk = getIaRiskConfig(iaData.riesgo_predicho);
    title.textContent = alumno ? `${alumno.nombre} ${alumno.apellido_paterno}` : `Matrícula ${iaData.matricula}`;
    riskBox.innerHTML = `<span class="ia-risk-pill ${window.SATIA.normalizeRiskLevel(iaData.riesgo_predicho)}">${risk.label}</span>`;
    const iaFactors = window.SATIA.formatIaFactors(iaData);
    factors.innerHTML = iaFactors.map((factor, index) => `
        <div class="ia-factor-item">
            <div class="ia-factor-rank">${index + 1}</div>
            <div class="ia-factor-content">
                <strong>${escapeHtml(factor)}</strong>
                <span>Factor clave detectado por el modelo IA</span>
            </div>
        </div>
    `).join('');
    empty.style.display = iaFactors.length ? 'none' : 'block';
    factors.style.display = iaFactors.length ? 'grid' : 'none';
    openModal('ia-modal');
}

function filterAlumnos(term) {
    const t = term.toLowerCase();
    const filtered = expedientesData.filter(a =>
        a.nombre.toLowerCase().includes(t) ||
        a.apellido_paterno.toLowerCase().includes(t) ||
        (a.apellido_materno && a.apellido_materno.toLowerCase().includes(t)) ||
        a.matricula.toLowerCase().includes(t)
    );
    renderExpedientes(filtered);
}

// ── Seguimiento Modal ──
async function openSeguimiento(alumnoId) {
    const alumno = expedientesData.find(a => a.id === alumnoId);
    if (!alumno) return;
    
    const risk = riskConfig[alumno.nivel_riesgo] || riskConfig.sin_datos;
    
    document.getElementById('seg-modal-title').textContent = `Seguimiento — ${alumno.nombre} ${alumno.apellido_paterno}`;
    document.getElementById('seg-alumno-id').value = alumnoId;
    
    // Info del alumno
    const promedio = alumno.promedio_general !== null ? parseFloat(alumno.promedio_general).toFixed(1) : 'N/A';
    const asistencia = alumno.porcentaje_asistencia !== null ? alumno.porcentaje_asistencia + '%' : 'N/A';
    
    let materiasHtml = '';
    if (alumno.calificaciones_materia && alumno.calificaciones_materia.length > 0) {
        materiasHtml = '<div style="margin-top:0.5rem;font-size:0.8rem;"><strong>Calificaciones por materia:</strong> ' +
            alumno.calificaciones_materia.map(m => `${escapeHtml(m.materia)}: <strong>${m.promedio}</strong>`).join(' | ') + '</div>';
    }
    
    document.getElementById('seg-alumno-info').innerHTML = `
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.5rem;">
            <div>
                <strong style="color:var(--gray-800);">${escapeHtml(alumno.nombre + ' ' + alumno.apellido_paterno + ' ' + (alumno.apellido_materno || ''))}</strong>
                <span style="color:var(--gray-500);font-size:0.8rem;margin-left:0.5rem;">${escapeHtml(alumno.matricula)}</span>
            </div>
            <span class="badge ${risk.class} badge-dot">${risk.label}</span>
        </div>
        <div style="font-size:0.8rem;color:var(--gray-600);">
            ${escapeHtml(alumno.carrera_clave)} — ${alumno.semestre}° Semestre — Grupo ${escapeHtml(alumno.grupo_nombre)}
        </div>
        <div style="display:flex;gap:0.75rem;margin-top:0.5rem;">
            <span class="indicator" title="Promedio">📊 Promedio: <strong>${promedio}</strong></span>
            <span class="indicator" title="Asistencia">✅ Asistencia: <strong>${asistencia}</strong></span>
        </div>
        ${materiasHtml}
    `;
    
    // Limpiar formulario
    document.getElementById('seg-tipo').value = 'observacion';
    document.getElementById('seg-fecha').value = '<?= date('Y-m-d') ?>';
    document.getElementById('seg-descripcion').value = '';
    document.getElementById('seg-resultado').value = '';
    
    openModal('seguimiento-modal');
    loadSeguimientos(alumnoId);
}

async function loadSeguimientos(alumnoId) {
    const container = document.getElementById('seg-timeline');
    container.innerHTML = '<p style="color:var(--gray-400);font-size:0.85rem;">Cargando historial...</p>';
    
    try {
        const result = await apiRequest(`${API_SEG}?alumno_id=${alumnoId}`);
        
        if (result.data.length === 0) {
            container.innerHTML = '<p style="color:var(--gray-400);font-size:0.85rem;">No hay seguimientos registrados para este alumno.</p>';
            return;
        }
        
        container.innerHTML = '<div class="timeline">' + result.data.map(s => `
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-content">
                    <div class="timeline-header">
                        <span class="timeline-type" style="color:var(--primary-600);">${tipoLabels[s.tipo] || s.tipo}</span>
                        <span class="timeline-date">${formatDate(s.fecha_accion)}</span>
                    </div>
                    <div class="timeline-text">${escapeHtml(s.descripcion)}</div>
                    ${s.resultado ? `<div class="timeline-result"><strong>Resultado:</strong> ${escapeHtml(s.resultado)}</div>` : ''}
                    <div style="font-size:0.7rem;color:var(--gray-400);margin-top:0.375rem;">Registrado por: ${escapeHtml(s.registrado_por_nombre)}</div>
                </div>
            </div>
        `).join('') + '</div>';
    } catch(e) {
        container.innerHTML = '<p style="color:var(--danger);font-size:0.85rem;">Error al cargar historial.</p>';
    }
}

async function saveSeguimiento() {
    const btn = document.getElementById('save-seg-btn');
    const alumnoId = document.getElementById('seg-alumno-id').value;
    const tipo = document.getElementById('seg-tipo').value;
    const descripcion = document.getElementById('seg-descripcion').value.trim();
    const resultado = document.getElementById('seg-resultado').value.trim();
    const fechaAccion = document.getElementById('seg-fecha').value;
    
    if (!descripcion) {
        showToast('La descripción es requerida', 'warning');
        return;
    }
    
    setButtonLoading(btn, true);
    
    try {
        await apiRequest(API_SEG, 'POST', {
            alumno_id: parseInt(alumnoId),
            tipo,
            descripcion,
            resultado,
            fecha_accion: fechaAccion
        });
        showToast('Seguimiento registrado exitosamente', 'success');
        document.getElementById('seg-descripcion').value = '';
        document.getElementById('seg-resultado').value = '';
        loadSeguimientos(alumnoId);
    } catch(e) {}
    finally { setButtonLoading(btn, false); }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
