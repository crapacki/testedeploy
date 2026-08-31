<?php

declare(strict_types=1);

final class DashboardRepository
{
    /**
     * @return array<string, mixed>
     */
    public static function kpis(): array
    {
        $pdo = Database::pdo();

        $total = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();

        $associados = (int) $pdo->query(
            "SELECT COUNT(*) FROM customers WHERE prospect_stage = 'ASSOCIADO'"
        )->fetchColumn();

        $followupsPendentes = (int) $pdo->query(
            "SELECT COUNT(*) FROM customers WHERE followup = true AND (replied_fu IS NULL OR replied_fu = false)"
        )->fetchColumn();

        $pagamentosAbertos = (int) $pdo->query(
            "SELECT COUNT(*) FROM customers
             WHERE payment_url IS NOT NULL
               AND (payment_due_at IS NULL OR payment_due_at >= now())
               AND prospect_stage IS DISTINCT FROM 'ASSOCIADO'"
        )->fetchColumn();

        return [
            'total' => $total,
            'associados' => $associados,
            'conversao' => $total > 0 ? round(($associados / $total) * 100, 1) : 0.0,
            'followups_pendentes' => $followupsPendentes,
            'pagamentos_abertos' => $pagamentosAbertos,
        ];
    }

    /**
     * @return array<int, array{stage: string, total: int}>
     */
    public static function byStage(): array
    {
        $stmt = Database::pdo()->query(
            "SELECT COALESCE(NULLIF(prospect_stage, ''), 'Sem estagio') AS stage, COUNT(*) AS total
             FROM customers
             GROUP BY stage
             ORDER BY total DESC"
        );

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function pendingFollowups(int $limit = 8): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT * FROM customers
             WHERE followup = true AND (replied_fu IS NULL OR replied_fu = false)
             ORDER BY last_msg DESC NULLS LAST
             LIMIT :limit"
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function recentCustomers(int $limit = 8): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM customers ORDER BY last_msg DESC NULLS LAST LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
