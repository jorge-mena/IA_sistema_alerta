<?php
/**
 * Captura de Calificaciones y Asistencias - PagAlumnosP
 * Interfaz para docentes
 */
$pageTitle = 'Captura de Calificaciones y Asistencias';
require_once __DIR__ . '/../includes/header.php';
Auth::requirePermission('captura.ver');
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Selector de grupo y materia -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body">
        <div class="capture-header">
            <div class="form-group no-icon">
                <label for="select-asignacion">Grupo / Materia</label>
                <select id="select-asignacion" onchange="onAsignacionChange()" style="width:100%;padding:0.5rem 0.75rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.85rem;color:var(--gray-700);min-width:300px;">
                    <option value="">Seleccionar asignación...</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Tabs -->
<div id="capture-area" style="display:none;">
    <div class="tabs">
        <button class="tab-btn active" data-tab="asistencias" onclick="switchTab('asistencias')">
            Asistencias
        </button>
        <button class="tab-btn" data-tab="calificaciones" onclick="switchTab('calificaciones')">
            Calificaciones
        </button>
    </div>

    <!-- Tab: Asistencias -->
    <div id="tab-asistencias" class="tab-content active">
        <div class="card">
            <div class="card-body">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:0.75rem;">
                    <div class="form-group no-icon" style="margin-bottom:0;">
                        <label for="asist-fecha">Fecha</label>
                        <input type="date" id="asist-fecha" value="<?= date('Y-m-d') ?>" onchange="loadAsistencias()" style="padding:0.5rem 0.75rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.85rem;color:var(--gray-700);">
                    </div>
                    <button class="btn btn-primary" id="save-asist-btn" onclick="saveAsistencias()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Guardar Asistencias
                    </button>
                </div>
                <div class="table-wrapper">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Matrícula</th>
                                <th>Alumno</th>
                                <th>Asistencia</th>
                            </tr>
                        </thead>
                        <tbody id="asist-tbody">
                            <tr><td colspan="4" class="text-center" style="padding:2rem;color:var(--gray-500);">Seleccione una asignación</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab: Calificaciones -->
    <div id="tab-calificaciones" class="tab-content">
        <div class="card">
            <div class="card-body">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:0.75rem;">
                    <div class="form-group no-icon" style="margin-bottom:0;">
                        <label for="cal-parcial">Parcial</label>
                        <select id="cal-parcial" onchange="loadCalificaciones()" style="padding:0.5rem 0.75rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);font-size:0.85rem;color:var(--gray-700);">
                            <option value="1">Parcial 1</option>
                            <option value="2">Parcial 2</option>
                            <option value="3">Parcial 3</option>
                        </select>
                    </div>
                    <button class="btn btn-primary" id="save-cal-btn" onclick="saveCalificaciones()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Guardar Calificaciones
                    </button>
                </div>
                <div class="table-wrapper">
                    <table class="grades-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Matrícula</th>
                                <th>Alumno</th>
                                <th>Calificación</th>
                            </tr>
                        </thead>
                        <tbody id="cal-tbody">
                            <tr><td colspan="4" class="text-center" style="padding:2rem;color:var(--gray-500);">Seleccione una asignación</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const API_CAP = '<?= BASE_URL ?>/api/api_captura.php';
let asignaciones = [];
let alumnosGrupo = [];
let currentAsignacion = null;

document.addEventListener('DOMContentLoaded', loadAsignaciones);

async function loadAsignaciones() {
    try {
        const result = await apiRequest(`${API_CAP}?action=mis_asignaciones`);
        asignaciones = result.data;
        
        const select = document.getElementById('select-asignacion');
        select.innerHTML = '<option value="">Seleccionar asignación...</option>';
        asignaciones.forEach((a, i) => {
            const label = `${a.carrera_clave} ${a.semestre}° "${a.grupo_nombre}" (${a.turno}) — ${a.materia_nombre}`;
            select.innerHTML += `<option value="${i}">${escapeHtml(label)}</option>`;
        });
    } catch(e) {
        showToast('Error al cargar asignaciones', 'error');
    }
}

async function onAsignacionChange() {
    const idx = document.getElementById('select-asignacion').value;
    if (idx === '') {
        document.getElementById('capture-area').style.display = 'none';
        return;
    }
    
    currentAsignacion = asignaciones[parseInt(idx)];
    document.getElementById('capture-area').style.display = 'block';
    
    // Cargar alumnos del grupo
    try {
        const result = await apiRequest(`${API_CAP}?action=alumnos_grupo&grupo_id=${currentAsignacion.grupo_id}`);
        alumnosGrupo = result.data;
        loadAsistencias();
        loadCalificaciones();
    } catch(e) {
        showToast('Error al cargar alumnos', 'error');
    }
}

function switchTab(tab) {
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.tab === tab);
    });
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.toggle('active', content.id === `tab-${tab}`);
    });
}

// ── Asistencias ──
async function loadAsistencias() {
    if (!currentAsignacion || !alumnosGrupo.length) return;
    
    const fecha = document.getElementById('asist-fecha').value;
    
    // Get existing attendance for this date
    let existing = {};
    try {
        const result = await apiRequest(`${API_CAP}?action=asistencias&grupo_id=${currentAsignacion.grupo_id}&materia_id=${currentAsignacion.materia_id}&fecha=${fecha}`);
        result.data.forEach(a => { existing[a.alumno_id] = a.estado; });
    } catch(e) {}
    
    const tbody = document.getElementById('asist-tbody');
    tbody.innerHTML = alumnosGrupo.map((a, i) => {
        const estado = existing[a.id] || '';
        return `
        <tr>
            <td>${i + 1}</td>
            <td style="font-size:0.8rem;color:var(--gray-500);">${escapeHtml(a.matricula)}</td>
            <td style="font-weight:500;color:var(--gray-800);">${escapeHtml(a.apellido_paterno + ' ' + (a.apellido_materno || '') + ' ' + a.nombre)}</td>
            <td>
                <div class="radio-group">
                    <label><input type="radio" name="asist-${a.id}" value="presente" ${estado === 'presente' ? 'checked' : ''}> Presente</label>
                    <label><input type="radio" name="asist-${a.id}" value="ausente" ${estado === 'ausente' ? 'checked' : ''}> Ausente</label>
                    <label><input type="radio" name="asist-${a.id}" value="justificado" ${estado === 'justificado' ? 'checked' : ''}> Justificado</label>
                </div>
            </td>
        </tr>`;
    }).join('');
}

async function saveAsistencias() {
    const btn = document.getElementById('save-asist-btn');
    const fecha = document.getElementById('asist-fecha').value;
    
    const registros = [];
    alumnosGrupo.forEach(a => {
        const radio = document.querySelector(`input[name="asist-${a.id}"]:checked`);
        if (radio) {
            registros.push({ alumno_id: a.id, estado: radio.value });
        }
    });
    
    if (registros.length === 0) {
        showToast('No hay asistencias marcadas para guardar', 'warning');
        return;
    }
    
    setButtonLoading(btn, true);
    try {
        await apiRequest(API_CAP, 'POST', {
            action: 'guardar_asistencias',
            materia_id: currentAsignacion.materia_id,
            fecha: fecha,
            registros: registros
        });
        showToast('Asistencias guardadas exitosamente', 'success');
    } catch(e) {}
    finally { setButtonLoading(btn, false); }
}

// ── Calificaciones ──
async function loadCalificaciones() {
    if (!currentAsignacion || !alumnosGrupo.length) return;
    
    const parcial = document.getElementById('cal-parcial').value;
    
    // Get existing grades
    let existing = {};
    try {
        const result = await apiRequest(`${API_CAP}?action=calificaciones&grupo_id=${currentAsignacion.grupo_id}&materia_id=${currentAsignacion.materia_id}`);
        result.data.forEach(c => {
            if (c.parcial == parcial) {
                existing[c.alumno_id] = c.calificacion;
            }
        });
    } catch(e) {}
    
    const tbody = document.getElementById('cal-tbody');
    tbody.innerHTML = alumnosGrupo.map((a, i) => {
        const cal = existing[a.id] ?? '';
        return `
        <tr>
            <td>${i + 1}</td>
            <td style="font-size:0.8rem;color:var(--gray-500);">${escapeHtml(a.matricula)}</td>
            <td style="font-weight:500;color:var(--gray-800);">${escapeHtml(a.apellido_paterno + ' ' + (a.apellido_materno || '') + ' ' + a.nombre)}</td>
            <td>
                <input type="number" class="grade-input" id="cal-${a.id}" 
                    min="0" max="100" step="0.1" 
                    value="${cal}" placeholder="—">
            </td>
        </tr>`;
    }).join('');
}

async function saveCalificaciones() {
    const btn = document.getElementById('save-cal-btn');
    const parcial = document.getElementById('cal-parcial').value;
    
    const registros = [];
    alumnosGrupo.forEach(a => {
        const input = document.getElementById(`cal-${a.id}`);
        if (input && input.value !== '') {
            registros.push({ alumno_id: a.id, calificacion: parseFloat(input.value) });
        }
    });
    
    if (registros.length === 0) {
        showToast('No hay calificaciones para guardar', 'warning');
        return;
    }
    
    setButtonLoading(btn, true);
    try {
        await apiRequest(API_CAP, 'POST', {
            action: 'guardar_calificaciones',
            materia_id: currentAsignacion.materia_id,
            parcial: parseInt(parcial),
            registros: registros
        });
        showToast('Calificaciones guardadas exitosamente', 'success');
    } catch(e) {}
    finally { setButtonLoading(btn, false); }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
