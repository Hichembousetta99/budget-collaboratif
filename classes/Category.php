<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Classe Category — gestion des catégories de transactions
 */
class Category
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Toutes les catégories accessibles par l'utilisateur
     * (catégories par défaut + catégories personnelles)
     */
    public function getAllForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM categories
             WHERE is_default = 1 OR user_id = :uid
             ORDER BY is_default DESC, nom ASC"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    /** Récupère une catégorie par ID */
    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Crée une nouvelle catégorie personnalisée
     */
    public function create(int $userId, string $nom, string $type, string $icone, string $couleur): int|false
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO categories (nom, type, icone, couleur, user_id, is_default)
                 VALUES (:nom, :type, :icone, :couleur, :uid, 0)"
            );
            $stmt->execute([
                'nom'    => $nom,
                'type'   => $type,
                'icone'  => $icone,
                'couleur'=> $couleur,
                'uid'    => $userId,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log('Category::create — ' . $e->getMessage());
            return false;
        }
    }

    /** Met à jour une catégorie personnalisée */
    public function update(int $id, int $userId, string $nom, string $type, string $icone, string $couleur): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE categories
             SET nom = :nom, type = :type, icone = :icone, couleur = :couleur
             WHERE id = :id AND user_id = :uid AND is_default = 0"
        );
        return $stmt->execute([
            'nom'    => $nom,
            'type'   => $type,
            'icone'  => $icone,
            'couleur'=> $couleur,
            'id'     => $id,
            'uid'    => $userId,
        ]);
    }

    /** Supprime une catégorie personnalisée */
    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM categories WHERE id = :id AND user_id = :uid AND is_default = 0"
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    /** Catégories par type (pour les formulaires de transaction) */
    public function getByType(int $userId, string $type): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM categories
             WHERE (is_default = 1 OR user_id = :uid)
               AND (type = :type OR type = 'both')
             ORDER BY nom"
        );
        $stmt->execute(['uid' => $userId, 'type' => $type]);
        return $stmt->fetchAll();
    }

    /**
     * Toutes les catégories (admin)
     */
    public function getAll(): array
    {
        return $this->db->query(
            "SELECT c.*, u.nom AS user_nom
             FROM categories c
             LEFT JOIN users u ON u.id = c.user_id
             ORDER BY c.is_default DESC, c.nom"
        )->fetchAll();
    }
}
