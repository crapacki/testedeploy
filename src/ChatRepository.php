<?php

declare(strict_types=1);

final class ChatRepository
{
    /**
     * @return array<int, array{type: string, content: string}>
     */
    public static function history(string $sessionId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT message FROM n8n_chat_histories WHERE session_id = :session_id ORDER BY id ASC'
        );
        $stmt->execute(['session_id' => $sessionId]);

        $messages = [];
        foreach ($stmt->fetchAll() as $row) {
            $decoded = json_decode((string) $row['message'], true);
            if (!is_array($decoded)) {
                continue;
            }

            $messages[] = [
                'type' => is_string($decoded['type'] ?? null) ? $decoded['type'] : 'ai',
                'content' => is_string($decoded['content'] ?? null) ? $decoded['content'] : '',
            ];
        }

        return $messages;
    }

    /**
     * Top clientes por volume de mensagens trocadas.
     *
     * @return array<int, array{session_id: string, total: int}>
     */
    public static function topByVolume(int $limit = 10): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT session_id, COUNT(*) AS total
             FROM n8n_chat_histories
             GROUP BY session_id
             ORDER BY total DESC
             LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
