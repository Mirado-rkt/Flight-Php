<?php

namespace app\services;

class Translations
{
    private const TEXTS = [
        'fr' => ['Menu' => 'Menu', 'Tableau de bord' => 'Tableau de bord', 'Livres' => 'Livres', 'Catégories' => 'Catégories', 'Commandes' => 'Commandes', 'Mes commandes' => 'Mes commandes', 'Mon panier' => 'Mon panier', 'Clients' => 'Clients', 'Mon profil' => 'Mon profil', 'Corbeille' => 'Corbeille', 'Journal' => 'Journal', 'Déconnexion' => 'Déconnexion', 'Préférences' => 'Préférences'],
        'en' => ['Menu' => 'Menu', 'Tableau de bord' => 'Dashboard', 'Livres' => 'Books', 'Catégories' => 'Categories', 'Commandes' => 'Orders', 'Mes commandes' => 'My orders', 'Mon panier' => 'My cart', 'Clients' => 'Customers', 'Mon profil' => 'My profile', 'Corbeille' => 'Trash', 'Journal' => 'Audit log', 'Déconnexion' => 'Log out', 'Préférences' => 'Preferences'],
    ];

    public static function text(string $text): string
    {
        $language = $_SESSION['user_preferences']['language'] ?? 'fr';
        return self::TEXTS[$language][$text] ?? $text;
    }
}
