<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use PDOException;

final class UserModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /** @return array<string,mixed>|null */
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, username, display_name, password_hash FROM users WHERE username = ?'
        );
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** Returns the new id, or null when the username is already taken (duplicate key). */
    public function create(string $username, string $displayName, string $passwordHash): ?int
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO users (username, display_name, password_hash) VALUES (?, ?, ?)'
            );
            $stmt->execute([$username, $displayName, $passwordHash]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                return null;
            }
            throw $e;
        }
        return (int) $this->pdo->lastInsertId();
    }
}
