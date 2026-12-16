<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class MembershipModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /** Members of a group, earliest joined first. @return array<int,array<string,mixed>> */
    public function members(int $groupId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT u.id AS user_id, u.display_name, m.joined_at
            FROM memberships m
            JOIN users u ON u.id = m.user_id
            WHERE m.group_id = ?
            ORDER BY m.joined_at ASC, u.id ASC
        ');
        $stmt->execute([$groupId]);
        return $stmt->fetchAll();
    }

    public function isMember(int $groupId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM memberships WHERE group_id = ? AND user_id = ?');
        $stmt->execute([$groupId, $userId]);
        return $stmt->fetch() !== false;
    }

    /**
     * Join a group. The rules are checked here, on the server, inside one transaction
     * (the group row is locked so two people cannot take the last place together).
     *
     * @return string 'joined' | 'already' | 'full' | 'missing'
     */
    public function join(int $groupId, int $userId): string
    {
        $this->pdo->beginTransaction();
        try {
            $group = $this->pdo->prepare('SELECT capacity FROM study_groups WHERE id = ? FOR UPDATE');
            $group->execute([$groupId]);
            $capacity = $group->fetchColumn();
            if ($capacity === false) {
                $this->pdo->rollBack();
                return 'missing';
            }

            if ($this->isMember($groupId, $userId)) {
                $this->pdo->rollBack();
                return 'already';
            }

            $count = $this->pdo->prepare('SELECT COUNT(*) FROM memberships WHERE group_id = ?');
            $count->execute([$groupId]);
            if ((int) $count->fetchColumn() >= (int) $capacity) {
                $this->pdo->rollBack();
                return 'full';
            }

            $insert = $this->pdo->prepare('INSERT INTO memberships (user_id, group_id) VALUES (?, ?)');
            $insert->execute([$userId, $groupId]);
            $this->pdo->commit();
            return 'joined';
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Returns true when a membership row was removed. */
    public function leave(int $groupId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM memberships WHERE group_id = ? AND user_id = ?');
        $stmt->execute([$groupId, $userId]);
        return $stmt->rowCount() > 0;
    }
}
