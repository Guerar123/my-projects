<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/helpers/Session.php';
require_once dirname(__DIR__) . '/models/User.php';
class AuthController
{
    public function __construct(private PDO $db) {}

    public function login(string $email, string $password): array
    {
        Session::start();

        $email = trim($email);
        $password = (string)$password;

        if ($email === '' || $password === '') {
            return ['ok' => false, 'message' => "Veuillez remplir tous les champs."];
        }

        $userModel = new User($this->db);
        $user = $userModel->findByEmail($email);

        if (!$user) {
            return ['ok' => false, 'message' => "Email ou mot de passe incorrect."];
        }

        if ((int)$user['is_active'] !== 1) {
            return ['ok' => false, 'message' => "Compte désactivé. Contactez l'administrateur."];
        }

        if (!password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'message' => "Email ou mot de passe incorrect."];
        }

        // OK : session
        Session::regenerate();
        Session::set('user', [
            'id'    => (int)$user['id_user'],
            'nom'   => $user['nom'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ]);

        return ['ok' => true, 'message' => "Connexion réussie."];
    }
}
