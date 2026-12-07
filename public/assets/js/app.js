document.addEventListener('DOMContentLoaded', () => {
    // 1. Fermeture automatique des messages flash après 5 secondes.
    document.querySelectorAll('.alert-auto').forEach((element) => {
        window.setTimeout(() => {
            if (window.bootstrap && bootstrap.Alert) {
                bootstrap.Alert.getOrCreateInstance(element).close();
            }
        }, 5000);
    });

    // 2. Confirmation avant les actions destructrices.
    document.querySelectorAll('form[data-confirm]').forEach((formulaire) => {
        formulaire.addEventListener('submit', (evenement) => {
            const message = formulaire.getAttribute('data-confirm') || 'Confirmer cette action ?';

            if (!window.confirm(message)) {
                evenement.preventDefault();
            }
        });
    });

    // 3. Anti double-soumission des formulaires de création/validation.
    document.querySelectorAll('form[data-once]').forEach((formulaire) => {
        formulaire.addEventListener('submit', () => {
            const bouton = formulaire.querySelector('button[type="submit"]');

            if (bouton) {
                bouton.disabled = true;
                bouton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Traitement…';
            }
        });
    });

    // 4. Infobulles Bootstrap.
    if (window.bootstrap && bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
            new bootstrap.Tooltip(element);
        });
    }

    // 5. Alerte visuelle si l'utilisateur quitte un formulaire modifié.
    document.querySelectorAll('form[data-dirty]').forEach((formulaire) => {
        let modifie = false;

        formulaire.addEventListener('input', () => {
            modifie = true;
        });

        formulaire.addEventListener('submit', () => {
            modifie = false;
        });

        window.addEventListener('beforeunload', (evenement) => {
            if (modifie) {
                evenement.preventDefault();
                evenement.returnValue = '';
            }
        });
    });
});