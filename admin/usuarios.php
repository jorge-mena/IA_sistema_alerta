<?php
/**
 * Gestión de Usuarios - PagAlumnosP
 * Panel de administración de usuarios
 */
$pageTitle = 'Gestión de Usuarios';
require_once __DIR__ . '/../includes/header.php';
Auth::requirePermission('usuarios.ver');
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Toolbar -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="search-bar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input type="text" id="search-users" placeholder="Buscar usuarios...">
        </div>
    </div>
    <div class="toolbar-right">
        <?php if (Auth::hasPermission('usuarios.crear')): ?>
        <button class="btn btn-primary" onclick="openUserModal()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="8.5" cy="7" r="4"/>
                <line x1="20" y1="8" x2="20" y2="14"/>
                <line x1="23" y1="11" x2="17" y2="11"/>
            </svg>
            Nuevo Usuario
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Users Table Card -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <div class="table-wrapper">
            <table id="users-table">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Último acceso</th>
                        <th>Registrado</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="users-tbody">
                    <tr><td colspan="6" class="text-center" style="padding: 2rem; color: var(--gray-500);">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- User Modal -->
<div id="user-modal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title" id="user-modal-title">Nuevo Usuario</h3>
            <button class="modal-close" onclick="closeModal('user-modal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <form id="user-form">
                <input type="hidden" id="user-id" name="id">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group no-icon">
                        <label for="user-nombre">Nombre *</label>
                        <input type="text" id="user-nombre" name="nombre" placeholder="Nombre" required>
                    </div>
                    <div class="form-group no-icon">
                        <label for="user-apellido">Apellido *</label>
                        <input type="text" id="user-apellido" name="apellido" placeholder="Apellido" required>
                    </div>
                </div>
                
                <div class="form-group no-icon">
                    <label for="user-email">Correo Electrónico *</label>
                    <input type="email" id="user-email" name="email" placeholder="correo@ejemplo.com" required>
                </div>
                
                <div class="form-group no-icon">
                    <label for="user-password">
                        Contraseña <span id="password-hint">*</span>
                    </label>
                    <input type="password" id="user-password" name="password" placeholder="Mínimo 6 caracteres">
                    <p id="password-edit-hint" style="display:none; font-size:0.75rem; color:var(--gray-500); margin-top:0.25rem;">Dejar vacío para mantener la contraseña actual</p>
                </div>
                
                <div class="form-group no-icon">
                    <label for="user-rol">Rol *</label>
                    <select id="user-rol" name="rol_id" required style="width:100%;padding:0.625rem 0.875rem;background:#fff;border:1px solid var(--gray-300);border-radius:var(--border-radius);color:var(--gray-700);font-size:0.875rem;">
                        <option value="">Seleccionar rol...</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('user-modal')">Cancelar</button>
            <button class="btn btn-primary" id="save-user-btn" onclick="saveUser()">Guardar Usuario</button>
        </div>
    </div>
</div>

<script>
const API_URL = '<?= BASE_URL ?>/api/api_usuarios.php';
let usersData = [];
let rolesData = [];
const currentUserId = <?= (int)$_SESSION['user_id'] ?>;

document.addEventListener('DOMContentLoaded', () => {
    loadUsers();
    document.getElementById('search-users').addEventListener('input', (e) => {
        filterUsers(e.target.value);
    });
});

async function loadUsers() {
    try {
        const result = await apiRequest(API_URL);
        usersData = result.data;
        rolesData = result.roles;
        renderUsers(usersData);
        populateRolesSelect();
    } catch (error) {
        document.getElementById('users-tbody').innerHTML = 
            '<tr><td colspan="6" class="text-center" style="padding:2rem;color:var(--danger);">Error al cargar usuarios</td></tr>';
    }
}

function populateRolesSelect() {
    const select = document.getElementById('user-rol');
    select.innerHTML = '<option value="">Seleccionar rol...</option>';
    rolesData.forEach(role => {
        select.innerHTML += `<option value="${role.id}">${escapeHtml(role.nombre)}</option>`;
    });
}

function renderUsers(users) {
    const tbody = document.getElementById('users-tbody');
    
    if (users.length === 0) {
        tbody.innerHTML = `
            <tr><td colspan="6">
                <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <h3>No hay usuarios</h3>
                    <p>Crea un nuevo usuario para comenzar</p>
                </div>
            </td></tr>`;
        return;
    }

    tbody.innerHTML = users.map(user => {
        const initials = (user.nombre[0] || '') + (user.apellido[0] || '');
        const isSelf = user.id == currentUserId;
        
        return `
        <tr>
            <td>
                <div style="display:flex;align-items:center;gap:0.75rem;">
                    <div class="user-avatar" style="width:36px;height:36px;font-size:0.75rem;">
                        ${initials.toUpperCase()}
                    </div>
                    <div>
                        <div style="font-weight:500;color:var(--gray-800);">
                            ${escapeHtml(user.nombre + ' ' + user.apellido)}
                            ${isSelf ? '<span style="font-size:0.7rem;color:var(--primary-600);margin-left:0.25rem;">(Tú)</span>' : ''}
                        </div>
                        <div style="font-size:0.75rem;color:var(--gray-500);">${escapeHtml(user.email)}</div>
                    </div>
                </div>
            </td>
            <td><span class="badge badge-primary">${escapeHtml(user.rol_nombre)}</span></td>
            <td>
                ${user.activo 
                    ? '<span class="badge badge-success badge-dot">Activo</span>' 
                    : '<span class="badge badge-danger badge-dot">Inactivo</span>'}
            </td>
            <td>${user.ultimo_acceso ? formatDateTime(user.ultimo_acceso) : '<span style="color:var(--gray-400);">Nunca</span>'}</td>
            <td>${formatDate(user.created_at)}</td>
            <td style="text-align:right;">
                <div style="display:flex;gap:0.375rem;justify-content:flex-end;">
                    <?php if (Auth::hasPermission('usuarios.editar')): ?>
                    <button class="btn btn-ghost btn-sm" onclick="toggleUserStatus(${user.id}, ${user.activo ? 0 : 1})" title="${user.activo ? 'Desactivar' : 'Activar'}">
                        ${user.activo 
                            ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>'
                            : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>'}
                    </button>
                    <button class="btn btn-ghost btn-sm" onclick="editUser(${user.id})" title="Editar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    </button>
                    <?php endif; ?>
                    <?php if (Auth::hasPermission('usuarios.eliminar')): ?>
                    ${!isSelf ? `<button class="btn btn-ghost btn-sm" onclick="deleteUser(${user.id}, '${escapeHtml(user.nombre + ' ' + user.apellido)}')" title="Eliminar" style="color:var(--danger);">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </button>` : ''}
                    <?php endif; ?>
                </div>
            </td>
        </tr>`;
    }).join('');
}

function openUserModal(id = null) {
    document.getElementById('user-modal-title').textContent = id ? 'Editar Usuario' : 'Nuevo Usuario';
    document.getElementById('user-id').value = '';
    document.getElementById('user-nombre').value = '';
    document.getElementById('user-apellido').value = '';
    document.getElementById('user-email').value = '';
    document.getElementById('user-password').value = '';
    document.getElementById('user-rol').value = '';
    
    const hint = document.getElementById('password-hint');
    const editHint = document.getElementById('password-edit-hint');
    if (id) {
        hint.textContent = '';
        editHint.style.display = 'block';
    } else {
        hint.textContent = '*';
        editHint.style.display = 'none';
    }
    
    openModal('user-modal');
}

async function editUser(id) {
    try {
        const result = await apiRequest(`${API_URL}?id=${id}`);
        const user = result.data;
        openUserModal(id);
        document.getElementById('user-id').value = user.id;
        document.getElementById('user-nombre').value = user.nombre;
        document.getElementById('user-apellido').value = user.apellido;
        document.getElementById('user-email').value = user.email;
        document.getElementById('user-rol').value = user.rol_id;
    } catch (error) {
        showToast('Error al cargar el usuario', 'error');
    }
}

async function saveUser() {
    const btn = document.getElementById('save-user-btn');
    const id = document.getElementById('user-id').value;
    const nombre = document.getElementById('user-nombre').value.trim();
    const apellido = document.getElementById('user-apellido').value.trim();
    const email = document.getElementById('user-email').value.trim();
    const password = document.getElementById('user-password').value;
    const rolId = document.getElementById('user-rol').value;
    
    if (!nombre || !apellido || !email || !rolId) {
        showToast('Por favor complete todos los campos requeridos', 'warning');
        return;
    }
    if (!id && !password) {
        showToast('La contraseña es requerida para nuevos usuarios', 'warning');
        return;
    }
    if (password && password.length < 6) {
        showToast('La contraseña debe tener al menos 6 caracteres', 'warning');
        return;
    }
    
    setButtonLoading(btn, true);
    
    try {
        const data = { nombre, apellido, email, rol_id: parseInt(rolId) };
        if (id) data.id = parseInt(id);
        if (password) data.password = password;
        
        await apiRequest(API_URL, id ? 'PUT' : 'POST', data);
        showToast(id ? 'Usuario actualizado exitosamente' : 'Usuario creado exitosamente', 'success');
        closeModal('user-modal');
        loadUsers();
    } catch (error) {}
    finally { setButtonLoading(btn, false); }
}

async function toggleUserStatus(id, newStatus) {
    try {
        await apiRequest(API_URL, 'PUT', { id, activo: newStatus });
        showToast(newStatus ? 'Usuario activado' : 'Usuario desactivado', 'success');
        loadUsers();
    } catch (error) {}
}

function deleteUser(id, nombre) {
    confirmAction(`Se eliminará al usuario "${nombre}" y todo su historial. Esta acción no se puede deshacer.`, async () => {
        try {
            await apiRequest(API_URL, 'DELETE', { id });
            showToast('Usuario eliminado exitosamente', 'success');
            loadUsers();
        } catch (error) {}
    });
}

function filterUsers(term) {
    const t = term.toLowerCase();
    const filtered = usersData.filter(u => 
        u.nombre.toLowerCase().includes(t) ||
        u.apellido.toLowerCase().includes(t) ||
        u.email.toLowerCase().includes(t) ||
        u.rol_nombre.toLowerCase().includes(t)
    );
    renderUsers(filtered);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
