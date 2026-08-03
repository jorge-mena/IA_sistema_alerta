<?php
/**
 * Carga de Excel IA - PagAlumnosP
 * Subida de archivos .xlsx y visualización de predicciones del microservicio SAT
 */
$pageTitle = 'Carga IA';
require_once __DIR__ . '/../includes/header.php';
Auth::requirePermission('expedientes.ver');
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="toolbar">
    <div class="toolbar-left">
        <div class="filter-bar">
            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/index.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="15 18 9 12 15 6"/></svg>
                Volver al Dashboard
            </a>
        </div>
    </div>
    <div class="toolbar-right">
        <button class="btn btn-secondary btn-sm" id="clear-ia-btn" type="button" onclick="clearIaBatch()">
            Limpiar lote guardado
        </button>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <div class="card-body">
        <div class="upload-panel">
            <form id="ia-upload-form" class="upload-dropzone">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;margin-bottom:1rem;">
                    <div>
                        <h3 class="chart-title" style="margin-bottom:0.35rem;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Carga de Archivo Excel IA
                        </h3>
                        <div class="upload-help">Sube un archivo .xlsx con la matrícula y las columnas del SAT. El microservicio devolverá el nivel de riesgo por alumno y los 3 factores principales.</div>
                    </div>
                    <span class="badge badge-info badge-dot">FastAPI · Puerto 8000</span>
                </div>

                <div class="form-group no-icon" style="margin-bottom:1rem;">
                    <label for="ia-file">Archivo .xlsx *</label>
                    <input type="file" id="ia-file" accept=".xlsx" required>
                </div>

                <div style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:center;">
                    <button class="btn btn-primary" id="ia-submit-btn" type="submit">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M12 19V5"/><polyline points="5 12 12 5 19 12"/></svg>
                        Procesar Excel
                    </button>
                    <span class="ia-inline-note">Solo se aceptan archivos .xlsx. El resultado se guarda en el navegador para reutilizarlo en el dashboard.</span>
                </div>
            </form>

            <div class="upload-summary">
                <div class="upload-summary-item">
                    <div class="label">Total registros</div>
                    <div class="value" id="upload-total">0</div>
                </div>
                <div class="upload-summary-item">
                    <div class="label">Riesgo alto</div>
                    <div class="value" id="upload-alto" style="color:var(--risk-high);">0</div>
                </div>
                <div class="upload-summary-item">
                    <div class="label">Última carga</div>
                    <div class="value" id="upload-fecha" style="font-size:1rem;font-weight:600;">Sin cargar</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Matrícula</th>
                        <th>Riesgo Predicho</th>
                        <th>Factor 1</th>
                        <th>Factor 2</th>
                        <th>Factor 3</th>
                        <th style="text-align:right;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="ia-resultados-tbody">
                    <tr><td colspan="6" class="text-center" style="padding:2rem;color:var(--gray-500);">No hay resultados cargados</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="ia-result-modal" class="modal-overlay">
    <div class="modal" style="max-width:560px;">
        <div class="modal-header">
            <h3 class="modal-title">Detalle de predicción IA</h3>
            <button class="modal-close" onclick="closeModal('ia-result-modal')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div id="ia-result-modal-title" style="font-weight:600;color:var(--gray-800);margin-bottom:0.75rem;"></div>
            <div id="ia-result-modal-risk" style="margin-bottom:1rem;"></div>
            <div class="ia-factor-list" id="ia-result-modal-factors"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('ia-result-modal')">Cerrar</button>
        </div>
    </div>
</div>

<script>
const FASTAPI_IA = 'http://localhost:8000/api/ia/predecir-lote';
let iaResults = [];

document.addEventListener('DOMContentLoaded', () => {
    restoreIaBatch();
    document.getElementById('ia-upload-form').addEventListener('submit', procesarExcelIA);
});

function restoreIaBatch() {
    const stored = window.SATIA.getIaBatchSummary();
    const results = window.SATIA.getIaBatchResults();
    iaResults = results;
    updateUploadSummary(stored);
    renderIaTable(results);
}

function updateUploadSummary(summary) {
    document.getElementById('upload-total').textContent = summary.total || 0;
    document.getElementById('upload-alto').textContent = summary.alto || 0;
    document.getElementById('upload-fecha').textContent = summary.savedAt ? window.SATIA.formatIaSavedAt(summary.savedAt) : 'Sin cargar';
}

function riskBadgeClass(risk) {
    const normalized = window.SATIA.normalizeRiskLevel(risk);
    if (normalized === 'alto') return 'badge-risk-high';
    if (normalized === 'medio') return 'badge-risk-medium';
    return 'badge-risk-low';
}

function renderIaTable(results) {
    const tbody = document.getElementById('ia-resultados-tbody');
    if (!results || results.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center" style="padding:2rem;color:var(--gray-500);">No hay resultados cargados</td></tr>';
        return;
    }

    tbody.innerHTML = results.map(item => {
        const factors = window.SATIA.formatIaFactors(item);
        return `
            <tr>
                <td><strong style="color:var(--gray-800);">${escapeHtml(String(item.matricula ?? '—'))}</strong></td>
                <td><span class="badge ${riskBadgeClass(item.riesgo_predicho)} badge-dot">${escapeHtml(String(item.riesgo_predicho ?? '—'))}</span></td>
                <td>${escapeHtml(factors[0] || '—')}</td>
                <td>${escapeHtml(factors[1] || '—')}</td>
                <td>${escapeHtml(factors[2] || '—')}</td>
                <td style="text-align:right;">
                    <button class="btn btn-ghost btn-sm" type="button" onclick="openIaResultModal('${escapeHtml(String(item.matricula ?? ''))}')" title="Ver detalle completo">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                        Ver
                    </button>
                </td>
            </tr>`;
    }).join('');
}

async function procesarExcelIA(event) {
    event.preventDefault();
    const input = document.getElementById('ia-file');
    const file = input.files[0];
    const btn = document.getElementById('ia-submit-btn');

    if (!file) {
        showToast('Selecciona un archivo .xlsx', 'warning');
        return;
    }

    if (!file.name.toLowerCase().endsWith('.xlsx')) {
        showToast('Solo se permiten archivos .xlsx', 'error');
        return;
    }

    const formData = new FormData();
    formData.append('file', file);

    setButtonLoading(btn, true);
    try {
        const response = await fetch(FASTAPI_IA, {
            method: 'POST',
            body: formData,
            mode: 'cors'
        });
        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.detail || result.message || 'No se pudo procesar el archivo');
        }

        iaResults = result.resultados || [];
        window.SATIA.saveIaBatchResults(iaResults, {
            savedAt: new Date().toISOString(),
            sourceFile: file.name
        });

        updateUploadSummary({
            total: iaResults.length,
            alto: iaResults.filter(item => window.SATIA.normalizeRiskLevel(item.riesgo_predicho) === 'alto').length,
            savedAt: new Date().toISOString(),
            sourceFile: file.name
        });
        renderIaTable(iaResults);
        showToast(`Archivo procesado: ${result.total_registros} registros`, 'success');
    } catch (error) {
        console.error(error);
        showToast(error.message || 'Error al procesar el archivo', 'error');
    } finally {
        setButtonLoading(btn, false);
    }
}

function openIaResultModal(matricula) {
    const result = iaResults.find(item => window.SATIA.normalizeSatMatricula(item.matricula) === window.SATIA.normalizeSatMatricula(matricula));
    if (!result) return;

    const factors = window.SATIA.formatIaFactors(result);
    document.getElementById('ia-result-modal-title').textContent = `Matrícula: ${result.matricula}`;
    document.getElementById('ia-result-modal-risk').innerHTML = `<span class="ia-risk-pill ${window.SATIA.normalizeRiskLevel(result.riesgo_predicho)}">${escapeHtml(String(result.riesgo_predicho ?? '—'))}</span>`;
    document.getElementById('ia-result-modal-factors').innerHTML = factors.map((factor, index) => `
        <div class="ia-factor-item">
            <div class="ia-factor-rank">${index + 1}</div>
            <div class="ia-factor-content">
                <strong>${escapeHtml(factor)}</strong>
                <span>Factor clave de la predicción IA</span>
            </div>
        </div>
    `).join('');
    openModal('ia-result-modal');
}

function clearIaBatch() {
    window.SATIA.clearIaBatchResults();
    iaResults = [];
    updateUploadSummary({ total: 0, alto: 0, savedAt: null, sourceFile: null });
    renderIaTable([]);
    showToast('Lote IA eliminado del navegador', 'info');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
