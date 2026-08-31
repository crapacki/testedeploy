<?php

declare(strict_types=1);

final class CustomerRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function search(string $term = '', string $stage = '', string $followup = ''): array
    {
        $sql = 'SELECT * FROM customers WHERE 1 = 1';
        $params = [];

        if ($term !== '') {
            $sql .= ' AND (
                name ILIKE :term
                OR razao_social ILIKE :term
                OR phone_number ILIKE :term
                OR email ILIKE :term
                OR cnpj ILIKE :term
            )';
            $params['term'] = '%' . $term . '%';
        }

        if ($stage !== '') {
            if ($stage === '__none__') {
                $sql .= ' AND (prospect_stage IS NULL OR prospect_stage = \'\')';
            } else {
                $sql .= ' AND prospect_stage = :stage';
                $params['stage'] = $stage;
            }
        }

        if ($followup === 'pending') {
            $sql .= ' AND followup = true AND (replied_fu IS NULL OR replied_fu = false)';
        }

        $sql .= ' ORDER BY last_msg DESC NULLS LAST LIMIT 500';

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function find(string $phoneNumber): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM customers WHERE phone_number = :phone LIMIT 1');
        $stmt->execute(['phone' => $phoneNumber]);
        $customer = $stmt->fetch();

        return $customer === false ? null : $customer;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allGroupedByStage(): array
    {
        $stmt = Database::pdo()->query('SELECT * FROM customers ORDER BY last_msg DESC NULLS LAST');
        $rows = $stmt->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $stage = $row['prospect_stage'] ?? '';
            $grouped[$stage === null || $stage === '' ? '' : $stage][] = $row;
        }

        return $grouped;
    }

    /**
     * @return array<int, string>
     */
    public static function distinctStages(): array
    {
        $stmt = Database::pdo()->query(
            "SELECT DISTINCT prospect_stage FROM customers
             WHERE prospect_stage IS NOT NULL AND prospect_stage <> ''
             ORDER BY prospect_stage"
        );

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function updateStage(string $phoneNumber, string $newStage, ?string $changedBy): ?string
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT prospect_stage FROM customers WHERE phone_number = :phone FOR UPDATE');
            $stmt->execute(['phone' => $phoneNumber]);
            $current = $stmt->fetch();

            if ($current === false) {
                $pdo->rollBack();
                return null;
            }

            $oldStage = $current['prospect_stage'];
            $normalizedStage = $newStage === '' ? null : $newStage;

            $update = $pdo->prepare('UPDATE customers SET prospect_stage = :stage WHERE phone_number = :phone');
            $update->execute(['stage' => $normalizedStage, 'phone' => $phoneNumber]);

            $history = $pdo->prepare(
                'INSERT INTO stage_history (customer_phone_number, from_stage, to_stage, changed_by)
                 VALUES (:phone, :from_stage, :to_stage, :changed_by)'
            );
            $history->execute([
                'phone' => $phoneNumber,
                'from_stage' => $oldStage,
                'to_stage' => $normalizedStage,
                'changed_by' => $changedBy,
            ]);

            $pdo->commit();

            return $oldStage;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function toggleFollowupReplied(string $phoneNumber, bool $replied): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE customers SET replied_fu = :replied WHERE phone_number = :phone'
        );
        $stmt->execute(['replied' => pg_bool($replied), 'phone' => $phoneNumber]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function stageHistory(string $phoneNumber): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT sh.*, u.name AS changed_by_name
             FROM stage_history sh
             LEFT JOIN app_users u ON u.id = sh.changed_by
             WHERE sh.customer_phone_number = :phone
             ORDER BY sh.changed_at DESC'
        );
        $stmt->execute(['phone' => $phoneNumber]);

        return $stmt->fetchAll();
    }
}
