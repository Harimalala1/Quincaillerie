<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Flash;
use App\Models\Utilisateur;

/**
 * Échappe une valeur pour l'affichage HTML (protection XSS).
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Champ caché anti-CSRF à inclure dans chaque formulaire POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(\App\Core\Csrf::token()) . '">';
}

/**
 * Messages flash de la requête précédente, consommés une seule fois.
 *
 * @return array<int, array{type: string, message: string}>
 */
function flash_messages(): array
{
    return Flash::pullMessages();
}

/**
 * Erreurs de validation de la requête précédente.
 *
 * @return array<string, string>
 */
function form_errors(): array
{
    return Flash::pullErrors();
}

/**
 * Ancienne valeur d'un champ après un échec de validation.
 */
function old(string $cle, string|int|float|null $defaut = ''): string|int|float|null
{
    $anciennes = Flash::pullOld();

    return $anciennes[$cle] ?? $defaut;
}

/**
 * Utilisateur connecté (ou null).
 */
function auth_user(): ?Utilisateur
{
    return Auth::user();
}

/**
 * Formate un montant en Ariary : 12 500 Ar.
 */
function money(int|float|string|null $montant): string
{
    return number_format((float) $montant, 0, ',', ' ') . ' Ar';
}

/**
 * Formate une quantité en retirant les zéros inutiles : 12,5 / 120.
 */
function qte(int|float|string|null $quantite): string
{
    $formate = number_format((float) $quantite, 2, ',', ' ');
    $formate = rtrim(rtrim($formate, '0'), ',');

    return $formate === '' ? '0' : $formate;
}

/**
 * Badge Bootstrap de l'état du stock (texte + couleur, jamais la couleur seule).
 */
function badge_etat_stock(string $etat): string
{
    return match ($etat) {
        'rupture' => '<span class="badge text-bg-danger">Rupture</span>',
        'stock_faible' => '<span class="badge text-bg-warning">Stock faible</span>',
        default => '<span class="badge text-bg-success">Disponible</span>',
    };
}

/**
 * Badge Bootstrap du statut d'une commande.
 */
function badge_statut_commande(string $statut): string
{
    return match ($statut) {
        'brouillon' => '<span class="badge text-bg-secondary">Brouillon</span>',
        'en_attente' => '<span class="badge text-bg-warning">En attente</span>',
        'confirmee' => '<span class="badge text-bg-info">Confirmée</span>',
        'livree' => '<span class="badge text-bg-success">Livrée</span>',
        'annulee' => '<span class="badge text-bg-danger">Annulée</span>',
        default => '<span class="badge text-bg-light">Inconnu</span>',
    };
}

/**
 * Libellé lisible d'un rôle.
 */
function libelle_role(string $role): string
{
    return match ($role) {
        'administrateur' => 'Administrateur',
        'gestionnaire' => 'Gestionnaire',
        'client' => 'Client',
        default => ucfirst($role),
    };
}

/**
 * Badge Bootstrap d'un rôle.
 */
function badge_role(string $role): string
{
    $classe = match ($role) {
        'administrateur' => 'text-bg-dark',
        'gestionnaire' => 'text-bg-primary',
        default => 'text-bg-secondary',
    };

    return '<span class="badge ' . $classe . '">' . e(libelle_role($role)) . '</span>';
}

/**
 * En-tête de colonne triable.
 *
 * Le clic renvoie la page avec les mêmes filtres, la colonne choisie et le
 * sens inverse si la colonne est déjà active. Le tri est fait par le serveur.
 */
function tri_entete(string $cle, string $libelle, string $triCourant, string $direction, string $classe = ''): string
{
    $actif = $cle === $triCourant;
    $sensCourant = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
    $sens = $actif && $sensCourant === 'ASC' ? 'DESC' : 'ASC';

    $query = array_filter(
        $_GET,
        static fn ($valeur): bool => $valeur !== '' && $valeur !== null
    );
    unset($query['page']);
    $query['tri'] = $cle;
    $query['direction'] = $sens;

    $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $url = (is_string($chemin) && $chemin !== '' ? $chemin : '/') . '?' . http_build_query($query);

    $icone = $actif
        ? ($sensCourant === 'DESC' ? 'bi-sort-down' : 'bi-sort-up')
        : 'bi-arrow-down-up';

    $aria = $actif ? ($sensCourant === 'DESC' ? 'descending' : 'ascending') : 'none';

    return '<th class="' . e($classe) . '" aria-sort="' . $aria . '">'
        . '<a class="app-tri' . ($actif ? ' app-tri-actif' : '') . '" href="' . e($url) . '">'
        . e($libelle) . ' <i class="bi ' . $icone . '" aria-hidden="true"></i></a></th>';
}

/**
 * Badge actif / inactif.
 */
function badge_actif(bool|int $actif): string
{
    return $actif
        ? '<span class="badge text-bg-success">Actif</span>'
        : '<span class="badge text-bg-secondary">Inactif</span>';
}