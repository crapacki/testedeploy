<?php

declare(strict_types=1);

final class NoteRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forCustomer(string $phoneNumber): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT n.*, u.name AS author_name
             FROM customer_notes n
             LEFT JOIN app_users u ON u.id = n.author_id
             WHERE n.customer_phone_number = :phone
             ORDER BY n.created_at DESC'
        );
        $stmt->execute(['phone' => $phoneNumber]);

        return $stmt->fetchAll();
    }

    public static function create(string $phoneNumber, string $authorId, string $note): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO customer_notes (customer_phone_number, author_id, note)
             VALUES (:phone, :author_id, :note)'
        );
        $stmt->execute([
            'phone' => $phoneNumber,
            'author_id' => $authorId,
            'note' => trim($note),
        ]);
    }
}
