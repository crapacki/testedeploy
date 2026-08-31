<?php

declare(strict_types=1);

final class UserRepository
{
    public static function countAll(): int
    {
        $stmt = Database::pdo()->query('SELECT COUNT(*) FROM app_users');

        return (int) $stmt->fetchColumn();
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM app_users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $user = $stmt->fetch();

        return $user === false ? null : $user;
    }

    public static function findById(string $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM app_users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user === false ? null : $user;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $stmt = Database::pdo()->query('SELECT * FROM app_users ORDER BY created_at ASC');

        return $stmt->fetchAll();
    }

    public static function create(string $name, string $email, string $password, string $role): string
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO app_users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, :role)
             RETURNING id'
        );

        $stmt->execute([
            'name' => trim($name),
            'email' => mb_strtolower(trim($email)),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
        ]);

        return (string) $stmt->fetchColumn();
    }

    public static function setActive(string $id, bool $active): void
    {
        $stmt = Database::pdo()->prepare('UPDATE app_users SET active = :active WHERE id = :id');
        $stmt->execute(['active' => pg_bool($active), 'id' => $id]);
    }

    public static function resetPassword(string $id, string $password): void
    {
        $stmt = Database::pdo()->prepare('UPDATE app_users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $id,
        ]);
    }

    public static function emailExists(string $email): bool
    {
        $stmt = Database::pdo()->prepare('SELECT 1 FROM app_users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);

        return $stmt->fetchColumn() !== false;
    }
}
