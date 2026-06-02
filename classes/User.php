<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Classe User — gestion des comptes utilisateurs
 */
class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Crée un nouvel utilisateur (inactif par défaut, validation admin requise)
     */
    public function create(string $nom, string $email, string $password): int|false
    {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $stmt = $this->db->prepare(
                "INSERT INTO users (nom, email, password_hash, role, is_active)
                 VALUES (:nom, :email, :hash, 'user', 0)"
            );
            $stmt->execute(['nom' => $nom, 'email' => $email, 'hash' => $hash]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log('User::create — ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Authentifie un utilisateur — retourne le tableau user ou ['error'=>...]
     */
    public function authenticate(string $email, string $password): array|false
    {
        $user = $this->findByEmail($email);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        if (!$user['is_active']) {
            return ['error' => 'Compte non activé. Contactez l\'administrateur.'];
        }
        return $user;
    }

    /** Trouve un utilisateur par email */
    public function findByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch();
    }

    /** Trouve un utilisateur par ID */
    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Met à jour le profil (nom, email, avatar)
     */
    public function update(int $id, array $data): bool
    {
        $allowed = ['nom', 'email', 'avatar'];
        $fields  = [];
        $params  = [];
        foreach ($data as $key => $val) {
            if (in_array($key, $allowed, true)) {
                $fields[] = "$key = :$key";
                $params[$key] = $val;
            }
        }
        if (empty($fields)) {
            return false;
        }
        $params['id'] = $id;
        $sql  = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /** Change le mot de passe */
    public function changePassword(int $id, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $this->db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
        return $stmt->execute(['hash' => $hash, 'id' => $id]);
    }

    /** Récupère tous les utilisateurs (admin) */
    public function getAll(): array
    {
        return $this->db->query(
            "SELECT id, nom, email, role, created_at, is_active
             FROM users ORDER BY created_at DESC"
        )->fetchAll();
    }

    /** Active ou désactive un compte */
    public function toggleActive(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET is_active = NOT is_active WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /** Change le rôle d'un utilisateur */
    public function changeRole(int $id, string $role): bool
    {
        if (!in_array($role, ['user', 'admin'], true)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE users SET role = :role WHERE id = :id");
        return $stmt->execute(['role' => $role, 'id' => $id]);
    }

    /** Supprime un utilisateur */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /** Vérifie si un email est déjà pris */
    public function emailExists(string $email, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM users WHERE email = :email AND id != :id"
        );
        $stmt->execute(['email' => $email, 'id' => $excludeId]);
        return (bool) $stmt->fetchColumn();
    }

    /** Statistiques globales pour l'admin */
    public function getStats(): array
    {
        return $this->db->query(
            "SELECT
                COUNT(*)                  AS total,
                SUM(is_active)            AS actifs,
                SUM(NOT is_active)        AS en_attente,
                SUM(role = 'admin')       AS admins
             FROM users"
        )->fetch();
    }

    /** Liste des utilisateurs actifs pour inviter à un budget */
    public function getActiveUsers(int $excludeId = 0): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, nom, email FROM users
             WHERE is_active = 1 AND id != :id
             ORDER BY nom"
        );
        $stmt->execute(['id' => $excludeId]);
        return $stmt->fetchAll();
    }
}
