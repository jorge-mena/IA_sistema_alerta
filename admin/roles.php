<?php
/**
 * Gestión de Roles y Permisos - PagAlumnosP
 */
$pageTitle = 'Roles y Permisos';
require_once __DIR__ . '/../includes/header.php';
Auth::requirePermission('roles.ver');
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Toolbar -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="search-bar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="search-roles" placeholder="Buscar roles...">
        </div>
    </div>
    <div class="toolbar-right">
        <?php if (Auth::hasPermission('roles.crear')): ?>
        <button class="btn btn-primary" onclick="openRoleModal()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nuevo Rol
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Roles Table -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Rol</th>
                        <th>Descripción</th>
                        <th>Usuarios</th>
                        <th>Creado</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="roles-tbody">
                    <tr><td colspan="5" class="text-center" style="padding: 2rem; color: var(--gray-500);">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Role Modal -->
<div id="role-modal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="role-modal-title">Nuevo Rol</h3>
            <button class="modal-close" onclick="closeModal('role-modal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <form id="role-form">
                <input type="hidden" id="role-id" name="id">
                <div class="form-group no-icon">
                    <label for="role-nombre">Nombre del Rol *</label>
                    <input type="text" id="role-nombre" name="nombre" placeholder="Ej: Coordinador" required>
                </div>
                <div class="form-group no-icon">
                    <label for="role-descripcion">Descripción</label>
                    <textarea id="role-descripcion" name="descripcion" rows="2" placeholder="Descripción breve del rol..." style="width:100%;padding:0.625rem 0.875rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);color:var(--gray-700);font-size:0.875rem;resize:vertical;font-family:inherit;"></textarea>
                </div>
                <h4 style="font-size: 0.9rem; font-weight: 600; color: var(--gray-700); margin: 1.25rem 0 0.75rem;">Permisos</h4>
                <div id="permissions-container"></div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('role-modal')">Cancelar</button>
            <button class="btn btn-primary" id="save-role-btn" onclick="saveRole()">Guardar Rol</button>
        </div>
    </div>
</div>

<script>
const API_URL = '<?= BASE_URL ?>/api/api_roles.php';
let allPermissions = {};
let rolesData = [];

document.addEventListener('DOMContentLoaded', () => {
    loadRoles();
    document.getElementById('search-roles').addEventListener('input', (e) => {
        filterRoles(e.target.value);
    });
});

async function loadRoles() {
    try {
        const result = await apiRequest(API_URL);
        rolesData = result.data;
        allPermissions = result.permisos;
        renderRoles(rolesData);
        renderPermissions();
    } catch (error) {
        document.getElementById('roles-tbody').innerHTML = 
            '<tr><td colspan="5" class="text-center" style="padding:2rem;color:var(--danger);">Error al cargar roles</td></tr>';
    }
}

function renderRoles(roles) {
    const tbody = document.getElementById('roles-tbody');
    if (roles.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5"><div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <h3>No hay roles</h3><p>Crea un nuevo rol para comenzar</p>
        </div></td></tr>`;
        return;
    }

    tbody.innerHTML = roles.map(role => `
        <tr>
            <td>
                <div style="display:flex;align-items:center;gap:0.75rem;">
                    <div style="width:36px;height:36px;border-radius:var(--border-radius);background:var(--primary-50);display:flex;align-items:center;justify-content:center;color:var(--primary-600);">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    <span style="font-weight:600;color:var(--gray-800);">${escapeHtml(role.nombre)}</span>
                </div>
            </td>
            <td>${escapeHtml(role.descripcion || '—')}</td>
            <td><span class="badge badge-info">${role.total_usuarios} usuario${role.total_usuarios != 1 ? 's' : ''}</span></td>
            <td>${formatDate(role.created_at)}</td>
            <td style="text-align:right;">
                <div style="display:flex;gap:0.5rem;justify-content:flex-end;">
                    <?php if (Auth::hasPermission('roles.editar')): ?>
                    <button class="btn btn-ghost btn-sm" onclick="editRole(${role.id})" title="Editar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Editar
                    </button>
                    <?php endif; ?>
                    <?php if (Auth::hasPermission('roles.eliminar')): ?>
                    <button class="btn btn-ghost btn-sm" onclick="deleteRole(${role.id}, '${escapeHtml(role.nombre)}')" title="Eliminar" style="color:var(--danger);">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        Eliminar
                    </button>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    `).join('');
}

function renderPermissions() {
    const container = document.getElementById('permissions-container');
    let html = '';
    for (const [modulo, permisos] of Object.entries(allPermissions)) {
        html += `
            <div class="permissions-group">
                <div class="permissions-group-title">${escapeHtml(modulo)}</div>
                <div class="permissions-list">
                    ${permisos.map(p => `
                        <div class="permission-item">
                            <input type="checkbox" id="perm-${p.id}" name="permisos[]" value="${p.id}" style="accent-color:var(--primary-600);width:16px;height:16px;">
                            <label for="perm-${p.id}">${escapeHtml(p.descripcion || p.nombre)}</label>
                        </div>
                    `).join('')}
                </div>
            </div>`;
    }
    container.innerHTML = html;
}

function openRoleModal(id = null) {
    document.getElementById('role-modal-title').textContent = id ? 'Editar Rol' : 'Nuevo Rol';
    document.getElementById('role-id').value = '';
    document.getElementById('role-nombre').value = '';
    document.getElementById('role-descripcion').value = '';
    document.querySelectorAll('#permissions-container input[type="checkbox"]').forEach(cb => cb.checked = false);
    openModal('role-modal');
}

async function editRole(id) {
    try {
        const result = await apiRequest(`${API_URL}?id=${id}`);
        const role = result.data;
        openRoleModal(id);
        document.getElementById('role-id').value = role.id;
        document.getElementById('role-nombre').value = role.nombre;
        document.getElementById('role-descripcion').value = role.descripcion || '';
        role.permiso_ids.forEach(pid => {
            const cb = document.getElementById(`perm-${pid}`);
            if (cb) cb.checked = true;
        });
    } catch (error) {
        showToast('Error al cargar el rol', 'error');
    }
}

async function saveRole() {
    const btn = document.getElementById('save-role-btn');
    const id = document.getElementById('role-id').value;
    const nombre = document.getElementById('role-nombre').value.trim();
    const descripcion = document.getElementById('role-descripcion').value.trim();
    
    if (!nombre) { showToast('El nombre del rol es requerido', 'warning'); return; }
    
    const permisos = [];
    document.querySelectorAll('#permissions-container input[type="checkbox"]:checked').forEach(cb => {
        permisos.push(parseInt(cb.value));
    });
    
    setButtonLoading(btn, true);
    try {
        const data = { nombre, descripcion, permisos };
        if (id) data.id = parseInt(id);
        await apiRequest(API_URL, id ? 'PUT' : 'POST', data);
        showToast(id ? 'Rol actualizado exitosamente' : 'Rol creado exitosamente', 'success');
        closeModal('role-modal');
        loadRoles();
    } catch (error) {}
    finally { setButtonLoading(btn, false); }
}

function deleteRole(id, nombre) {
    confirmAction(`Se eliminará el rol "${nombre}" y todos sus permisos asociados.`, async () => {
        try {
            await apiRequest(API_URL, 'DELETE', { id });
            showToast('Rol eliminado exitosamente', 'success');
            loadRoles();
        } catch (error) {}
    });
}

function filterRoles(term) {
    const filtered = rolesData.filter(r => 
        r.nombre.toLowerCase().includes(term.toLowerCase()) ||
        (r.descripcion && r.descripcion.toLowerCase().includes(term.toLowerCase()))
    );
    renderRoles(filtered);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
