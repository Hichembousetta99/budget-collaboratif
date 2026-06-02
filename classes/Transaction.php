<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Classe Transaction — CRUD et agrégats financiers
 */
class Transaction
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Crée une transaction
     */
    public function create(array $data): int|false
    {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO transactions
                    (user_id, categorie_id, montant, type, date, description, budget_id)
                 VALUES
                    (:uid, :cat, :montant, :type, :date, :desc, :bid)"
            );
            $stmt->execute([
                'uid'    => $data['user_id'],
                'cat'    => $data['categorie_id'] ?? null,
                'montant'=> $data['montant'],
                'type'   => $data['type'],
                'date'   => $data['date'],
                'desc'   => $data['description'] ?? null,
                'bid'    => $data['budget_id'] ?? null,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log('Transaction::create — ' . $e->getMessage());
            return false;
        }
    }

    /** Trouve une transaction par ID */
    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, c.nom AS categorie_nom, c.icone, c.couleur,
                    u.nom AS user_nom
             FROM transactions t
             LEFT JOIN categories c ON c.id = t.categorie_id
             LEFT JOIN users u ON u.id = t.user_id
             WHERE t.id = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Liste des transactions d'un utilisateur avec filtres optionnels
     */
    public function getForUser(int $userId, array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $where  = ["t.user_id = :uid"];
        $params = ['uid' => $userId];

        if (!empty($filters['type'])) {
            $where[]        = "t.type = :type";
            $params['type'] = $filters['type'];
        }
        if (!empty($filters['categorie_id'])) {
            $where[]       = "t.categorie_id = :cat";
            $params['cat'] = $filters['categorie_id'];
        }
        if (!empty($filters['date_debut'])) {
            $where[]            = "t.date >= :date_debut";
            $params['date_debut'] = $filters['date_debut'];
        }
        if (!empty($filters['date_fin'])) {
            $where[]          = "t.date <= :date_fin";
            $params['date_fin'] = $filters['date_fin'];
        }
        if (!empty($filters['budget_id'])) {
            $where[]       = "t.budget_id = :bid";
            $params['bid'] = $filters['budget_id'];
        }

        $sql = "SELECT t.*, c.nom AS categorie_nom, c.icone, c.couleur
                FROM transactions t
                LEFT JOIN categories c ON c.id = t.categorie_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY t.date DESC, t.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(":$k", $v);
        }
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Compte total pour pagination */
    public function countForUser(int $userId, array $filters = []): int
    {
        $where  = ["t.user_id = :uid"];
        $params = ['uid' => $userId];

        if (!empty($filters['type']))         { $where[] = "t.type = :type";             $params['type'] = $filters['type']; }
        if (!empty($filters['categorie_id'])) { $where[] = "t.categorie_id = :cat";      $params['cat']  = $filters['categorie_id']; }
        if (!empty($filters['date_debut']))   { $where[] = "t.date >= :date_debut";       $params['date_debut'] = $filters['date_debut']; }
        if (!empty($filters['date_fin']))     { $where[] = "t.date <= :date_fin";         $params['date_fin']   = $filters['date_fin']; }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM transactions t WHERE " . implode(' AND ', $where)
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Met à jour une transaction (appartenant à l'utilisateur) */
    public function update(int $id, int $userId, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE transactions
             SET categorie_id = :cat, montant = :montant, type = :type,
                 date = :date, description = :desc, budget_id = :bid
             WHERE id = :id AND user_id = :uid"
        );
        return $stmt->execute([
            'cat'    => $data['categorie_id'] ?? null,
            'montant'=> $data['montant'],
            'type'   => $data['type'],
            'date'   => $data['date'],
            'desc'   => $data['description'] ?? null,
            'bid'    => $data['budget_id'] ?? null,
            'id'     => $id,
            'uid'    => $userId,
        ]);
    }

    /** Supprime une transaction */
    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM transactions WHERE id = :id AND user_id = :uid"
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    // ── Agrégats ──────────────────────────────────────────────

    /** Total revenus pour un utilisateur sur une période */
    public function getTotalRevenus(int $userId, string $debut, string $fin): float
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(montant), 0)
             FROM transactions
             WHERE user_id = :uid AND type = 'revenu' AND date BETWEEN :d AND :f"
        );
        $stmt->execute(['uid' => $userId, 'd' => $debut, 'f' => $fin]);
        return (float) $stmt->fetchColumn();
    }

    /** Total dépenses pour un utilisateur sur une période */
    public function getTotalDepenses(int $userId, string $debut, string $fin): float
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(montant), 0)
             FROM transactions
             WHERE user_id = :uid AND type = 'depense' AND date BETWEEN :d AND :f"
        );
        $stmt->execute(['uid' => $userId, 'd' => $debut, 'f' => $fin]);
        return (float) $stmt->fetchColumn();
    }

    /**
     * Dépenses par catégorie (pour graphique camembert)
     */
    public function getDepensesParCategorie(int $userId, string $debut, string $fin): array
    {
        $stmt = $this->db->prepare(
            "SELECT c.nom, c.couleur, c.icone, COALESCE(SUM(t.montant), 0) AS total
             FROM transactions t
             LEFT JOIN categories c ON c.id = t.categorie_id
             WHERE t.user_id = :uid AND t.type = 'depense' AND t.date BETWEEN :d AND :f
             GROUP BY t.categorie_id, c.nom, c.couleur, c.icone
             ORDER BY total DESC"
        );
        $stmt->execute(['uid' => $userId, 'd' => $debut, 'f' => $fin]);
        return $stmt->fetchAll();
    }

    /**
     * Évolution mensuelle des dépenses (12 derniers mois)
     */
    public function getEvolutionMensuelle(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                DATE_FORMAT(date, '%Y-%m') AS mois,
                SUM(CASE WHEN type='depense' THEN montant ELSE 0 END) AS depenses,
                SUM(CASE WHEN type='revenu'  THEN montant ELSE 0 END) AS revenus
             FROM transactions
             WHERE user_id = :uid AND date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY mois
             ORDER BY mois ASC"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Dépenses consommées pour un budget (somme des dépenses liées au budget)
     */
    public function getConsommationBudget(int $budgetId): float
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(montant), 0)
             FROM transactions
             WHERE budget_id = :bid AND type = 'depense'"
        );
        $stmt->execute(['bid' => $budgetId]);
        return (float) $stmt->fetchColumn();
    }

    /**
     * Dépenses par catégorie pour un budget donné
     */
    public function getConsommationParCategorie(int $budgetId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.categorie_id, c.nom, c.icone, c.couleur,
                    COALESCE(SUM(t.montant), 0) AS total
             FROM transactions t
             LEFT JOIN categories c ON c.id = t.categorie_id
             WHERE t.budget_id = :bid AND t.type = 'depense'
             GROUP BY t.categorie_id, c.nom, c.icone, c.couleur"
        );
        $stmt->execute(['bid' => $budgetId]);
        return $stmt->fetchAll();
    }

    /**
     * Transactions d'un budget partagé (tous membres)
     */
    public function getForBudget(int $budgetId, int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, c.nom AS categorie_nom, c.icone, c.couleur, u.nom AS user_nom
             FROM transactions t
             LEFT JOIN categories c ON c.id = t.categorie_id
             LEFT JOIN users u ON u.id = t.user_id
             WHERE t.budget_id = :bid
             ORDER BY t.date DESC, t.id DESC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':bid',    $budgetId, PDO::PARAM_INT);
        $stmt->bindValue(':limit',  $limit,    PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset,   PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Stats globales pour l'admin */
    public function getGlobalStats(): array
    {
        return $this->db->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN type='depense' THEN montant ELSE 0 END) AS total_depenses,
                SUM(CASE WHEN type='revenu'  THEN montant ELSE 0 END) AS total_revenus
             FROM transactions"
        )->fetch();
    }
}
