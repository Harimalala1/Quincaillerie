<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use Dotenv\Dotenv;

Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

$pdo = Database::connection();

if ((int) $pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn() > 0) {
    echo "Données déjà présentes : seed ignoré.\n";
    exit(0);
}

$utilisateurs = [
    ['Administrateur StockEasy', 'admin@stockeasy.mg', 'Admin@2026', 'administrateur', '034 00 000 01'],
    ['Gestionnaire StockEasy', 'gestion@stockeasy.mg', 'Gestion@2026', 'gestionnaire', '034 00 000 02'],
    ['Client Démo', 'client@stockeasy.mg', 'Client@2026', 'client', '034 00 000 03'],
];

$categories = [
    ['Matériaux de construction', 'Ciment, briques, sable et gravier.'],
    ['Plomberie', 'Tuyaux, robinets et raccords.'],
    ['Électricité', 'Câbles, interrupteurs et disjoncteurs.'],
    ['Peinture', 'Peintures, vernis et accessoires.'],
    ['Outillage', 'Outils manuels et électroportatifs.'],
    ['Quincaillerie générale', 'Vis, clous, serrures et divers.'],
];

$fournisseurs = [
    ['SOBOMA', '020 22 000 01', 'contact@soboma.mg', 'Zone industrielle, Antananarivo', 'Bois et matériaux.'],
    ['MadaPlomb', '020 22 000 02', 'ventes@madaplomb.mg', 'Analakely, Antananarivo', 'Plomberie et raccords.'],
    ['TanaElec', '020 22 000 03', 'info@tanaelec.mg', 'Andraharo, Antananarivo', 'Matériel électrique.'],
];

$produits = [
    ['Ciment CPJ 35 - sac 50 kg', 'CIM-001', 'Matériaux de construction', 'SOBOMA', 28000, 32000, 'sac', 10, 120],
    ['Clous 70 mm', 'CLO-070', 'Quincaillerie générale', 'SOBOMA', 5000, 7000, 'kg', 5, 40],
    ['Tuyau PVC Ø 63', 'PVC-063', 'Plomberie', 'MadaPlomb', 12000, 15000, 'piece', 8, 25],
    ['Peinture blanche 5 L', 'PEI-005', 'Peinture', null, 45000, 55000, 'pot', 4, 12],
    ['Câble électrique 2,5 mm²', 'CAB-025', 'Électricité', 'TanaElec', 3500, 5000, 'metre', 20, 150],
    ['Marteau 500 g', 'OUT-500', 'Outillage', null, 18000, 24000, 'piece', 3, 8],
];

try {
    $pdo->beginTransaction();

    // --- Utilisateurs ---
    $insertUtilisateur = $pdo->prepare("
        INSERT INTO utilisateurs (nom, email, mot_de_passe, telephone, role, actif)
        VALUES (:nom, :email, :mot_de_passe, :telephone, :role, 1)
    ");

    $idsUtilisateurs = [];

    foreach ($utilisateurs as [$nom, $email, $motDePasse, $role, $telephone]) {
        $insertUtilisateur->execute([
            'nom' => $nom,
            'email' => $email,
            'mot_de_passe' => password_hash($motDePasse, PASSWORD_DEFAULT),
            'telephone' => $telephone,
            'role' => $role,
        ]);

        $idsUtilisateurs[$role] = (int) $pdo->lastInsertId();
    }

    $adminId = $idsUtilisateurs['administrateur'];

    // --- Catégories ---
    $insertCategorie = $pdo->prepare(
        'INSERT INTO categories (nom, description) VALUES (:nom, :description)'
    );
    $idsCategories = [];

    foreach ($categories as [$nom, $description]) {
        $insertCategorie->execute(['nom' => $nom, 'description' => $description]);
        $idsCategories[$nom] = (int) $pdo->lastInsertId();
    }

    // --- Fournisseurs ---
    $insertFournisseur = $pdo->prepare("
        INSERT INTO fournisseurs (nom, telephone, email, adresse, description)
        VALUES (:nom, :telephone, :email, :adresse, :description)
    ");
    $idsFournisseurs = [];

    foreach ($fournisseurs as [$nom, $telephone, $email, $adresse, $description]) {
        $insertFournisseur->execute([
            'nom' => $nom,
            'telephone' => $telephone,
            'email' => $email,
            'adresse' => $adresse,
            'description' => $description,
        ]);

        $idsFournisseurs[$nom] = (int) $pdo->lastInsertId();
    }

    // --- Produits + stock initial ---
    $insertProduit = $pdo->prepare("
        INSERT INTO produits (
            categorie_id, fournisseur_id, nom, reference, description,
            prix_achat, prix_vente, unite, seuil_alerte
        ) VALUES (
            :categorie_id, :fournisseur_id, :nom, :reference, :description,
            :prix_achat, :prix_vente, :unite, :seuil_alerte
        )
    ");

    $insertMouvement = $pdo->prepare("
        INSERT INTO mouvements_stock (
            produit_id, utilisateur_id, type_mouvement, quantite,
            cout_unitaire, motif, reference_document
        ) VALUES (
            :produit_id, :utilisateur_id, 'initialisation', :quantite,
            :cout_unitaire, :motif, :reference_document
        )
    ");

    foreach ($produits as [$nom, $reference, $categorie, $fournisseur, $prixAchat, $prixVente, $unite, $seuil, $quantite]) {
        $insertProduit->execute([
            'categorie_id' => $idsCategories[$categorie],
            'fournisseur_id' => $fournisseur !== null ? $idsFournisseurs[$fournisseur] : null,
            'nom' => $nom,
            'reference' => $reference,
            'description' => 'Produit de démonstration.',
            'prix_achat' => $prixAchat,
            'prix_vente' => $prixVente,
            'unite' => $unite,
            'seuil_alerte' => $seuil,
        ]);

        $produitId = (int) $pdo->lastInsertId();

        $insertMouvement->execute([
            'produit_id' => $produitId,
            'utilisateur_id' => $adminId,
            'quantite' => $quantite,
            'cout_unitaire' => $prixAchat,
            'motif' => 'Stock initial de démonstration',
            'reference_document' => 'SEED-' . $reference,
        ]);
    }

    $pdo->commit();

    echo "Seed terminé.\n";
    echo "Admin : admin@stockeasy.mg / Admin@2026\n";
    echo "Gestionnaire : gestion@stockeasy.mg / Gestion@2026\n";
    echo "Client : client@stockeasy.mg / Client@2026\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    throw new RuntimeException('Échec du seed : ' . $exception->getMessage(), 0, $exception);
}