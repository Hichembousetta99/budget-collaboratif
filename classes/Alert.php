<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Classe Alert — système d'alertes de dépassement budgétaire
 */
class Alert
{
    private PDO $db;

    // Seuils d'alerte (pourcentage de consommation)
    const SEUIL_WARNING = 80.0;  // alerte orange
    const SEUIL_DANGER  = 100.0; // alerte rouge

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Crée une alerte si elle n'existe pas déjà pour ce budget/seuil
     */
    public function create(int $budgetId, int $userId, string $type, float $seuil, string $message): bool
    {
        // Évite les doublons d'alertes non lues
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM alertes
             WHERE budget_id = :bid AND user_id = :uid AND seuil = :seuil AND is_read = 0"
        );
        $stmt->execute(['bid' => $budgetId, 'uid' => $userId, 'seuil' => $seuil]);
        if ($stmt->fetchColumn() > 0) {
            return false;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO alertes (budget_id, user_id, type, seuil, message)
             VALUES (:bid, :uid, :type, :seuil, :msg)"
        );
        return $stmt->execute([
            'bid'  => $budgetId,
            'uid'  => $userId,
            'type' => $type,
            'seuil'=> $seuil,
            'msg'  => $message,
        ]);
    }

    /** Alertes non lues d'un utilisateur */
    public function getUnreadForUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, b.nom AS budget_nom
             FROM alertes a
             JOIN budgets b ON b.id = a.budget_id
             WHERE a.user_id = :uid AND a.is_read = 0
             ORDER BY a.created_at DESC"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    /** Toutes les alertes d'un utilisateur */
    public function getAllForUser(int $userId, int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.*, b.nom AS budget_nom
             FROM alertes a
             JOIN budgets b ON b.id = a.budget_id
             WHERE a.user_id = :uid
             ORDER BY a.created_at DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Marque une alerte comme lue */
    public function markRead(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE alertes SET is_read = 1 WHERE id = :id AND user_id = :uid"
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    /** Marque toutes les alertes d'un utilisateur comme lues */
    public function markAllRead(int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE alertes SET is_read = 1 WHERE user_id = :uid"
        );
        return $stmt->execute(['uid' => $userId]);
    }

    /** Compte les alertes non lues */
    public function countUnread(int $userId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM alertes WHERE user_id = :uid AND is_read = 0"
        );
        $stmt->execute(['uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Vérifie les seuils de consommation et génère les alertes manquantes.
     * Doit être appelé après chaque ajout/suppression de transaction.
     *
     * @param int   $budgetId      ID du budget à vérifier
     * @param float $plafond       Plafond global du budget
     * @param float $consommation  Somme des dépenses actuelles
     * @param array $membres       Membres du budget (tableau de ['user_id'=>...])
     */
    public function checkAndGenerate(int $budgetId, float $plafond, float $consommation, array $membres): void
    {
        if ($plafond <= 0) {
            return;
        }
        $pct = ($consommation / $plafond) * 100;

        foreach ($membres as $membre) {
            $uid = (int) $membre['id'];

            if ($pct >= self::SEUIL_DANGER) {
                $msg = sprintf(
                    'Budget dépassé ! %.2f € dépensés sur %.2f € prévus (%.0f%%)',
                    $consommation, $plafond, $pct
                );
                $this->create($budgetId, $uid, 'danger', self::SEUIL_DANGER, $msg);
            } elseif ($pct >= self::SEUIL_WARNING) {
                $msg = sprintf(
                    'Attention : %.0f%% du budget consommé (%.2f € / %.2f €)',
                    $pct, $consommation, $plafond
                );
                $this->create($budgetId, $uid, 'warning', self::SEUIL_WARNING, $msg);
            }
        }
    }

    /** Supprime les anciennes alertes (plus de 30 jours et lues) */
    public function purgeOld(): int
    {
        $stmt = $this->db->prepare(
            "DELETE FROM alertes
             WHERE is_read = 1 AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"
        );
        $stmt->execute();
        return $stmt->rowCount();
    }
}
