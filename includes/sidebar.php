<?php
/**
 * Sidebar navigation component
 * Shows navigation items based on user permissions
 */
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
?>

<!-- Sidebar Overlay (mobile) -->
<div id="sidebar-overlay" class="sidebar-overlay"></div>

<!-- Sidebar -->
<aside id="sidebar" class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                <path d="M6 12v5c3 3 9 3 12 0v-5"/>
            </svg>
        </div>
        <div class="sidebar-brand">
            <h2>PagAlumnosP</h2>
            <span>Retención Estudiantil</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <!-- Principal -->
        <div class="nav-section">
            <div class="nav-section-title">Principal</div>

            <?php if (Auth::hasPermission('dashboard.ver')): ?>
            <a href="<?= BASE_URL ?>/index.php" class="nav-item <?= $currentPage === 'index.php' && $currentDir === 'PagAlumnosP' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                <span>Dashboard</span>
            </a>
            <?php endif; ?>

            <?php if (Auth::hasPermission('expedientes.ver')): ?>
            <a href="<?= BASE_URL ?>/admin/expedientes.php" class="nav-item <?= $currentPage === 'expedientes.php' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                </svg>
                <span>Expedientes</span>
            </a>
            <?php endif; ?>

            <?php if (Auth::hasPermission('captura.ver')): ?>
            <a href="<?= BASE_URL ?>/docente/captura.php" class="nav-item <?= $currentPage === 'captura.php' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
                <span>Captura</span>
            </a>
            <?php endif; ?>

            <?php if (Auth::hasPermission('alertas.ver')): ?>
            <a href="<?= BASE_URL ?>/admin/alertas.php" class="nav-item <?= $currentPage === 'alertas.php' ? 'active' : '' ?>" style="position:relative;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <span>Alertas</span>
                <span class="alert-badge-count" style="display:none;position:absolute;top:6px;right:12px;background:var(--danger);color:#fff;font-size:0.65rem;font-weight:700;border-radius:50%;width:18px;height:18px;align-items:center;justify-content:center;">0</span>
            </a>
            <?php endif; ?>

            <?php if (Auth::hasPermission('expedientes.ver')): ?>
            <a href="<?= BASE_URL ?>/admin/carga_estudiantes_ia.php" class="nav-item <?= $currentPage === 'carga_estudiantes_ia.php' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                <span>Carga IA</span>
            </a>
            <?php endif; ?>
        </div>

        <!-- Administración -->
        <?php if (Auth::hasPermission('usuarios.ver') || Auth::hasPermission('roles.ver')): ?>
        <div class="nav-section">
            <div class="nav-section-title">Administración</div>

            <?php if (Auth::hasPermission('usuarios.ver')): ?>
            <a href="<?= BASE_URL ?>/admin/usuarios.php" class="nav-item <?= $currentPage === 'usuarios.php' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
                <span>Usuarios</span>
            </a>
            <?php endif; ?>

            <?php if (Auth::hasPermission('roles.ver')): ?>
            <a href="<?= BASE_URL ?>/admin/roles.php" class="nav-item <?= $currentPage === 'roles.php' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
                <span>Roles y Permisos</span>
            </a>
            <?php endif; ?>

            <?php if (Auth::hasPermission('usuarios.ver')): ?>
            <a href="<?= BASE_URL ?>/admin/docentes.php" class="nav-item <?= $currentPage === 'docentes.php' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                <span>Docentes y Tutores</span>
            </a>
            <?php endif; ?>

            <?php if (Auth::hasPermission('reportes.ver')): ?>
            <a href="<?= BASE_URL ?>/admin/reportes.php" class="nav-item <?= $currentPage === 'reportes.php' ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/>
                    <polyline points="10 9 9 9 8 9"/>
                </svg>
                <span>Reportes</span>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar"><?= Auth::getInitials() ?></div>
            <div class="user-info">
                <div class="name"><?= e($user['name']) ?></div>
                <div class="role"><?= e($user['rol']) ?></div>
            </div>
        </div>
    </div>
</aside>

<!-- Main Content Wrapper -->
<main class="main-content">
    <header class="main-header">
        <div class="header-left">
            <button id="sidebar-toggle" class="sidebar-toggle" aria-label="Toggle sidebar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
            </button>
            <h1 class="page-title"><?= e($pageTitle ?? 'Dashboard') ?></h1>
        </div>
        <div class="header-right">
            <?php if (Auth::hasPermission('alertas.ver')): ?>
            <a href="<?= BASE_URL ?>/admin/alertas.php" class="header-bell" aria-label="Alertas" style="position:relative;display:flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:var(--border-radius);color:var(--gray-500);transition:all 0.2s;text-decoration:none;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20">
                    <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                </svg>
                <span class="alert-badge-count" style="display:none;position:absolute;top:2px;right:2px;background:var(--danger);color:#fff;font-size:0.6rem;font-weight:700;border-radius:50%;width:16px;height:16px;align-items:center;justify-content:center;">0</span>
            </a>
            <?php endif; ?>
            <div class="user-dropdown">
                <button class="header-user-btn" data-dropdown="user-menu" aria-label="User menu">
                    <div class="user-avatar"><?= Auth::getInitials() ?></div>
                    <span class="name"><?= e($user['name']) ?></span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div id="user-menu" class="dropdown-menu">
                    <div style="padding: 0.5rem 0.75rem; border-bottom: 1px solid var(--gray-200); margin-bottom: 0.375rem;">
                        <div style="font-size: 0.85rem; font-weight: 600; color: var(--gray-800);"><?= e($user['name']) ?></div>
                        <div style="font-size: 0.75rem; color: var(--gray-500);"><?= e($user['email']) ?></div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="<?= BASE_URL ?>/logout.php" class="dropdown-item danger">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="page-content">

<script>
// Auto-load alert badge count on every page
document.addEventListener('DOMContentLoaded', function() {
    const badges = document.querySelectorAll('.alert-badge-count');
    if (badges.length === 0) return;

    fetch('<?= BASE_URL ?>/api/api_alertas.php?action=count_pendientes', {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            badges.forEach(b => {
                b.textContent = data.count;
                b.style.display = data.count > 0 ? 'flex' : 'none';
            });
        }
    })
    .catch(() => {});
});
</script>
