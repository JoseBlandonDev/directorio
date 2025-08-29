// Archivo de scripts principal para el directorio online
// Aquí se agregarán las funciones de carrusel, búsqueda, etc.

// Carrusel automático de negocios destacados (index.php)
document.addEventListener('DOMContentLoaded', function() {
    var carrusel = document.getElementById('carrusel-negocios');
    if (carrusel) {
        // Filtra solo los elementos <a> (cada negocio)
        const items = Array.from(carrusel.querySelectorAll('a'));
        if (items.length > 1) {
            let idx = 0;
            const group = 3;
            function showGroup(start) {
                items.forEach((el, i) => {
                    if (i >= start && i < start + group) {
                        el.style.setProperty('display', 'inline-block', 'important');
                    } else {
                        el.style.setProperty('display', 'none', 'important');
                    }
                });
            }
            showGroup(0);
            setInterval(function() {
                idx = (idx + group) % items.length;
                showGroup(idx);
            }, 3500);
        }
    }
}); 