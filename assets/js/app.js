/**
 * PagAlumnosP - JavaScript Global
 * Sidebar, Toast Notifications, AJAX utilities, Modals
 */

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initDropdowns();
    initPasswordToggles();
});

/* =====================================================
   SIDEBAR
   ===================================================== */
function initSidebar() {
    const toggle = document.getElementById('sidebar-toggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', () => {
        sidebar.classList.toggle('open');
        overlay?.classList.toggle('show');
    });

    overlay?.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
    });
}

/* =====================================================
   DROPDOWNS
   ===================================================== */
function initDropdowns() {
    document.querySelectorAll('[data-dropdown]').forEach(trigger => {
        const menu = document.getElementById(trigger.dataset.dropdown);
        if (!menu) return;

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            document.querySelectorAll('.dropdown-menu.show').forEach(m => {
                if (m !== menu) m.classList.remove('show');
            });
            menu.classList.toggle('show');
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('.dropdown-menu.show').forEach(m => {
            m.classList.remove('show');
        });
    });
}

/* =====================================================
   PASSWORD TOGGLE
   ===================================================== */
function initPasswordToggles() {
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('input');
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            
            const eyeOpen = btn.querySelector('.eye-open');
            const eyeClosed = btn.querySelector('.eye-closed');
            if (eyeOpen && eyeClosed) {
                eyeOpen.style.display = isPassword ? 'none' : 'block';
                eyeClosed.style.display = isPassword ? 'block' : 'none';
            }
        });
    });
}

/* =====================================================
   TOAST NOTIFICATIONS
   ===================================================== */
function showToast(message, type = 'success', duration = 4000) {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const icons = {
        success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
        error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
        warning: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
    };

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `${icons[type] || icons.info}<span>${message}</span>`;

    toast.addEventListener('click', () => removeToast(toast));
    container.appendChild(toast);

    setTimeout(() => removeToast(toast), duration);
}

function removeToast(toast) {
    if (toast.classList.contains('hiding')) return;
    toast.classList.add('hiding');
    setTimeout(() => toast.remove(), 300);
}

/* =====================================================
   MODAL MANAGEMENT
   ===================================================== */
function openModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (!modal) return;
    modal.classList.remove('show');
    document.body.style.overflow = '';
}

// Close modal on overlay click
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay') && e.target.classList.contains('show')) {
        e.target.classList.remove('show');
        document.body.style.overflow = '';
    }
});

// Close modal on Escape
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.show').forEach(modal => {
            modal.classList.remove('show');
        });
        document.body.style.overflow = '';
    }
});

/* =====================================================
   CONFIRM DIALOG
   ===================================================== */
function confirmAction(message, callback) {
    const overlay = document.createElement('div');
    overlay.className = 'modal-overlay confirm-dialog show';
    overlay.innerHTML = `
        <div class="modal">
            <div class="modal-body" style="padding: 2rem;">
                <div class="confirm-icon danger">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                        <line x1="12" y1="9" x2="12" y2="13"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </div>
                <h3 style="color: var(--gray-900); margin-bottom: 0.5rem; text-align:center;">¿Estás seguro?</h3>
                <p class="confirm-message">${message}</p>
            </div>
            <div class="modal-footer" style="justify-content: center;">
                <button class="btn btn-secondary" id="confirm-cancel">Cancelar</button>
                <button class="btn btn-danger" id="confirm-accept">Eliminar</button>
            </div>
        </div>
    `;

    document.body.appendChild(overlay);
    document.body.style.overflow = 'hidden';

    overlay.querySelector('#confirm-cancel').addEventListener('click', () => {
        overlay.classList.remove('show');
        setTimeout(() => overlay.remove(), 300);
        document.body.style.overflow = '';
    });

    overlay.querySelector('#confirm-accept').addEventListener('click', () => {
        overlay.classList.remove('show');
        setTimeout(() => overlay.remove(), 300);
        document.body.style.overflow = '';
        callback();
    });

    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) {
            overlay.classList.remove('show');
            setTimeout(() => overlay.remove(), 300);
            document.body.style.overflow = '';
        }
    });
}

/* =====================================================
   AJAX HELPER
   ===================================================== */
async function apiRequest(url, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };

    if (data) {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        if (csrfMeta) {
            data.csrf_token = csrfMeta.content;
        }
        options.body = JSON.stringify(data);
    }

    try {
        const response = await fetch(url, options);
        const result = await response.json();
        
        if (!response.ok) {
            throw new Error(result.message || 'Error en la solicitud');
        }

        return result;
    } catch (error) {
        console.error('API Error:', error);
        showToast(error.message || 'Error de conexión', 'error');
        throw error;
    }
}

/* =====================================================
   FORM HELPERS
   ===================================================== */
function getFormData(formId) {
    const form = document.getElementById(formId);
    if (!form) return {};
    
    const data = {};
    const formData = new FormData(form);
    
    for (const [key, value] of formData.entries()) {
        if (data[key]) {
            if (!Array.isArray(data[key])) {
                data[key] = [data[key]];
            }
            data[key].push(value);
        } else {
            data[key] = value;
        }
    }
    
    return data;
}

function resetForm(formId) {
    const form = document.getElementById(formId);
    if (form) form.reset();
}

function setButtonLoading(btn, loading = true) {
    if (loading) {
        btn.classList.add('loading');
        btn.disabled = true;
    } else {
        btn.classList.remove('loading');
        btn.disabled = false;
    }
}

/* =====================================================
   UTILITY: ESCAPE HTML
   ===================================================== */
function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

/* =====================================================
   UTILITY: FORMAT DATES
   ===================================================== */
function formatDate(dateStr) {
    if (!dateStr) return '—';
    const date = new Date(dateStr);
    return date.toLocaleDateString('es-MX', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function formatDateTime(dateStr) {
    if (!dateStr) return '—';
    const date = new Date(dateStr);
    return date.toLocaleDateString('es-MX', { day: '2-digit', month: '2-digit', year: 'numeric' }) + ' ' +
           date.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
}

/* =====================================================
   SAT IA HELPERS
   ===================================================== */
const SAT_IA_STORAGE_KEY = 'pagalumnos_sat_ia_batch';

function normalizeSatMatricula(value) {
    return value === null || value === undefined ? '' : String(value).trim();
}

function readIaBatchStorage() {
    try {
        const raw = localStorage.getItem(SAT_IA_STORAGE_KEY);
        if (!raw) return { savedAt: null, sourceFile: null, results: [] };

        const parsed = JSON.parse(raw);
        if (Array.isArray(parsed)) {
            return { savedAt: null, sourceFile: null, results: parsed };
        }

        return {
            savedAt: parsed.savedAt || null,
            sourceFile: parsed.sourceFile || null,
            results: Array.isArray(parsed.results) ? parsed.results : []
        };
    } catch (error) {
        console.error('Error leyendo resultados IA:', error);
        return { savedAt: null, sourceFile: null, results: [] };
    }
}

function saveIaBatchResults(results, meta = {}) {
    const payload = {
        savedAt: meta.savedAt || new Date().toISOString(),
        sourceFile: meta.sourceFile || null,
        results: Array.isArray(results) ? results : []
    };

    localStorage.setItem(SAT_IA_STORAGE_KEY, JSON.stringify(payload));
    window.dispatchEvent(new CustomEvent('sat:ia-results-updated', { detail: payload }));
    return payload;
}

function clearIaBatchResults() {
    localStorage.removeItem(SAT_IA_STORAGE_KEY);
    window.dispatchEvent(new CustomEvent('sat:ia-results-updated', { detail: null }));
}

function getIaBatchResults() {
    return readIaBatchStorage().results;
}

function getIaBatchSummary() {
    const payload = readIaBatchStorage();
    const total = payload.results.length;
    const alto = payload.results.filter(item => normalizeRiskLevel(item.riesgo_predicho) === 'alto').length;
    return {
        savedAt: payload.savedAt,
        sourceFile: payload.sourceFile,
        total,
        alto
    };
}

function getIaResultByMatricula(matricula) {
    const normalized = normalizeSatMatricula(matricula);
    if (!normalized) return null;

    return getIaBatchResults().find(item => normalizeSatMatricula(item.matricula) === normalized) || null;
}

function normalizeRiskLevel(value) {
    const risk = normalizeSatMatricula(value).toLowerCase();
    if (['bajo', 'low'].includes(risk)) return 'bajo';
    if (['medio', 'medium'].includes(risk)) return 'medio';
    if (['alto', 'high'].includes(risk)) return 'alto';
    return risk;
}

function formatIaFactors(item) {
    if (!item) return [];
    return [item.factor_clave_1, item.factor_clave_2, item.factor_clave_3]
        .filter(Boolean)
        .map(factor => String(factor));
}

function formatIaSavedAt(dateStr) {
    if (!dateStr) return 'Sin fecha';
    const date = new Date(dateStr);
    if (Number.isNaN(date.getTime())) return 'Sin fecha';
    return date.toLocaleString('es-MX', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

window.SATIA = {
    saveIaBatchResults,
    clearIaBatchResults,
    getIaBatchResults,
    getIaBatchSummary,
    getIaResultByMatricula,
    formatIaFactors,
    formatIaSavedAt,
    normalizeSatMatricula,
    normalizeRiskLevel
};
