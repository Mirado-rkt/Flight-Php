<?php

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\MemberModel;
use app\models\UserModel;
use app\services\AuditService;
use app\services\AuthService;
use app\services\CsrfService;
use app\services\EmailVerificationService;
use app\services\Flash;
use app\services\PasswordResetService;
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

    private function passwordResetService(): PasswordResetService
    {
        return new PasswordResetService(Flight::db());
    }

    public function showForgotPassword(): void
    {
        Flight::render('auth/forgot-password', [
            'csrf' => CsrfService::token(),
            'success' => $_SESSION['password_reset_success'] ?? null,
            'error' => $_SESSION['password_reset_error'] ?? null,
        ]);
        unset($_SESSION['password_reset_success']);
        unset($_SESSION['password_reset_error']);
    }

    public function requestPasswordReset(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(422);
            Flight::render('auth/forgot-password', [
                'csrf' => CsrfService::token(), 'success' => null,
                'error' => 'Votre session a expiré. Rechargez le formulaire puis réessayez.',
            ]);
            return;
        }

        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $link = null;
        $emailRecognized = false;
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
            $user = (new UserModel(Flight::db()))->findByEmail($email);
            $emailRecognized = $user !== null && (int) $user['is_active'] === 1;
            if ($emailRecognized) {
                $link = $this->passwordResetService()->request($email);
            }
        }

        if ($emailRecognized) {
            $_SESSION['password_reset_success'] = 'Un lien de réinitialisation a été envoyé à cette adresse e-mail.';
            unset($_SESSION['password_reset_error']);
        } else {
            $_SESSION['password_reset_error'] = 'Adresse e-mail non reconnue. Vérifiez l’adresse saisie ou créez un compte.';
            unset($_SESSION['password_reset_success']);
        }
        if ($link !== null && (getenv('APP_ENV') ?: 'development') !== 'production') {
            $_SESSION['password_reset_demo_link'] = $link;
        } else {
            unset($_SESSION['password_reset_demo_link']);
        }
        Flight::redirect('/mot-de-passe-oublie');
    }

    public function showResetPassword(): void
    {
        $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
        Flight::render('auth/reset-password', [
            'csrf' => CsrfService::token(), 'token' => $token,
            'error' => $this->takeFlash(), 'success' => null,
        ]);
    }

    public function resetPassword(): void
    {
        $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
        $error = null;

        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            $error = 'Votre session a expiré. Rechargez le formulaire puis réessayez.';
        } elseif (strlen($password) < 8 || strlen($password) > 4096) {
            $error = 'Le mot de passe doit contenir entre 8 et 4096 caractères.';
        } elseif ($password !== $confirmation) {
            $error = 'Les deux mots de passe ne correspondent pas.';
        } elseif (!$this->passwordResetService()->consume($token, $password)) {
            $error = 'Ce lien est invalide ou a expiré. Demandez un nouveau lien.';
        }

        if ($error !== null) {
            Flight::response()->status(422);
            Flight::render('auth/reset-password', [
                'csrf' => CsrfService::token(), 'token' => $token, 'error' => $error, 'success' => null,
            ]);
            return;
        }

        $_SESSION['flash_success'] = 'Votre mot de passe a été modifié. Vous pouvez vous connecter.';
        Flight::redirect('/connexion');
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
            $link = (new EmailVerificationService(Flight::db(), new UserModel(Flight::db())))
                ->createToken((int) $user['id'], (string) $user['email']);
            $this->startUserSession($user);
            if ($this->isDemoAuthAllowed()) {
                $_SESSION['email_verification_demo_link'] = $link;
            }
            Flash::set('success', 'Compte créé. Un lien de vérification a été envoyé à votre adresse e-mail.');
            Flight::redirect('/mon-profil');
        } catch (InvalidArgumentException $exception) {
            $this->renderRegister($exception->getMessage());
        } catch (PDOException $exception) {
            $this->renderRegister('Impossible de créer ce compte. Vérifiez que l’adresse e-mail n’est pas déjà utilisée.');
        } catch (Throwable $exception) {
            $this->renderRegister('Une erreur est survenue pendant la création du compte.');
        }
    }

    public function verifyEmail(): void
    {
        $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
        $result = (new EmailVerificationService(Flight::db(), new UserModel(Flight::db())))
            ->verifyToken($token);

        if ($result['ok']) {
            unset($_SESSION['email_verification_demo_link']);
            if (isset($_SESSION['user']) && (int) $_SESSION['user']['id'] === (int) ($result['user']['id'] ?? 0)) {
                $_SESSION['user']['email'] = $result['user']['email'];
                $_SESSION['user']['pending_email'] = null;
                $_SESSION['user']['email_verified_at'] = $result['user']['email_verified_at'];
            }
            Flash::set('success', 'Votre adresse e-mail a été vérifiée avec succès.');
            Flight::redirect(isset($_SESSION['user']) ? '/books' : '/connexion');
            return;
        }

        Flash::set('error', $result['error'] ?? 'Lien de vérification invalide ou expiré.');
        Flight::redirect(isset($_SESSION['user']) ? '/mon-profil' : '/connexion');
    }

    public function resendVerification(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(403);
            Flight::render('errors/403');
            return;
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $user = (new UserModel(Flight::db()))->findById($userId);
        if ($user === null) {
            unset($_SESSION['user']);
            Flight::redirect('/connexion');
            return;
        }

        $targetEmail = !empty($user['pending_email']) ? (string) $user['pending_email'] : (string) $user['email'];
        if (empty($user['pending_email']) && !empty($user['email_verified_at'])) {
            Flash::set('success', 'Votre adresse e-mail est déjà vérifiée.');
            Flight::redirect('/mon-profil');
            return;
        }

        $link = (new EmailVerificationService(Flight::db(), new UserModel(Flight::db())))
            ->createToken($userId, $targetEmail);
        if ($this->isDemoAuthAllowed()) {
            $_SESSION['email_verification_demo_link'] = $link;
        }
        Flash::set('success', 'Un nouveau lien de vérification a été envoyé à ' . $targetEmail . '.');
        Flight::redirect('/mon-profil');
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
            'success' => $this->takeSuccessFlash(),
            'demoEnabled' => (getenv('APP_ENV') ?: 'development') !== 'production',
        ]);
    }

    public function login(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            $this->renderLogin('Votre session a expiré. Rechargez le formulaire puis réessayez.');
            return;
        }
        $email = (string) ($_POST['email'] ?? '');
        $user = $this->service()->authenticate(
            $email,
            (string) ($_POST['password'] ?? '')
        );
        if ($user === null) {
            $db = Flight::db();
            $existing = (new UserModel($db))->findByEmail($email);
            (new AuditService(new AuditLogModel($db)))->log(
                'login_failed',
                $existing !== null ? (int) $existing['id'] : null,
                trim($email) !== '' ? trim($email) : null,
                'user',
                $existing !== null ? (int) $existing['id'] : null,
                'Tentative de connexion échouée',
                $_SERVER['REMOTE_ADDR'] ?? null
            );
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
        $_SESSION['user_preferences'] = (new \app\services\UserPreferenceService(Flight::db()))->get((int) $user['id']);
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

    private function takeSuccessFlash(): ?string
    {
        $message = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);
        return $message;
    }
}
