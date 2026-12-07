# StockEasy --- Cahier des fonctionnalités métier

## 1. Présentation du projet

**Nom :** StockEasy\
    **Domaine :** gestion de stock d'une quincaillerie\
    **Objectif :** fournir une application web permettant de gérer les
    produits vendus dans une quincaillerie, leurs catégories, leurs
    fournisseurs et les mouvements de stock (entrées et sorties).

    L'application doit aider les responsables à connaître les quantités
    disponibles, suivre l'historique des mouvements et repérer les produits
    dont le stock est faible ou nul.

    ## 2. Périmètre fonctionnel

    ### Inclus dans la première version

    -   Authentification et gestion des comptes.
    -   Deux rôles : administrateur et gestionnaire.
    -   Gestion des produits, catégories et fournisseurs.
    -   Enregistrement des entrées et sorties de stock.
    -   Consultation de la quantité disponible.
    -   Alertes de stock faible et de rupture.
    -   Recherche, filtres, tri et pagination.
    -   Historique des mouvements.
    -   Corbeille et restauration des produits supprimés logiquement.
    -   Tableau de bord avec indicateurs et graphiques.
    -   Profil, préférences et notifications.
    -   Journalisation des actions importantes.

    ### Hors périmètre de la première version

    -   Comptabilité complète.
    -   Facturation et caisse détaillées.
    -   Gestion multi-magasin.
    -   Commandes automatiques auprès des fournisseurs.
    -   Lecture de codes-barres.
    -   Synchronisation cloud ou application mobile.

    Ces éléments pourront être envisagés dans une évolution ultérieure, mais
    ne sont pas nécessaires pour satisfaire le périmètre initial.

    ## 3. Acteurs et droits

    ### Administrateur

    -   Accéder à toutes les pages.
    -   Créer, consulter et modifier les produits.
    -   Supprimer logiquement et restaurer les produits.
    -   Gérer les catégories et fournisseurs.
    -   Enregistrer et consulter les mouvements.
    -   Consulter le tableau de bord et les journaux.
    -   Créer, consulter, modifier et désactiver les comptes utilisateurs.
    -   Gérer son profil et ses préférences.

    ### Gestionnaire

    -   Consulter les produits et leurs détails.
    -   Ajouter et modifier les produits si cette permission est accordée.
    -   Consulter les catégories et fournisseurs.
    -   Enregistrer les entrées et sorties.
    -   Consulter l'historique des mouvements.
    -   Consulter le tableau de bord et les alertes.
    -   Gérer son propre profil et ses préférences.
    -   Ne pas gérer les comptes utilisateurs ni effectuer les
        suppressions/restaurations réservées à l'administrateur.

    **Règle de sécurité :** les autorisations sont contrôlées côté serveur
    pour chaque route et chaque action. Masquer un bouton dans l'interface
    ne constitue pas une protection.

    ## 4. Fonctionnalités métier détaillées

    ### 4.1 Authentification

    -   Inscription ou création de compte selon la politique retenue par
        l'administrateur.
    -   Connexion avec adresse e-mail et mot de passe.
    -   Déconnexion.
    -   Demande de réinitialisation du mot de passe.
    -   Réinitialisation avec un jeton temporaire et à usage limité.
    -   Gestion de session avec expiration et renouvellement sécurisé.
    -   Vérification de l'adresse e-mail si un service d'envoi est
        configuré.
    -   Limitation des tentatives de connexion.
    -   Message de connexion volontairement générique en cas d'identifiants
        invalides.

    **Règles :** - Stocker uniquement un hash du mot de passe avec
    `password_hash()`. - Vérifier le mot de passe avec
    `password_verify()`. - Ne jamais enregistrer un mot de passe en clair. -
    Ne jamais exposer les secrets dans le code public ou dans les messages
    d'erreur.

    ### 4.2 Gestion des produits

    Chaque produit comporte au minimum :

    -   Identifiant.
    -   Référence unique (SKU).
    -   Nom.
    -   Description facultative.
    -   Catégorie.
    -   Fournisseur principal facultatif.
    -   Prix d'achat en Ariary.
    -   Prix de vente en Ariary.
    -   Unité de mesure (pièce, sac, kg, litre, mètre, rouleau, boîte,
        etc.).
    -   Seuil minimal de stock.
    -   Statut actif/inactif.
    -   Date de création et date de dernière modification.
    -   Date de suppression logique, si supprimé.

    Exemples de produits : ciment en sac, clous au kilogramme, tuyau PVC à
    la pièce, peinture au pot, câble électrique au mètre, vis à la boîte.

    **Actions :** - Ajouter un produit. - Consulter la liste. - Consulter la
    fiche détaillée. - Modifier les informations. - Désactiver un produit. -
    Supprimer logiquement un produit. - Restaurer un produit depuis la
    corbeille.

    **Règles :** - La référence doit être unique. - Les prix et seuils
    doivent être numériques et non négatifs. - La quantité disponible ne
    doit pas être saisie librement dans le formulaire de modification. - Un
    produit utilisé dans des mouvements doit conserver son historique. - Un
    produit supprimé logiquement ne doit plus apparaître dans la liste
    active.

    ### 4.3 Gestion des catégories

    Une catégorie comporte un nom, une description facultative et un statut.

    Actions : ajouter, consulter, modifier, désactiver et supprimer
    logiquement si elle n'est utilisée par aucun produit.

    Exemples : matériaux de construction, plomberie, électricité, peinture,
    outillage et quincaillerie générale.

    **Règle :** empêcher la suppression définitive d'une catégorie encore
    référencée par des produits.

    ### 4.4 Gestion des fournisseurs

    Un fournisseur comporte :

    -   Nom ou raison sociale.
    -   Téléphone.
    -   Adresse e-mail facultative.
    -   Adresse.
    -   Personne de contact facultative.
    -   Notes facultatives.
    -   Statut actif/inactif.

    Actions : ajouter, consulter, modifier, désactiver et consulter les
    produits associés.

    ### 4.5 Gestion des entrées de stock

    Une entrée augmente la quantité disponible.

    Informations d'une entrée : - Produit. - Quantité reçue. - Date du
    mouvement. - Fournisseur éventuel. - Référence du document (facture ou
    bon de livraison), facultative. - Motif ou commentaire. - Utilisateur
    ayant enregistré l'opération.

    **Règles :** - La quantité doit être strictement positive. - Le
    mouvement et la mise à jour du stock sont enregistrés dans une
    transaction SQLite. - Si une erreur survient, toute l'opération est
    annulée. - Un mouvement validé ne doit pas être modifié silencieusement
    : une correction doit être traçable.

    ### 4.6 Gestion des sorties de stock

    Une sortie diminue la quantité disponible.

    Informations d'une sortie : - Produit. - Quantité sortie. - Date du
    mouvement. - Motif : vente, utilisation interne, casse, perte ou
    autre. - Référence éventuelle. - Commentaire facultatif. - Utilisateur
    ayant enregistré l'opération.

    **Règles :** - La quantité doit être strictement positive. - Refuser une
    sortie supérieure à la quantité disponible. - Le mouvement et la mise à
    jour du stock sont atomiques dans une transaction SQLite. - Conserver
    l'utilisateur, la date et le motif. - Une correction doit être
    enregistrée comme une opération traçable, et non par effacement de
    l'historique.

    ### 4.7 Quantité disponible et alertes

    La quantité disponible est déterminée par le stock initial éventuel et
    les mouvements validés :

    `Stock disponible = Stock initial + total des entrées - total des sorties`

    Pour la première version, le stock initial peut être enregistré comme
    une entrée d'initialisation afin que tous les mouvements soient
    traçables.

    États d'un produit : - **Rupture :** quantité disponible égale à zéro. -
    **Stock faible :** quantité disponible supérieure à zéro et inférieure
    ou égale au seuil minimal. - **Disponible :** quantité disponible
    supérieure au seuil minimal.

    Les alertes sont visibles sur le tableau de bord et dans une liste
    dédiée. Les états doivent être indiqués par un texte ou une icône en
    plus de la couleur.

    ### 4.8 Historique des mouvements

    La liste des mouvements présente : - Date. - Référence du mouvement. -
    Produit. - Type (entrée ou sortie). - Quantité. - Motif. - Fournisseur
    si applicable. - Utilisateur responsable.

    Filtres : période, produit, catégorie, type de mouvement, fournisseur et
    utilisateur selon les droits.

    La fiche d'un produit présente également son historique propre.

    ### 4.9 Tableau de bord

    Indicateurs proposés : - Nombre de produits actifs. - Nombre de produits
    en stock faible. - Nombre de produits en rupture. - Nombre d'entrées sur
    la période. - Nombre de sorties sur la période.

    Graphiques : - Évolution des entrées et sorties par jour ou par mois. -
    Répartition des produits par catégorie.

    Le tableau de bord propose une période sélectionnable et des raccourcis
    vers l'ajout d'un produit, l'enregistrement d'une entrée et
    l'enregistrement d'une sortie.

    Les indicateurs doivent afficher leur période de référence et utiliser
    les mêmes règles de calcul que les listes.

    ### 4.10 Corbeille et suppression

    -   Demander une confirmation avant une suppression.
    -   Utiliser une suppression logique (`deleted_at`) pour les éléments
        concernés.
    -   Afficher les éléments supprimés dans une corbeille.
    -   Permettre la restauration à un utilisateur autorisé.
    -   Réserver la suppression définitive à l'administrateur.
    -   Enregistrer l'auteur, la date et l'action dans le journal.

    Les mouvements de stock ne sont pas supprimés de la même manière que les
    fiches de produits : leur conservation est nécessaire à la traçabilité.

    ### 4.11 Profil et paramètres

    Chaque utilisateur peut : - Consulter et modifier ses informations
    personnelles autorisées. - Changer son mot de passe après vérification
    de l'ancien. - Choisir ses préférences d'affichage. - Choisir la langue
    si plusieurs langues sont proposées. - Configurer les notifications
    disponibles.

    Le rôle et les permissions ne sont pas modifiables depuis le profil
    personnel. Toute modification sensible doit être protégée.

    ### 4.12 Notifications et retours utilisateur

    Afficher des retours explicites après les actions : - Succès : produit
    ajouté, entrée enregistrée, profil modifié. - Erreur : référence déjà
    utilisée, quantité invalide, stock insuffisant. - Avertissement : stock
    faible ou rupture. - Chargement : opération en cours. - Liste vide :
    aucun produit ou mouvement correspondant aux filtres.

    Ne pas afficher directement les erreurs techniques ou les traces SQL à
    l'utilisateur.

    ## 5. Exigences transversales issues des 10 besoins du PDF

    -----------------------------------------------------------------------
    Besoin                              Application dans StockEasy
    ----------------------------------- -----------------------------------
    1\. Authentification                Inscription, connexion/déconnexion,
                                        mot de passe oublié, session,
                                        vérification e-mail si configurée

    2\. Autorisation                    Rôles, pages protégées, droits par
                                        action et contrôle côté serveur

    3\. Navigation                      Menu adapté au rôle, routes par
                                        écran, fil d'Ariane, accueil et
                                        page 404

    4\. Liste                           Tableaux, tri, recherche, filtres
                                        et pagination côté serveur

    5\. Détail                          Informations principales, données
                                        liées, historique, actions
                                        autorisées et retour à la liste

    6\. Formulaire                      Champs typés, validation serveur,
                                        erreurs explicites, valeurs par
                                        défaut, annuler/enregistrer

    7\. Suppression                     Confirmation, suppression logique,
                                        suppression définitive contrôlée,
                                        corbeille et journal

    8\. Tableau de bord                 Indicateurs, graphiques, période
                                        choisie, alertes et raccourcis

    9\. Profil et paramètres            Informations personnelles,
                                        changement de mot de passe,
                                        préférences, langue et
                                        notifications

    10\. Retour utilisateur             Succès, erreurs, chargement, état
                                        de liste vide et notifications
    -----------------------------------------------------------------------

    ### Pièges à éviter selon le PDF

    -   Authentification : mot de passe en clair, jeton sans expiration,
        erreur trop précise, absence de limite de tentatives, secret JWT
        dans le code.
    -   Autorisation : contrôle uniquement côté interface, rôle envoyé par
        le client, route oubliée, accès aux données d'autrui par
        identifiant.
    -   Navigation : menu identique pour tous les rôles, absence de retour,
        liens morts, état perdu au rafraîchissement, trop de niveaux.
    -   Liste : tout charger d'un coup, recherche excessive à chaque frappe,
        tri limité à la page, liste vide sans message, filtres perdus au
        retour.
    -   Détail : identifiant inexistant non géré, requêtes multiples
        inutiles, données sensibles exposées, actions sans droit, lien non
        partageable.
    -   Formulaire : validation côté client seulement, erreur vague, double
        envoi, saisie perdue, trop de champs.
    -   Suppression : aucune confirmation, données liées orphelines, cascade
        mal maîtrisée, absence de contrôle de droit, restauration
        impossible.
    -   Tableau de bord : trop d'indicateurs, chiffres sans période/source,
        calculs lourds, graphique inadapté, totaux incohérents avec les
        listes.
    -   Profil : changement de mot de passe sans vérifier l'ancien, rôle
        modifiable par le profil, préférences perdues, e-mail modifié sans
        vérification, paramètres dispersés.
    -   Retour utilisateur : erreur technique affichée, chargement sans fin,
        message trop bref, couleur seule, absence de retour après une
        action.

    ## 6. Règles métier essentielles

    1.  Une référence produit est unique.
    2.  Une quantité de mouvement est toujours strictement positive.
    3.  Une sortie ne peut pas rendre le stock négatif.
    4.  Chaque mouvement validé conserve sa date, son auteur, son type et
        son motif.
    5.  L'enregistrement d'un mouvement et la mise à jour du stock sont
        exécutés dans une transaction.
    6.  Le stock initial est enregistré comme un mouvement d'initialisation.
    7.  Les produits liés à un historique ne sont pas effacés physiquement
        sans règle de conservation explicite.
    8.  Le seuil minimal appartient au produit et permet de déterminer les
        alertes.
    9.  Les prix sont stockés en Ariary sous forme numérique entière pour
        éviter les imprécisions monétaires.
    10. Les dates et les filtres doivent être cohérents entre les listes,
        les détails et le tableau de bord.

    ## 7. Écrans prévus

    -   Connexion.
    -   Inscription ou création de compte.
    -   Mot de passe oublié et réinitialisation.
    -   Tableau de bord.
    -   Liste, création, détail et modification des produits.
    -   Liste et gestion des catégories.
    -   Liste et gestion des fournisseurs.
    -   Enregistrement et consultation des entrées.
    -   Enregistrement et consultation des sorties.
    -   Historique des mouvements.
    -   Corbeille.
    -   Gestion des utilisateurs.
    -   Profil.
    -   Paramètres.
    -   Page 404 et pages d'erreur.

    ## 8. Critères généraux d'acceptation

    Le projet est considéré comme fonctionnel lorsque : - Un utilisateur non
    connecté ne peut pas accéder aux pages protégées. - Un gestionnaire ne
    peut pas exécuter une action réservée à l'administrateur, même en
    appelant directement l'URL. - Un produit peut être créé, recherché,
    filtré, consulté et modifié. - Les entrées augmentent le stock et les
    sorties le diminuent correctement. - Une sortie excessive est refusée
    sans modifier le stock. - Les alertes de stock faible et de rupture sont
    exactes. - L'historique identifie les mouvements et leurs auteurs. - Une
    suppression logique peut être restaurée par un utilisateur autorisé. -
    Le tableau de bord présente des données cohérentes avec les listes. -
    Les dix besoins fondamentaux sont couverts et testés.
