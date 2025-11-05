/**
 * JavaScript principal para Sistema de Gestión Financiera
 */

// Configurar locale para fechas en español
setlocale('LC_TIME', 'es_ES.UTF-8', 'es_ES', 'es');

// Formatear números como moneda
function formatMoney(amount) {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
}

// Formatear fechas
function formatDate(dateString) {
    const date = new Date(dateString);
    return new Intl.DateTimeFormat('es-CO', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    }).format(date);
}

// Confirmar eliminación
function confirmDelete(message = '¿Está seguro de que desea eliminar este registro?') {
    return confirm(message);
}

// Validar formularios
function validateForm(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;

    const inputs = form.querySelectorAll('[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.classList.add('error');
            isValid = false;
        } else {
            input.classList.remove('error');
        }
    });

    return isValid;
}

// Calcular totales de factura
function calcularTotales() {
    const subtotal = parseFloat(document.getElementById('subtotal')?.value || 0);
    const ivaPorcentaje = parseFloat(document.getElementById('iva_porcentaje')?.value || 0);

    const iva = (subtotal * ivaPorcentaje) / 100;
    const retencionFuente = parseFloat(document.getElementById('retencion_fuente')?.value || 0);
    const retencionIva = parseFloat(document.getElementById('retencion_iva')?.value || 0);
    const retencionIca = parseFloat(document.getElementById('retencion_ica')?.value || 0);

    const total = subtotal + iva - retencionFuente - retencionIva - retencionIca;

    if (document.getElementById('iva')) {
        document.getElementById('iva').value = iva.toFixed(2);
    }

    if (document.getElementById('total')) {
        document.getElementById('total').value = total.toFixed(2);
    }
}

// Event listeners globales
document.addEventListener('DOMContentLoaded', function() {
    // Auto-calcular totales cuando cambien los campos
    const camposCalculo = ['subtotal', 'iva_porcentaje', 'retencion_fuente', 'retencion_iva', 'retencion_ica'];
    camposCalculo.forEach(campo => {
        const elemento = document.getElementById(campo);
        if (elemento) {
            elemento.addEventListener('input', calcularTotales);
        }
    });

    // Cerrar alertas
    document.querySelectorAll('.alert-close').forEach(btn => {
        btn.addEventListener('click', function() {
            this.parentElement.remove();
        });
    });

    // Validación de archivos
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function() {
            const maxSize = 5 * 1024 * 1024; // 5MB
            const allowedTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];

            if (this.files[0]) {
                if (this.files[0].size > maxSize) {
                    alert('El archivo es demasiado grande. Tamaño máximo: 5MB');
                    this.value = '';
                    return;
                }

                if (!allowedTypes.includes(this.files[0].type)) {
                    alert('Tipo de archivo no permitido. Solo PDF, JPG y PNG');
                    this.value = '';
                    return;
                }
            }
        });
    });

    // Auto-submit de formularios de búsqueda con debounce
    const searchInputs = document.querySelectorAll('.search-input');
    let searchTimeout;
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                this.form.submit();
            }, 500);
        });
    });
});

// Función para mostrar/ocultar sidebar en móvil
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.classList.toggle('show');
    }
}

// Función para previsualizar imagen
function previewImage(input, targetId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const target = document.getElementById(targetId);
            if (target) {
                target.src = e.target.result;
                target.style.display = 'block';
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Exportar a CSV
function exportTableToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    if (!table) return;

    let csv = [];
    const rows = table.querySelectorAll('tr');

    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = Array.from(cols).map(col => {
            return '"' + col.textContent.trim().replace(/"/g, '""') + '"';
        });
        csv.push(rowData.join(','));
    });

    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');

    if (link.download !== undefined) {
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', filename);
        link.style.visibility = 'hidden';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

// Imprimir contenido
function printContent(elementId) {
    const content = document.getElementById(elementId);
    if (!content) return;

    const printWindow = window.open('', '', 'height=600,width=800');
    printWindow.document.write('<html><head><title>Imprimir</title>');
    printWindow.document.write('<link rel="stylesheet" href="/public/css/style.css">');
    printWindow.document.write('</head><body>');
    printWindow.document.write(content.innerHTML);
    printWindow.document.write('</body></html>');
    printWindow.document.close();
    printWindow.print();
}
