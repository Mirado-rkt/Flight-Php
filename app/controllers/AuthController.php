<?php

namespace app\controllers;

use app\models\MemberModel;
use app\models\UserModel;
use app\services\AuthService;
use app\services\CsrfService;
use Flight;
use InvalidArgumentException;
use PDOException;
use Throwable;

class AuthController
{
    private function service(): AuthService
    {
        return new AuthService(new UserModel(Flight::db()));
    }

    public function showRegister(): void
    {
        if (isset($_SESSION['user'])) {
            Flight::redirect('/books');
            return;
        }
        Flight::render('auth/register', ['csrf' => CsrfService::token(), 'error' => $this->takeFlash()]);
    }

    public function register(): void
    {
        if (isset($_SESSION['user'])) {
            Flight::redirect('/books');
            return;
        }
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            $this->renderRegister('Votre session a expiré. Rechargez le formulaire puis réessayez.');
            return;
        }
        try {
            $user = $this->service()->register(
                is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '',
                is_string($_POST['email'] ?? null) ? $_POST['email'] : '',
                is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
                is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : ''
            );
            (new MemberModel(Flight::db()))->ensureForUser($user);
            $this->startUserSession($user);
            Flight::redirect('/books');
        } catch (InvalidArgumentException $exception) {
            $this->renderRegister($exception->getMessage());
        } catch (PDOException $exception) {
            $this->renderRegister('Impossible de créer ce compte. Vérifiez que l’adresse e-mail n’est pas déjà utilisée.');
        } catch (Throwable $exception) {
            $this->renderRegister('Une erreur est survenue pendant la création du compte.');
        }
    }

    public function showLogin(): void
    {
        if (isset($_SESSION['user'])) {
            Flight::redirect('/books');
            return;
        }
        Flight::render('auth/login', [
            'csrf' => CsrfService::token(),
            'error' => $this->takeFlash(),
            'demoEnabled' => (getenv('APP_ENV') ?: 'development') !== 'production',
        ]);
    }

    public function login(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            $this->renderLogin('Votre session a expiré. Rechargez le formulaire puis réessayez.');
            return;
        }
        $user = $this->service()->authenticate(
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['password'] ?? '')
        );
        if ($user === null) {
            $this->renderLogin('Adresse e-mail ou mot de passe incorrect.');
            return;
        }
        $this->startUserSession($user);
        Flight::redirect('/books');
    }

    public function quickLogin(): void
    {
        if ((getenv('APP_ENV') ?: 'development') === 'production') {
            Flight::response()->status(404);
            Flight::render('errors/404');
            return;
        }
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            $this->renderLogin('Votre session a expiré. Rechargez la page puis réessayez.');
            return;
        }

        $accounts = [
            'utilisateur' => 'aina.utilisateur@bibliotheque.test',
            'gestionnaire' => 'miora.gestionnaire@bibliotheque.test',
            'administrateur' => 'tovo.admin@bibliotheque.test',
        ];
        $user = $this->service()->authenticateDemo(
            (string) ($_POST['role'] ?? ''),
            $accounts,
            getenv('DEMO_PASSWORD') ?: 'password'
        );
        if ($user === null) {
            $this->renderLogin('Compte de démonstration introuvable. Importez les données de démonstration.');
            return;
        }
        $this->startUserSession($user);
        Flight::redirect('/books');
    }

    public function logout(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        Flight::redirect('/connexion');
    }

    private function startUserSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    private function renderLogin(string $error): void
    {
        Flight::response()->status(422);
        Flight::render('auth/login', [
            'csrf' => CsrfService::token(), 'error' => $error,
            'demoEnabled' => (getenv('APP_ENV') ?: 'development') !== 'production',
        ]);
    }

    private function renderRegister(string $error): void
    {
        $field = stripos($error, 'nom complet') !== false ? 'full_name' : null;
        if (stripos($error, 'e-mail') !== false || stripos($error, 'adresse') !== false) {
            $field = 'email';
        } elseif (stripos($error, 'mot de passe') !== false || stripos($error, 'correspondent') !== false) {
            $field = stripos($error, 'correspondent') !== false ? 'password_confirmation' : 'password';
        }
        Flight::response()->status(422);
        Flight::render('auth/register', [
            'csrf' => CsrfService::token(),
            'error' => $field === null ? $error : null,
            'errors' => $field === null ? [] : [$field => $error],
            'data' => [
                'full_name' => is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '',
                'email' => is_string($_POST['email'] ?? null) ? $_POST['email'] : '',
            ],
        ]);
    }

    private function takeFlash(): ?string
    {
        $message = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);
        return $message;
    }
}
