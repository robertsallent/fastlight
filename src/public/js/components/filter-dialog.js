// El diálogo nativo mantiene el foco dentro del modal y permite cerrarlo con Escape.
for(const trigger of document.querySelectorAll('[data-filter-dialog]')){
    const dialog = document.getElementById(trigger.getAttribute('aria-controls'));
    const form = dialog.querySelector('form');

    trigger.addEventListener('click', () => dialog.showModal());

    // Al cerrar, se descartan los cambios que todavía no se han aplicado al listado.
    dialog.addEventListener('close', () => form.reset());
}
