<?php

namespace app\controllers;

use app\services\CsrfService;
use app\services\Flash;
use app\services\UserPreferenceService;
use Flight;

class PreferenceController
{
    public function show(): void
    {
        $service = new UserPreferenceService(Flight::db());
        $preferences = $service->get((int) $_SESSION['user']['id']);
        $_SESSION['user_preferences'] = $preferences;
        Flight::render('preferences/edit', [
            'preferences' => $preferences, 'csrf' => CsrfService::token(),
            'success' => Flash::pull('success'), 'error' => Flash::pull('error'),
        ]);
    }

    public function update(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403); Flight::render('errors/403'); return;
        }
        $language = $_POST['language'] ?? '';
        if (!in_array($language, ['fr', 'en'], true)) {
            Flash::set('error', 'Choisissez une langue valide.');
            Flight::redirect('/mes-preferences');
            return;
        }
        $enabled = ($_POST['notifications_enabled'] ?? '') === '1';
        $service = new UserPreferenceService(Flight::db());
        $userId = (int) $_SESSION['user']['id'];
        $service->save($userId, $language, $enabled);
        $_SESSION['user_preferences'] = $service->get($userId);
        Flash::set('success', 'Vos préférences ont été enregistrées.');
        Flight::redirect('/mes-preferences');
    }
}
