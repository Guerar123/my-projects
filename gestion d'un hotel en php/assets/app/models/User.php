<?php
declare(strict_types=1);

class User
{
    public function __construct(private PDO $db) {}

    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT id_user, nom, email, password_hash, role, is_active
                FROM utilisateurs
                WHERE email = :email
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row ?: null;
    }
}
