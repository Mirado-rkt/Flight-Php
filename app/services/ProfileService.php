<?php

namespace app\services;

use app\models\UserModel;

class ProfileService
{
    private UserModel $users;
    public function __construct(UserModel $users) { $this->users = $users; }

    public function update(int $userId, array $input): array
    {
        $user = $this->users->findById($userId);
        if ($user === null) { return ['missing' => true, 'errors' => [], 'data' => []]; }

        $errors = [];
        if (array_key_exists('role', $input)) {
            $errors['role'] = 'Le rôle ne peut pas être modifié depuis le profil.';
        }
        $name = is_string($input['full_name'] ?? null) ? trim($input['full_name']) : null;
        $email = is_string($input['email'] ?? null) ? trim($input['email']) : null;
        if ($name === null || $name === '' || mb_strlen($name) > 150) {
            $errors['full_name'] = 'Le nom complet est obligatoire et limité à 150 caractères.';
        }
        if ($email === null || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors['email'] = 'Saisissez une adresse e-mail valide (254 caractères maximum).';
        } elseif ($this->users->findByEmail($email, $userId) !== null) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        $currentPassword = $input['current_password'] ?? null;
        $newPassword = $input['new_password'] ?? null;
        $confirmation = $input['password_confirmation'] ?? null;
        if (!is_string($currentPassword) || !is_string($newPassword) || !is_string($confirmation)) {
            $errors['current_password'] = 'Les mots de passe doivent être des valeurs textuelles.';
            $currentPassword = $newPassword = $confirmation = '';
        }
        $changePassword = $newPassword !== '' || $confirmation !== '' || $currentPassword !== '';
        if ($changePassword) {
            if ($currentPassword === '' || !password_verify($currentPassword, $user['password_hash'])) {
                $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
            }
            if (strlen($newPassword) < 8 || strlen($newPassword) > 4096) {
                $errors['new_password'] = 'Le nouveau mot de passe doit contenir entre 8 et 4096 caractères.';
            }
            if ($newPassword !== $confirmation) {
                $errors['password_confirmation'] = 'La confirmation ne correspond pas au nouveau mot de passe.';
            }
        }

        $data = ['full_name' => $name ?? '', 'email' => $email ?? '', 'pending_email' => $user['pending_email'] ?? null];
        if ($errors !== []) { return ['missing' => false, 'errors' => $errors, 'data' => $data, 'email_change_requested' => null]; }

        $emailChanged = strcasecmp($email, (string) $user['email']) !== 0;
        $updates = ['full_name' => $name];
        if ($emailChanged) {
            // L'ancienne adresse reste active jusqu'à confirmation de la nouvelle.
            $updates['pending_email'] = $email;
        }
        if ($changePassword) { $updates['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT); }
        $this->users->update($userId, $updates);

        $data['email'] = $user['email'];
        $data['pending_email'] = $emailChanged ? $email : ($user['pending_email'] ?? null);

        return [
            'missing' => false,
            'errors' => [],
            'data' => $data,
            'email_change_requested' => $emailChanged ? $email : null,
        ];
    }
}
