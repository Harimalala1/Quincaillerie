<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'layouts/app'): string
    {
        $viewRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR;
        $templatePath = $viewRoot . str_replace('/', DIRECTORY_SEPARATOR, $template) . '.php';
        $layoutPath = $viewRoot . str_replace('/', DIRECTORY_SEPARATOR, $layout) . '.php';

        if (!is_file($templatePath) || !is_file($layoutPath)) {
            throw new RuntimeException("Vue introuvable : {$template}");
        }

        if ($layout === 'layouts/app' && !isset($data['breadcrumbs'])) {
            $data['breadcrumbs'] = self::breadcrumbs(
                isset($data['title']) && is_string($data['title']) ? $data['title'] : null
            );
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $templatePath;
        $content = (string) ob_get_clean();

        ob_start();
        require $layoutPath;

        return (string) ob_get_clean();
    }

    /**
     * Construit un fil d'Ariane stable pour toute vue sans libellés explicites.
     *
     * @return array<int, array{label: string, url?: string}>
     */
    private static function breadcrumbs(?string $title): array
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url((string) $requestUri, PHP_URL_PATH);
        $path = is_string($path) ? rtrim($path, '/') : '';

        if ($path === '' || $path === '/') {
            return [['label' => $title ?: 'Tableau de bord']];
        }

        $labels = [
            'produits' => 'Produits',
            'categories' => 'Catégories',
            'fournisseurs' => 'Fournisseurs',
            'mouvements' => 'Mouvements de stock',
            'commandes' => 'Mes commandes',
            'traitement-commandes' => 'Commandes à traiter',
            'utilisateurs' => 'Utilisateurs',
            'corbeille' => 'Corbeille',
            'journal' => 'Journal d’audit',
            'profil' => 'Profil',
            'parametres' => 'Paramètres',
            'panier' => 'Panier',
            'nouveau' => 'Nouveau',
            'nouvelle' => 'Nouvelle',
            'modifier' => 'Modifier',
            'entree' => 'Nouvelle entrée',
            'sortie' => 'Nouvelle sortie',
            'initialisation' => 'Initialisation',
        ];

        $segments = array_values(array_filter(explode('/', $path)));
        $base = $segments[0] ?? '';
        $baseLabel = $labels[$base] ?? ucfirst(str_replace('-', ' ', $base));
        $breadcrumbs = [
            ['label' => 'Accueil', 'url' => '/'],
        ];

        if (count($segments) === 1) {
            $breadcrumbs[] = ['label' => $title ?: $baseLabel];

            return $breadcrumbs;
        }

        $breadcrumbs[] = ['label' => $baseLabel, 'url' => '/' . $base];
        $breadcrumbs[] = ['label' => $title ?: ucfirst(str_replace('-', ' ', $segments[count($segments) - 1]))];

        return $breadcrumbs;
    }
}
