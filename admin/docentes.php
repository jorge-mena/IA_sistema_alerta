<?php
/**
 * Gestión de Docentes y Tutores - PagAlumnosP
 * Asignación de materias/grupos y tutorías
 */
$pageTitle = 'Docentes y Tutores';
require_once __DIR__ . '/../includes/header.php';
Auth::requirePermission('usuarios.ver');
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Tabs -->
<div class="tabs" style="margin-bottom: 1.25rem;">
    <button class="tab-btn active" data-tab="asignaciones" onclick="switchTab('asignaciones')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
        Asignaciones Académicas
    </button>
    <button class="tab-btn" data-tab="tutorias" onclick="switchTab('tutorias')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Asignación de Tutores
    </button>
</div>

<!-- Tab: Asignaciones Académicas -->
<div id="tab-asignaciones" class="tab-content active">
    <div class="toolbar">
        <div class="toolbar-left">
            <div class="search-bar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="search-asignaciones" placeholder="Buscar asignaciones...">
            </div>
        </div>
        <div class="toolbar-right">
            <?php if (Auth::hasPermission('docentes.asignar')): ?>
            <button class="btn btn-primary" onclick="openAsignacionModal()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Nueva Asignación
            </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding: 0;">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Docente</th>
                            <th>Grupo</th>
                            <th>Materia</th>
                            <th>Periodo</th>
                            <th style="text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="asignaciones-tbody">
                        <tr><td colspan="5" class="text-center" style="padding:2rem;color:var(--gray-500);">Cargando...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Tab: Asignación de Tutores -->
<div id="tab-tutorias" class="tab-content">
    <div class="toolbar">
        <div class="toolbar-left">
            <div class="search-bar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="search-tutorias" placeholder="Buscar alumnos...">
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="padding: 0;">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Alumno</th>
                            <th>Carrera / Grupo</th>
                            <th>Tutor Asignado</th>
                            <th style="text-align:right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tutorias-tbody">
                        <tr><td colspan="4" class="text-center" style="padding:2rem;color:var(--gray-500);">Cargando...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Nueva Asignación -->
<div id="asignacion-modal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Nueva Asignación Académica</h3>
            <button class="modal-close" onclick="closeModal('asignacion-modal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <form id="asignacion-form">
                <div class="form-group no-icon">
                    <label for="asig-docente">Docente *</label>
                    <select id="asig-docente" required style="width:100%;padding:0.625rem 0.875rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.875rem;color:var(--gray-700);">
                        <option value="">Seleccionar docente...</option>
                    </select>
                </div>
                <div class="form-group no-icon">
                    <label for="asig-grupo">Grupo *</label>
                    <select id="asig-grupo" required style="width:100%;padding:0.625rem 0.875rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.875rem;color:var(--gray-700);">
                        <option value="">Seleccionar grupo...</option>
                    </select>
                </div>
                <div class="form-group no-icon">
                    <label for="asig-materia">Materia *</label>
                    <select id="asig-materia" required style="width:100%;padding:0.625rem 0.875rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.875rem;color:var(--gray-700);">
                        <option value="">Seleccionar materia...</option>
                    </select>
                </div>
                <div class="form-group no-icon">
                    <label for="asig-periodo">Periodo</label>
                    <input type="text" id="asig-periodo" value="2026-1" placeholder="Ej: 2026-1">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('asignacion-modal')">Cancelar</button>
            <button class="btn btn-primary" id="save-asig-btn" onclick="saveAsignacion()">Guardar Asignación</button>
        </div>
    </div>
</div>

<!-- Modal: Asignar Tutor -->
<div id="tutor-modal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="tutor-modal-title">Asignar Tutor</h3>
            <button class="modal-close" onclick="closeModal('tutor-modal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <form id="tutor-form">
                <input type="hidden" id="tutor-alumno-id">
                <div id="tutor-alumno-info" style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--border-radius);padding:1rem;margin-bottom:1rem;"></div>
                <div class="form-group no-icon">
                    <label for="tutor-select">Tutor *</label>
                    <select id="tutor-select" style="width:100%;padding:0.625rem 0.875rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.875rem;color:var(--gray-700);">
                        <option value="">Sin tutor asignado</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('tutor-modal')">Cancelar</button>
            <button class="btn btn-primary" id="save-tutor-btn" onclick="saveTutor()">Guardar</button>
        </div>
    </div>
</div>

<script>
const API_DOC = '<?= BASE_URL ?>/api/api_docentes.php';
let asignacionesData = [];
let tutoriasData = [];
let catalogos = { docentes: [], grupos: [], materias: [], tutores: [] };

document.addEventListener('DOMContentLoaded', () => {
    loadAsignaciones();
    document.getElementById('search-asignaciones').addEventListener('input', e => filterAsignaciones(e.target.value));
    document.getElementById('search-tutorias').addEventListener('input', e => filterTutorias(e.target.value));
});

function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.toggle('active', btn.dataset.tab === tab));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.toggle('active', c.id === `tab-${tab}`));
    if (tab === 'tutorias' && tutoriasData.length === 0) loadTutorias();
}

// ── Asignaciones ──
async function loadAsignaciones() {
    try {
        const result = await apiRequest(`${API_DOC}?action=asignaciones`);
        asignacionesData = result.data;
        catalogos.docentes = result.docentes;
        catalogos.grupos = result.grupos;
        catalogos.materias = result.materias;
        renderAsignaciones(asignacionesData);
    } catch(e) {
        document.getElementById('asignaciones-tbody').innerHTML =
            '<tr><td colspan="5" class="text-center" style="padding:2rem;color:var(--danger);">Error al cargar</td></tr>';
    }
}

function renderAsignaciones(data) {
    const tbody = document.getElementById('asignaciones-tbody');
    if (data.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
            <h3>No hay asignaciones</h3><p>Agrega una asignación docente-grupo-materia</p>
        </div></td></tr>`;
        return;
    }

    tbody.innerHTML = data.map(a => `
        <tr>
            <td>
                <div style="display:flex;align-items:center;gap:0.75rem;">
                    <div class="user-avatar" style="width:36px;height:36px;font-size:0.7rem;">${(a.docente_nombre[0] || '').toUpperCase()}</div>
                    <div>
                        <div style="font-weight:500;color:var(--gray-800);">${escapeHtml(a.docente_nombre)}</div>
                        <div style="font-size:0.75rem;color:var(--gray-500);">${escapeHtml(a.docente_email)}</div>
                    </div>
                </div>
            </td>
            <td>
                <div style="font-size:0.85rem;color:var(--gray-700);">${escapeHtml(a.carrera_clave)} ${a.semestre}° "${escapeHtml(a.grupo_nombre)}"</div>
                <div style="font-size:0.75rem;color:var(--gray-500);">${escapeHtml(a.turno)}</div>
            </td>
            <td>
                <span class="badge badge-primary">${escapeHtml(a.materia_nombre)}</span>
            </td>
            <td>${escapeHtml(a.periodo)}</td>
            <td style="text-align:right;">
                <?php if (Auth::hasPermission('docentes.asignar')): ?>
                <button class="btn btn-ghost btn-sm" onclick="deleteAsignacion(${a.id}, '${escapeHtml(a.docente_nombre)} — ${escapeHtml(a.materia_nombre)}')" style="color:var(--danger);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    Quitar
                </button>
                <?php endif; ?>
            </td>
        </tr>
    `).join('');
}

function openAsignacionModal() {
    const docSelect = document.getElementById('asig-docente');
    const grupoSelect = document.getElementById('asig-grupo');
    const materiaSelect = document.getElementById('asig-materia');

    docSelect.innerHTML = '<option value="">Seleccionar docente...</option>';
    catalogos.docentes.forEach(d => { docSelect.innerHTML += `<option value="${d.id}">${escapeHtml(d.nombre)} (${escapeHtml(d.email)})</option>`; });

    grupoSelect.innerHTML = '<option value="">Seleccionar grupo...</option>';
    catalogos.grupos.forEach(g => { grupoSelect.innerHTML += `<option value="${g.id}">${g.carrera_clave} ${g.semestre}° "${g.nombre}" — ${g.turno}</option>`; });

    materiaSelect.innerHTML = '<option value="">Seleccionar materia...</option>';
    catalogos.materias.forEach(m => { materiaSelect.innerHTML += `<option value="${m.id}">${escapeHtml(m.nombre)} (${escapeHtml(m.clave)})</option>`; });

    openModal('asignacion-modal');
}

async function saveAsignacion() {
    const btn = document.getElementById('save-asig-btn');
    const docenteId = document.getElementById('asig-docente').value;
    const grupoId = document.getElementById('asig-grupo').value;
    const materiaId = document.getElementById('asig-materia').value;
    const periodo = document.getElementById('asig-periodo').value.trim() || '2026-1';

    if (!docenteId || !grupoId || !materiaId) {
        showToast('Complete todos los campos requeridos', 'warning');
        return;
    }

    setButtonLoading(btn, true);
    try {
        await apiRequest(API_DOC, 'POST', {
            action: 'asignar_materia',
            docente_id: parseInt(docenteId),
            grupo_id: parseInt(grupoId),
            materia_id: parseInt(materiaId),
            periodo: periodo
        });
        showToast('Asignación creada exitosamente', 'success');
        closeModal('asignacion-modal');
        loadAsignaciones();
    } catch(e) {}
    finally { setButtonLoading(btn, false); }
}

function deleteAsignacion(id, label) {
    confirmAction(`Se eliminará la asignación "${label}".`, async () => {
        try {
            await apiRequest(API_DOC, 'DELETE', { id });
            showToast('Asignación eliminada', 'success');
            loadAsignaciones();
        } catch(e) {}
    });
}

function filterAsignaciones(term) {
    const t = term.toLowerCase();
    const filtered = asignacionesData.filter(a =>
        a.docente_nombre.toLowerCase().includes(t) ||
        a.materia_nombre.toLowerCase().includes(t) ||
        a.carrera_clave.toLowerCase().includes(t)
    );
    renderAsignaciones(filtered);
}

// ── Tutorías ──
async function loadTutorias() {
    try {
        const result = await apiRequest(`${API_DOC}?action=tutorias`);
        tutoriasData = result.data;
        catalogos.tutores = result.tutores;
        renderTutorias(tutoriasData);
    } catch(e) {
        document.getElementById('tutorias-tbody').innerHTML =
            '<tr><td colspan="4" class="text-center" style="padding:2rem;color:var(--danger);">Error al cargar</td></tr>';
    }
}

function renderTutorias(data) {
    const tbody = document.getElementById('tutorias-tbody');
    if (data.length === 0) {
        tbody.innerHTML = `<tr><td colspan="4"><div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <h3>No hay alumnos</h3><p>No se encontraron alumnos activos</p>
        </div></td></tr>`;
        return;
    }

    tbody.innerHTML = data.map(a => `
        <tr>
            <td>
                <div style="display:flex;align-items:center;gap:0.75rem;">
                    <div class="user-avatar" style="width:36px;height:36px;font-size:0.7rem;">${(a.nombre[0] || '').toUpperCase()}${(a.apellido_paterno[0] || '').toUpperCase()}</div>
                    <div>
                        <div style="font-weight:500;color:var(--gray-800);">${escapeHtml(a.nombre + ' ' + a.apellido_paterno + ' ' + (a.apellido_materno || ''))}</div>
                        <div style="font-size:0.75rem;color:var(--gray-500);">${escapeHtml(a.matricula)}</div>
                    </div>
                </div>
            </td>
            <td>
                <div style="font-size:0.85rem;color:var(--gray-700);">${escapeHtml(a.carrera_clave)} — ${a.semestre}° Sem</div>
                <div style="font-size:0.75rem;color:var(--gray-500);">Grupo ${escapeHtml(a.grupo_nombre)}</div>
            </td>
            <td>
                ${a.tutor_nombre
                    ? `<span class="badge badge-success badge-dot">${escapeHtml(a.tutor_nombre)}</span>`
                    : '<span class="badge badge-danger badge-dot">Sin tutor</span>'}
            </td>
            <td style="text-align:right;">
                <?php if (Auth::hasPermission('docentes.tutores')): ?>
                <button class="btn btn-ghost btn-sm" onclick="openTutorModal(${a.id})" style="color:var(--primary-600);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    ${a.tutor_nombre ? 'Cambiar' : 'Asignar'}
                </button>
                <?php endif; ?>
            </td>
        </tr>
    `).join('');
}

function openTutorModal(alumnoId) {
    const alumno = tutoriasData.find(a => a.id === alumnoId);
    if (!alumno) return;

    document.getElementById('tutor-modal-title').textContent = `Asignar Tutor — ${alumno.nombre} ${alumno.apellido_paterno}`;
    document.getElementById('tutor-alumno-id').value = alumnoId;
    document.getElementById('tutor-alumno-info').innerHTML = `
        <div style="font-weight:600;color:var(--gray-800);">${escapeHtml(alumno.nombre + ' ' + alumno.apellido_paterno + ' ' + (alumno.apellido_materno || ''))}</div>
        <div style="font-size:0.8rem;color:var(--gray-500);">${escapeHtml(alumno.matricula)} — ${escapeHtml(alumno.carrera_clave)} ${alumno.semestre}° Sem</div>
    `;

    const select = document.getElementById('tutor-select');
    select.innerHTML = '<option value="">Sin tutor asignado</option>';
    catalogos.tutores.forEach(t => {
        select.innerHTML += `<option value="${t.id}" ${alumno.tutor_id == t.id ? 'selected' : ''}>${escapeHtml(t.nombre)} (${escapeHtml(t.rol)})</option>`;
    });

    openModal('tutor-modal');
}

async function saveTutor() {
    const btn = document.getElementById('save-tutor-btn');
    const alumnoId = document.getElementById('tutor-alumno-id').value;
    const tutorId = document.getElementById('tutor-select').value;

    setButtonLoading(btn, true);
    try {
        await apiRequest(API_DOC, 'POST', {
            action: 'asignar_tutor',
            alumno_id: parseInt(alumnoId),
            tutor_id: tutorId ? parseInt(tutorId) : null
        });
        showToast('Tutor actualizado exitosamente', 'success');
        closeModal('tutor-modal');
        loadTutorias();
    } catch(e) {}
    finally { setButtonLoading(btn, false); }
}

function filterTutorias(term) {
    const t = term.toLowerCase();
    const filtered = tutoriasData.filter(a =>
        a.nombre.toLowerCase().includes(t) ||
        a.apellido_paterno.toLowerCase().includes(t) ||
        a.matricula.toLowerCase().includes(t) ||
        (a.tutor_nombre && a.tutor_nombre.toLowerCase().includes(t))
    );
    renderTutorias(filtered);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
