
function toggleActionMenu(id) {
    // On ferme tous les autres menus ouverts
    document.querySelectorAll('.dropdown-action').forEach(m => {
        if(m.id !== 'menu-'+id) m.style.display = 'none';
    });

    // On affiche/cache le menu ciblé
    const menu = document.getElementById('menu-' + id);
    if(menu.style.display === 'none') {
        menu.style.display = 'block';
    } else {
        menu.style.display = 'none';
    }
}

// Fermer le menu si on clique à l'extérieur
window.addEventListener('click', function(e) {
    if (!e.target.closest('.table-actions')) {
        document.querySelectorAll('.dropdown-action').forEach(m => m.style.display = 'none');
    }
});
