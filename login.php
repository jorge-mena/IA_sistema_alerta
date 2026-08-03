<?php
/**
 * Login Page - PagAlumnosP
 * Pantalla de inicio de sesión limpia y sencilla
 */
require_once __DIR__ . '/classes/Auth.php';

// Si ya está logueado, redirigir
if (Auth::isLoggedIn()) {
    redirect('/index.php');
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Iniciar sesión en PagAlumnosP - Sistema de Retención de Alumnos">
    <meta name="csrf-token" content="<?= e($_SESSION['csrf_token']) ?>">
    <title>Iniciar Sesión | PagAlumnosP</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <!-- Header -->
            <div class="login-header">
                <div class="login-logo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                        <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                    </svg>
                </div>
                <h1>Iniciar Sesión</h1>
                <p>Sistema de Retención Estudiantil</p>
            </div>

            <!-- Flash Messages -->
            <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <?php if ($flash['type'] === 'success'): ?>
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    <?php else: ?>
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    <?php endif; ?>
                </svg>
                <?= e($flash['message']) ?>
            </div>
            <?php endif; ?>

            <!-- Error container (AJAX) -->
            <div id="login-alert" class="alert alert-error" style="display: none;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
                </svg>
                <span id="login-alert-text"></span>
            </div>

            <!-- Login Form -->
            <form id="login-form" autocomplete="on" novalidate>
                <div class="form-group" id="email-group">
                    <label for="email">Correo Electrónico</label>
                    <div class="input-wrapper">
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            placeholder="tu@correo.com"
                            autocomplete="email"
                        >
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                            <polyline points="22,6 12,13 2,6"/>
                        </svg>
                    </div>
                    <span class="field-error" id="email-error" style="display:none;"></span>
                </div>

                <div class="form-group" id="password-group">
                    <label for="password">Contraseña</label>
                    <div class="input-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="••••••••"
                            autocomplete="current-password"
                        >
                        <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <button type="button" class="toggle-password" aria-label="Toggle password visibility">
                            <svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                                <line x1="1" y1="1" x2="23" y2="23"/>
                            </svg>
                        </button>
                    </div>
                    <span class="field-error" id="password-error" style="display:none;"></span>
                </div>

                <button type="submit" class="btn btn-primary btn-full btn-lg" id="login-btn">
                    Ingresar
                </button>
            </form>

            <div style="text-align: center; margin-top: 1.5rem;">
                <p style="font-size: 0.8rem; color: var(--gray-500);">
                    PagAlumnosP &copy; <?= date('Y') ?> — Sistema de Retención Estudiantil
                </p>
            </div>
        </div>
    </div>

    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
    <script>
        const AUTH_LOGIN_URL = '<?= BASE_URL ?>/auth/login.php';
        const DASHBOARD_URL = '<?= BASE_URL ?>/index.php';
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

        document.getElementById('email')?.focus();

        // Validación
        function validateForm() {
            let isValid = true;
            const email = document.getElementById('email');
            const password = document.getElementById('password');
            const emailError = document.getElementById('email-error');
            const passwordError = document.getElementById('password-error');

            emailError.style.display = 'none';
            passwordError.style.display = 'none';
            email.style.borderColor = '';
            password.style.borderColor = '';

            if (!email.value.trim()) {
                emailError.textContent = 'El correo electrónico es requerido';
                emailError.style.display = 'block';
                email.style.borderColor = 'var(--danger)';
                isValid = false;
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
                emailError.textContent = 'Ingresa un correo electrónico válido';
                emailError.style.display = 'block';
                email.style.borderColor = 'var(--danger)';
                isValid = false;
            }

            if (!password.value) {
                passwordError.textContent = 'La contraseña es requerida';
                passwordError.style.display = 'block';
                password.style.borderColor = 'var(--danger)';
                isValid = false;
            }

            return isValid;
        }

        document.getElementById('email').addEventListener('input', function() {
            document.getElementById('email-error').style.display = 'none';
            this.style.borderColor = '';
        });
        document.getElementById('password').addEventListener('input', function() {
            document.getElementById('password-error').style.display = 'none';
            this.style.borderColor = '';
        });

        // Submit
        document.getElementById('login-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            if (!validateForm()) return;

            const btn = document.getElementById('login-btn');
            const alertDiv = document.getElementById('login-alert');
            const alertText = document.getElementById('login-alert-text');

            alertDiv.style.display = 'none';
            setButtonLoading(btn, true);

            try {
                const response = await fetch(AUTH_LOGIN_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        email: document.getElementById('email').value.trim(),
                        password: document.getElementById('password').value,
                        csrf_token: CSRF_TOKEN
                    })
                });

                const result = await response.json();

                if (result.success) {
                    alertDiv.className = 'alert alert-success';
                    alertDiv.querySelector('svg').innerHTML = '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>';
                    alertText.textContent = result.message + '. Redirigiendo...';
                    alertDiv.style.display = 'flex';

                    if (result.token) {
                        localStorage.setItem('pag_auth_token', result.token);
                    }

                    setTimeout(() => {
                        window.location.href = DASHBOARD_URL;
                    }, 800);
                } else {
                    alertDiv.className = 'alert alert-error';
                    alertDiv.querySelector('svg').innerHTML = '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>';
                    alertText.textContent = result.message;
                    alertDiv.style.display = 'flex';
                    setButtonLoading(btn, false);
                }
            } catch (error) {
                alertDiv.className = 'alert alert-error';
                alertText.textContent = 'Error de conexión. Verifica que el servidor esté activo.';
                alertDiv.style.display = 'flex';
                setButtonLoading(btn, false);
            }
        });
    </script>
</body>
</html>
