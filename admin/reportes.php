<?php
/**
 * Generación de Reportes - PagAlumnosP
 * Vista previa y exportación de reportes
 */
$pageTitle = 'Reportes';
require_once __DIR__ . '/../includes/header.php';
Auth::requirePermission('reportes.ver');
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Toolbar -->
<div class="toolbar">
    <div class="toolbar-left">
        <div class="filter-bar">
            <select id="report-type" onchange="onTypeChange()">
                <option value="">Seleccionar tipo de reporte...</option>
                <option value="riesgo">📊 Estudiantes en Riesgo</option>
                <option value="alertas">🔔 Alertas</option>
                <option value="indicadores">📈 Indicadores Académicos</option>
                <option value="seguimiento">📋 Seguimientos</option>
            </select>
            <div id="extra-filters" style="display:contents;"></div>
        </div>
    </div>
    <div class="toolbar-right">
        <button class="btn btn-primary" id="gen-btn" onclick="generateReport()" disabled>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            Generar Reporte
        </button>
    </div>
</div>

<!-- Report Preview -->
<div id="report-preview" style="display:none;">
    <div class="card" style="margin-bottom:1rem;">
        <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;">
            <div>
                <h3 id="report-title" style="margin:0;color:var(--gray-900);font-size:1.1rem;"></h3>
                <span id="report-count" style="color:var(--gray-500);font-size:0.8rem;"></span>
            </div>
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <button class="btn btn-secondary btn-sm" onclick="exportExcel()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Exportar Excel (.xlsx)
                </button>
                <button class="btn btn-secondary btn-sm" onclick="exportCSV()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Exportar CSV
                </button>
                <button class="btn btn-secondary btn-sm" onclick="exportPDF()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    Exportar PDF
                </button>
            </div>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-wrapper">
                <table>
                    <thead id="report-thead"></thead>
                    <tbody id="report-tbody">
                        <tr><td class="text-center" style="padding:3rem;color:var(--gray-400);">Seleccione un tipo de reporte y haga clic en "Generar"</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Empty state -->
<div id="report-empty" class="card" style="padding: 4rem 2rem; text-align: center;">
    <div class="empty-state">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:56px;height:56px;margin-bottom:1rem;">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
            <polyline points="14 2 14 8 20 8"/>
            <line x1="16" y1="13" x2="8" y2="13"/>
            <line x1="16" y1="17" x2="8" y2="17"/>
            <polyline points="10 9 9 9 8 9"/>
        </svg>
        <h3>Generación de Reportes</h3>
        <p>Seleccione un tipo de reporte del menú superior para comenzar.<br>Podrá ver una vista previa antes de exportar.</p>
    </div>
</div>

<script>
const API_REPORT = '<?= BASE_URL ?>/api/api_reportes.php';
let currentReport = null;

function onTypeChange() {
    const tipo = document.getElementById('report-type').value;
    document.getElementById('gen-btn').disabled = !tipo;

    const extraFilters = document.getElementById('extra-filters');

    // Mostrar filtros dinámicos según el tipo
    switch (tipo) {
        case 'riesgo':
            extraFilters.innerHTML = `
                <select id="filter-nivel-riesgo">
                    <option value="">Todos los niveles</option>
                    <option value="critico">Crítico</option>
                    <option value="alto">Alto</option>
                    <option value="medio">Medio</option>
                    <option value="bajo">Bajo</option>
                </select>
            `;
            break;
        case 'alertas':
            extraFilters.innerHTML = `
                <select id="filter-estado-alerta">
                    <option value="">Todos los estados</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="en_seguimiento">En seguimiento</option>
                    <option value="atendida">Atendida</option>
                    <option value="cerrada">Cerrada</option>
                </select>
            `;
            break;
        default:
            extraFilters.innerHTML = '';
    }
}

async function generateReport() {
    const tipo = document.getElementById('report-type').value;
    if (!tipo) return;

    const btn = document.getElementById('gen-btn');
    setButtonLoading(btn, true);

    let url = `${API_REPORT}?tipo=${tipo}`;

    // Añadir filtros
    if (tipo === 'riesgo') {
        const nivel = document.getElementById('filter-nivel-riesgo')?.value;
        if (nivel) url += `&nivel=${nivel}`;
    }
    if (tipo === 'alertas') {
        const estado = document.getElementById('filter-estado-alerta')?.value;
        if (estado) url += `&estado=${estado}`;
    }

    try {
        const result = await apiRequest(url);
        currentReport = { tipo, ...result };

        document.getElementById('report-empty').style.display = 'none';
        document.getElementById('report-preview').style.display = 'block';
        document.getElementById('report-title').textContent = result.titulo;
        document.getElementById('report-count').textContent = `${result.total} registro(s)`;

        // Render header
        const thead = document.getElementById('report-thead');
        thead.innerHTML = '<tr>' + result.columnas.map(c => `<th>${escapeHtml(c)}</th>`).join('') + '</tr>';

        // Render body
        const tbody = document.getElementById('report-tbody');
        if (result.data.length === 0) {
            tbody.innerHTML = `<tr><td colspan="${result.columnas.length}" class="text-center" style="padding:2rem;color:var(--gray-400);">No se encontraron datos con los filtros seleccionados</td></tr>`;
        } else {
            tbody.innerHTML = result.data.map(row => {
                return '<tr>' + row.map((cell, i) => {
                    let style = '';
                    // Highlight risk levels
                    const cellStr = String(cell || '');
                    if (cellStr === 'Critico' || cellStr === 'Crítico') style = 'color:var(--danger);font-weight:600;';
                    else if (cellStr === 'Alto') style = 'color:#e67e22;font-weight:600;';
                    else if (cellStr === 'Medio') style = 'color:var(--warning);font-weight:600;';
                    else if (cellStr === 'Bajo') style = 'color:var(--success);font-weight:600;';
                    else if (cellStr === 'Pendiente') style = 'color:var(--danger);';
                    else if (cellStr === 'En seguimiento') style = 'color:var(--warning);';
                    else if (cellStr === 'Atendida') style = 'color:var(--success);';

                    return `<td style="${style}max-width:250px;white-space:normal;">${escapeHtml(cellStr)}</td>`;
                }).join('') + '</tr>';
            }).join('');
        }

        showToast(`Reporte generado: ${result.total} registros`, 'success');
    } catch(e) {
        showToast('Error al generar reporte', 'error');
    } finally {
        setButtonLoading(btn, false);
    }
}

function getReportUrl() {
    if (!currentReport) return null;
    const tipo = currentReport.tipo;
    let url = `${API_REPORT}?tipo=${tipo}`;
    if (tipo === 'riesgo') {
        const nivel = document.getElementById('filter-nivel-riesgo')?.value;
        if (nivel) url += `&nivel=${nivel}`;
    }
    if (tipo === 'alertas') {
        const estado = document.getElementById('filter-estado-alerta')?.value;
        if (estado) url += `&estado=${estado}`;
    }
    return url;
}

function exportCSV() {
    const url = getReportUrl();
    if (!url) return;
    window.location.href = url + '&formato=csv';
    showToast('Descargando archivo CSV...', 'info');
}

function exportPDF() {
    const url = getReportUrl();
    if (!url) return;
    window.open(url + '&formato=pdf', '_blank');
    showToast('Vista de impresión abierta en nueva pestaña', 'info');
}

function exportExcel() {
    if (!currentReport || !currentReport.data || currentReport.data.length === 0) {
        showToast('No hay datos para exportar', 'warning');
        return;
    }

    try {
        // Construir datos: header + rows
        const wsData = [currentReport.columnas, ...currentReport.data];
        const ws = XLSX.utils.aoa_to_sheet(wsData);

        // Ajustar anchos de columna automáticamente
        const colWidths = currentReport.columnas.map((col, i) => {
            let maxLen = col.length;
            currentReport.data.forEach(row => {
                const cellLen = String(row[i] || '').length;
                if (cellLen > maxLen) maxLen = cellLen;
            });
            return { wch: Math.min(maxLen + 2, 50) };
        });
        ws['!cols'] = colWidths;

        // Crear workbook y exportar
        const wb = XLSX.utils.book_new();
        const sheetName = currentReport.titulo?.substring(0, 31) || 'Reporte';
        XLSX.utils.book_append_sheet(wb, ws, sheetName);

        const filename = `reporte_${currentReport.tipo}_${new Date().toISOString().slice(0,10)}.xlsx`;
        XLSX.writeFile(wb, filename);
        showToast('Archivo Excel descargado exitosamente', 'success');
    } catch(e) {
        console.error('Error al exportar Excel:', e);
        showToast('Error al generar archivo Excel', 'error');
    }
}
</script>
<script src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
