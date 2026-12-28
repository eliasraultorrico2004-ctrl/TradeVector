/**
 * Punto de entrada del JavaScript compilado por Vite.
 * Livewire incorpora su propio cliente desde el layout; no se registra otra instancia.
 * Los filtros dependientes son ayuda visual: el servidor vuelve a validar todas las pertenencias.
 */

/** Oculta opciones ajenas al padre sin alterar los nombres ni conceder valores válidos nuevos. */
function sincronizarSelector(parent) {
    const child = document.getElementById(parent.dataset.controls);
    if (!child) return;
    for (const option of child.options) {
        const incompatible = Boolean(option.dataset.parent && parent.value && option.dataset.parent !== parent.value);
        option.hidden = incompatible;
        option.disabled = incompatible;
        if (incompatible && option.selected) child.value = '';
    }
}

/** Instala ayudas una sola vez por navegación completa; los formularios siguen funcionando sin este módulo. */
for (const parent of document.querySelectorAll('select[data-controls]')) {
    sincronizarSelector(parent);
    parent.addEventListener('change', () => sincronizarSelector(parent));
}

document.addEventListener('submit', (event) => {
    // Las acciones irreversibles o terminales requieren una confirmación explícita antes de enviar.
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
});
