<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Classe Budget — gestion des budgets individuels et partagés
 */
class Budget
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Crée un nouveau budget et l'associe à son créateur comme 'owner'
     */
    public function create(array $data): int|false
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "INSERT INTO budgets
                    (nom, periode, plafond_global, date_debut, date_fin, is_shared, created_by, description)
                 VALUES
                    (:nom, :periode, :plafond, :debut, :fin, :shared, :uid, :desc)"
            );
            $stmt->execute([
                'nom'    => $data['nom'],
                'periode'=> $data['periode'],
                'plafond'=> $data['plafond_global'],
                'debut'  => $data['date_debut'],
                'fin'    => $data['date_fin'],
                'shared' => (int) ($data['is_shared'] ?? 0),
                'uid'    => $data['created_by'],
                'desc'   => $data['description'] ?? null,
            ]);
            $budgetId = (int) $this->db->lastInsertId();

            // Ajoute le créateur comme owner
            $this->db->prepare(
                "INSERT INTO budget_membres (budget_id, user_id, role) VALUES (?, ?, 'owner')"
            )->execute([$budgetId, $data['created_by']]);

            $this->db->commit();
            return $budgetId;
        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log('Budget::create — ' . $e->getMessage());
            return false;
        }
    }

    /** Trouve un budget par ID */
    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, u.nom AS createur_nom
             FROM budgets b
             JOIN users u ON u.id = b.created_by
             WHERE b.id = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Budgets auxquels l'utilisateur a accès (créateur ou membre)
     */
    public function getForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT b.*, bm.role AS membre_role, u.nom AS createur_nom
             FROM budgets b
             JOIN budget_membres bm ON bm.budget_id = b.id AND bm.user_id = :uid
             JOIN users u ON u.id = b.created_by
             ORDER BY b.date_debut DESC"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    /** Met à jour un budget (seul le créateur peut modifier) */
    public function update(int $id, int $userId, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE budgets
             SET nom = :nom, periode = :periode, plafond_global = :plafond,
                 date_debut = :debut, date_fin = :fin, is_shared = :shared,
                 description = :desc
             WHERE id = :id AND created_by = :uid"
        );
        return $stmt->execute([
            'nom'    => $data['nom'],
            'periode'=> $data['periode'],
            'plafond'=> $data['plafond_global'],
            'debut'  => $data['date_debut'],
            'fin'    => $data['date_fin'],
            'shared' => (int) ($data['is_shared'] ?? 0),
            'desc'   => $data['description'] ?? null,
            'id'     => $id,
            'uid'    => $userId,
        ]);
    }

    /** Supprime un budget et toutes ses données associées */
    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM budgets WHERE id = :id AND created_by = :uid"
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    // ── Membres ───────────────────────────────────────────────

    /** Ajoute un membre au budget */
    public function addMember(int $budgetId, int $userId, string $role = 'member'): bool
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT IGNORE INTO budget_membres (budget_id, user_id, role)
                 VALUES (:bid, :uid, :role)"
            );
            return $stmt->execute(['bid' => $budgetId, 'uid' => $userId, 'role' => $role]);
        } catch (PDOException $e) {
            error_log('Budget::addMember — ' . $e->getMessage());
            return false;
        }
    }

    /** Retire un membre du budget */
    public function removeMember(int $budgetId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM budget_membres
             WHERE budget_id = :bid AND user_id = :uid AND role != 'owner'"
        );
        return $stmt->execute(['bid' => $budgetId, 'uid' => $userId]);
    }

    /** Récupère les membres d'un budget */
    public function getMembers(int $budgetId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nom, u.email, bm.role, bm.joined_at
             FROM budget_membres bm
             JOIN users u ON u.id = bm.user_id
             WHERE bm.budget_id = :bid
             ORDER BY bm.role DESC, u.nom"
        );
        $stmt->execute(['bid' => $budgetId]);
        return $stmt->fetchAll();
    }

    /** Vérifie qu'un utilisateur est membre d'un budget */
    public function isMember(int $budgetId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM budget_membres WHERE budget_id = :bid AND user_id = :uid"
        );
        $stmt->execute(['bid' => $budgetId, 'uid' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    /** Rôle de l'utilisateur dans un budget */
    public function getMemberRole(int $budgetId, int $userId): string|false
    {
        $stmt = $this->db->prepare(
            "SELECT role FROM budget_membres WHERE budget_id = :bid AND user_id = :uid"
        );
        $stmt->execute(['bid' => $budgetId, 'uid' => $userId]);
        return $stmt->fetchColumn();
    }

    // ── Plafonds catégories ───────────────────────────────────

    /** Définit les plafonds par catégorie pour un budget */
    public function setCategoryLimit(int $budgetId, int $categoryId, float $plafond): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO budget_categories (budget_id, categorie_id, plafond)
             VALUES (:bid, :cid, :plafond)
             ON DUPLICATE KEY UPDATE plafond = :plafond"
        );
        return $stmt->execute([
            'bid'    => $budgetId,
            'cid'    => $categoryId,
            'plafond'=> $plafond,
        ]);
    }

    /** Récupère les plafonds par catégorie d'un budget */
    public function getCategoryLimits(int $budgetId): array
    {
        $stmt = $this->db->prepare(
            "SELECT bc.*, c.nom, c.icone, c.couleur
             FROM budget_categories bc
             JOIN categories c ON c.id = bc.categorie_id
             WHERE bc.budget_id = :bid"
        );
        $stmt->execute(['bid' => $budgetId]);
        return $stmt->fetchAll();
    }

    /** Supprime un plafond de catégorie */
    public function removeCategoryLimit(int $budgetId, int $categoryId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM budget_categories WHERE budget_id = :bid AND categorie_id = :cid"
        );
        return $stmt->execute(['bid' => $budgetId, 'cid' => $categoryId]);
    }

    /** Tous les budgets partagés (admin) */
    public function getAllShared(): array
    {
        return $this->db->query(
            "SELECT b.*, u.nom AS createur_nom,
                    (SELECT COUNT(*) FROM budget_membres bm WHERE bm.budget_id = b.id) AS nb_membres
             FROM budgets b
             JOIN users u ON u.id = b.created_by
             WHERE b.is_shared = 1
             ORDER BY b.created_at DESC"
        )->fetchAll();
    }

    /** Statistiques budgets pour l'admin */
    public function getStats(): array
    {
        return $this->db->query(
            "SELECT
                COUNT(*) AS total,
                SUM(is_shared) AS partages,
                SUM(NOT is_shared) AS individuels
             FROM budgets"
        )->fetch();
    }
}
