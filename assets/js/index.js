document.addEventListener("DOMContentLoaded", () => {
    // --- ÉLÉMENTS : AUTHENTIFICATION ---
    const openPopup = document.getElementById("openPopup");
    const authPopup = document.getElementById("authPopup");
    const closeForm = document.getElementById("closeForm");
    const loginForm = document.getElementById("loginForm");
    const roleSelection = document.getElementById("roleSelection");
    const registerFormClient = document.getElementById("registerFormClient");
    const registerFormVendeur = document.getElementById("registerFormVendeur");
    const showChoice = document.getElementById("showChoice");
    const chooseClient = document.getElementById("chooseClient");
    const chooseVendeur = document.getElementById("chooseVendeur");
    const backToLogin = document.getElementById("backToLogin");
    const backToChoices = document.querySelectorAll(".backToChoice");

    // --- ÉLÉMENTS : PANIER ---
    const cartIcon = document.querySelector('.cart');
    const cartDrawer = document.getElementById('cart-drawer');
    const cartOverlay = document.getElementById('cart-overlay');
    const closeBtn = document.getElementById('close-cart');
    const countSpan = document.getElementById('cart-count');

    // --- LOGIQUE : AUTHENTIFICATION ---
    if (openPopup) {
        openPopup.addEventListener("click", () => {
            authPopup.style.display = "flex";
            loginForm.style.display = "block";
            [roleSelection, registerFormClient, registerFormVendeur].forEach(el => {
                if(el) el.style.display = "none";
            });
        });
    }

    if (closeForm) closeForm.addEventListener("click", () => authPopup.style.display = "none");
    if (showChoice) showChoice.addEventListener("click", () => {
        loginForm.style.display = "none";
        roleSelection.style.display = "block";
    });

    if (chooseClient) chooseClient.addEventListener("click", () => {
        roleSelection.style.display = "none";
        registerFormClient.style.display = "block";
    });

    if (chooseVendeur) chooseVendeur.addEventListener("click", () => {
        roleSelection.style.display = "none";
        registerFormVendeur.style.display = "block";
    });

    if (backToLogin) backToLogin.addEventListener("click", () => {
        roleSelection.style.display = "none";
        loginForm.style.display = "block";
    });

    backToChoices.forEach(btn => {
        btn.addEventListener("click", () => {
            registerFormClient.style.display = "none";
            registerFormVendeur.style.display = "none";
            roleSelection.style.display = "block";
        });
    });

    // --- LOGIQUE : PANIER ---

    const closeCart = () => {
        cartDrawer.classList.remove('open');
        cartOverlay.style.display = 'none';
    };

    if (cartIcon) {
        cartIcon.addEventListener('click', (e) => {
            e.preventDefault();
            cartDrawer.classList.add('open');
            cartOverlay.style.display = 'block';
            refreshCart(); 
        });
    }

    if (closeBtn) closeBtn.addEventListener('click', closeCart);
    if (cartOverlay) cartOverlay.addEventListener('click', closeCart);

    // Ajouter au panier
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('quick-add')) {
            const button = e.target;
            const produitId = button.dataset.id;

            const originalText = button.innerText;
            button.innerText = "Ajout...";
            button.disabled = true;

            fetch('ajouter_au_panier.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'produit_id=' + produitId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (countSpan) {
                        countSpan.innerText = data.nouveauTotal;
                        countSpan.style.transform = "scale(1.4)";
                        setTimeout(() => countSpan.style.transform = "scale(1)", 200);
                    }
                    cartDrawer.classList.add('open');
                    cartOverlay.style.display = 'block';
                    refreshCart(); 
                }
            })
            .catch(err => console.error("Erreur panier:", err))
            .finally(() => {
                button.innerText = originalText;
                button.disabled = false;
            });
        }
    });

    // --- NOUVELLES FONCTIONS : SUPPRIMER ET ACHETER ---

    // Supprimer un article spécifique
  window.removeFromCart = (produitId) => {
    fetch('supprimer_du_panier.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        // Vérifie que c'est bien produit_id ici :
        body: 'produit_id=' + produitId 
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // On met à jour le petit chiffre rouge
            if (countSpan) countSpan.innerText = data.nouveauTotal;
            // On recharge la liste des produits dans le panier
            refreshCart();
        }
    });
};
    // Acheter un article spécifique
   // --- MODIFICATION DANS TON JS ---

// 1. Gérer la fermeture du nouveau modal
const orderModal = document.getElementById('orderModal');
const closeOrder = document.getElementById('closeOrder');
if (closeOrder) closeOrder.onclick = () => orderModal.style.display = "none";

// 2. Modifier la fonction Acheter
window.buyOneItem = (produitId) => {
    // On remplit l'ID du produit dans le champ caché
    document.getElementById('modal_p_id').value = produitId;
    
    // On ferme le panier pour que l'utilisateur voit le formulaire
    if (cartDrawer) cartDrawer.classList.remove('open');
    if (cartOverlay) cartOverlay.style.display = 'none';

    // On affiche le formulaire de livraison
    orderModal.style.display = "flex";
};
    // Rafraîchir l'affichage du panier avec les DEUX boutons
    function refreshCart() {
        const container = document.getElementById('cart-items-container');
        const totalSpan = document.getElementById('cart-total-amount');
        if (!container) return;

        fetch('get_cart_details.php')
            .then(res => res.json())
            .then(data => {
                if (!data.items || data.items.length === 0) {
                    container.innerHTML = '<p class="empty-msg">Votre panier est vide.</p>';
                    if (totalSpan) totalSpan.innerText = '0 FCFA';
                    return;
                }

                // Génération des articles avec boutons à droite
                container.innerHTML = data.items.map(item => `
                    <div class="cart-item">
                        <img src="uploads/${item.image}" alt="${item.nom}">
                        <div class="cart-item-info">
                            <h4>${item.nom}</h4>
                            <p>${item.prix} FCFA x ${item.qte}</p>
                        </div>
                        <div class="cart-item-actions">
                            <button class="btn-item-buy" onclick="buyOneItem(${item.id})">Acheter</button>
                            <button class="btn-item-remove" onclick="removeFromCart(${item.id})">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `).join('');

                if (totalSpan) totalSpan.innerText = data.total + ' FCFA';
            })
            .catch(err => {
                console.error("Erreur refresh:", err);
                container.innerHTML = '<p>Erreur de chargement.</p>';
            });
    }
    document.addEventListener("DOMContentLoaded", () => {
    // --- ÉLÉMENTS : AUTHENTIFICATION ---
    const elements = {
        openPopup: document.getElementById("openPopup"),
        authPopup: document.getElementById("authPopup"),
        closeForm: document.getElementById("closeForm"),
        loginForm: document.getElementById("loginForm"),
        roleSelection: document.getElementById("roleSelection"),
        registerFormClient: document.getElementById("registerFormClient"),
        registerFormVendeur: document.getElementById("registerFormVendeur"),
        showChoice: document.getElementById("showChoice"),
        chooseClient: document.getElementById("chooseClient"),
        chooseVendeur: document.getElementById("chooseVendeur"),
        backToLogin: document.getElementById("backToLogin"),
        orderModal: document.getElementById('orderModal'),
        closeOrder: document.getElementById('closeOrder'),
        cartIcon: document.querySelector('.cart'),
        cartDrawer: document.getElementById('cart-drawer'),
        cartOverlay: document.getElementById('cart-overlay'),
        closeBtn: document.getElementById('close-cart'),
        countSpan: document.getElementById('cart-count')
    };

    // --- LOGIQUE : AUTHENTIFICATION (Vérification si les éléments existent) ---
    if (elements.openPopup && elements.authPopup) {
        elements.openPopup.addEventListener("click", () => {
            elements.authPopup.style.display = "flex";
            if (elements.loginForm) elements.loginForm.style.display = "block";
            [elements.roleSelection, elements.registerFormClient, elements.registerFormVendeur].forEach(el => {
                if (el) el.style.display = "none";
            });
        });
    }

    if (elements.closeForm && elements.authPopup) {
        elements.closeForm.addEventListener("click", () => elements.authPopup.style.display = "none");
    }

    // --- LOGIQUE : PANIER ---
    const closeCart = () => {
        if (elements.cartDrawer) elements.cartDrawer.classList.remove('open');
        if (elements.cartOverlay) elements.cartOverlay.style.display = 'none';
    };

    if (elements.cartIcon && elements.cartDrawer) {
        elements.cartIcon.addEventListener('click', (e) => {
            e.preventDefault();
            elements.cartDrawer.classList.add('open');
            if (elements.cartOverlay) elements.cartOverlay.style.display = 'block';
            refreshCart(); 
        });
    }

    if (elements.closeBtn) elements.closeBtn.addEventListener('click', closeCart);
    if (elements.cartOverlay) elements.cartOverlay.addEventListener('click', closeCart);

    // --- AJOUTER AU PANIER (Délégation d'événement - Fonctionne partout) ---
    document.addEventListener('click', (e) => {
        const button = e.target.closest('.quick-add'); // Utilisation de closest pour être sûr
        if (button) {
            const produitId = button.dataset.id;
            const originalText = button.innerText;
            button.innerText = "Ajout...";
            button.disabled = true;

            fetch('ajouter_au_panier.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'produit_id=' + produitId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (elements.countSpan) {
                        elements.countSpan.innerText = data.nouveauTotal;
                        elements.countSpan.style.transform = "scale(1.4)";
                        setTimeout(() => elements.countSpan.style.transform = "scale(1)", 200);
                    }
                    if (elements.cartDrawer) elements.cartDrawer.classList.add('open');
                    if (elements.cartOverlay) elements.cartOverlay.style.display = 'block';
                    refreshCart(); 
                }
            })
            .catch(err => console.error("Erreur panier:", err))
            .finally(() => {
                button.innerText = originalText;
                button.disabled = false;
            });
        }
    });

    // --- FONCTIONS GLOBALES ---
    window.removeFromCart = (produitId) => {
        fetch('supprimer_du_panier.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'produit_id=' + produitId 
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                if (elements.countSpan) elements.countSpan.innerText = data.nouveauTotal;
                refreshCart();
            }
        });
    };

    window.buyOneItem = (produitId) => {
        const modalIdField = document.getElementById('modal_p_id');
        if (modalIdField) modalIdField.value = produitId;
        closeCart();
        if (elements.orderModal) elements.orderModal.style.display = "flex";
    };

    function refreshCart() {
        const container = document.getElementById('cart-items-container');
        const totalSpan = document.getElementById('cart-total-amount');
        if (!container) return;

        fetch('get_cart_details.php')
            .then(res => res.json())
            .then(data => {
                if (!data.items || data.items.length === 0) {
                    container.innerHTML = '<p class="empty-msg">Votre panier est vide.</p>';
                    if (totalSpan) totalSpan.innerText = '0 FCFA';
                    return;
                }
                container.innerHTML = data.items.map(item => `
    <div class="cart-item">
        <div class="cart-item-img-container">
            <img src="uploads/${item.image}" alt="${item.nom}">
        </div>
        
        <div class="cart-item-info">
            <h4>${item.nom}</h4>
            <span class="cart-item-price">${new Intl.NumberFormat().format(item.prix)} FCFA</span>
        </div>
        
        <div class="cart-item-actions">
            <button class="btn-item-remove" onclick="removeFromCart(${item.id})" title="Supprimer">
                <i class="fa-solid fa-trash-can"></i>
            </button>
        </div>
    </div>
`).join('');
                if (totalSpan) totalSpan.innerText = data.total + ' FCFA';
            });
    }
});
    
});