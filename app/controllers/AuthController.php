<?php

namespace app\controllers;

use app\models\MemberModel;
use app\models\UserModel;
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
        $this->emailVerificationService();
        return new AuthService(new UserModel(Flight::db()));
    }

    private function passwordResetService(): PasswordResetService
    {
        return new PasswordResetService(Flight::db());
    }

    private function emailVerificationService(): EmailVerificationService
    {
        return new EmailVerificationService(Flight::db());
    }

    public function verifyEmail(): void
    {
        $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
        $verified = $this->emailVerificationService()->verify($token);
        if ($verified === null) {
            $_SESSION['flash_error'] = 'Ce lien est invalide ou a expiré. Demandez un nouveau lien.';
            Flight::redirect('/verification-email');
            return;
        }
        if ($verified['purpose'] === 'change' && isset($_SESSION['user']['id']) && (int) $_SESSION['user']['id'] === $verified['user_id']) {
            $_SESSION['user']['email'] = $verified['email'];
            Flash::set('success', 'Votre nouvelle adresse e-mail est confirmée.');
            Flight::redirect('/mon-profil');
            return;
        }
        $_SESSION['flash_success'] = $verified['purpose'] === 'change'
            ? 'Votre nouvelle adresse e-mail est confirmée.'
            : 'Votre adresse e-mail est confirmée. Vous pouvez vous connecter.';
        Flight::redirect('/connexion');
    }

    public function showEmailVerification(): void
    {
        Flight::render('auth/resend-verification', [
            'csrf' => CsrfService::token(), 'error' => $this->takeFlash(),
            'success' => $_SESSION['email_verification_success'] ?? null,
        ]);
        unset($_SESSION['email_verification_success']);
    }

    public function resendEmailVerification(): void
    {
        if (!CsrfService::isValid($_POST['_csrf'] ?? null)) {
            Flight::response()->status(422);
            Flight::render('auth/resend-verification', [
                'csrf' => CsrfService::token(), 'error' => 'Votre session a expiré. Rechargez puis réessayez.', 'success' => null,
            ]);
            return;
        }
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $link = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->emailVerificationService()->resend($email) : null;
        $_SESSION['email_verification_success'] = 'Si cette adresse correspond à un compte en attente, un lien de vérification a été envoyé.';
        if ($link !== null && (getenv('APP_ENV') ?: 'development') !== 'production') {
            $_SESSION['email_verification_demo_link'] = $link;
        } else {
            unset($_SESSION['email_verification_demo_link']);
        }
        Flight::redirect('/verification-email');
    }

    public function showForgotPassword(): void
    {
        Flight::render('auth/forgot-password', [
            'csrf' => CsrfService::token(),
            'success' => $_SESSION['password_reset_success'] ?? null,
            'error' => null,
        ]);
        unset($_SESSION['password_reset_success']);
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
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
            $link = $this->passwordResetService()->request($email);
        }

        $_SESSION['password_reset_success'] = 'Si cette adresse correspond à un compte actif, un lien de réinitialisation a été envoyé.';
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
            $verification = $this->emailVerificationService();
            $user = $this->service()->register(
                is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '',
                is_string($_POST['email'] ?? null) ? $_POST['email'] : '',
                is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
                is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : ''
            );
            (new MemberModel(Flight::db()))->ensureForUser($user);
            $link = $verification->issue((int) $user['id'], $user['email'], 'registration');
            $_SESSION['email_verification_success'] = 'Compte créé. Confirmez votre adresse e-mail avant de vous connecter.';
            if ((getenv('APP_ENV') ?: 'development') !== 'production') {
                $_SESSION['email_verification_demo_link'] = $link;
            }
            Flight::redirect('/verification-email');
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

    private function takeSuccessFlash(): ?string
    {
        $message = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);
        return $message;
    }
}
