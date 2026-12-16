<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * All the SQL for study groups. Every query is a prepared statement. places_left comes
 * from ONE query: capacity minus the COUNT of a LEFT JOIN on memberships.
 */
final class GroupModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? db();
    }

    /** Every group, earliest first (home page). @return array<int,array<string,mixed>> */
    public function all(): array
    {
        $stmt = $this->pdo->prepare('
            SELECT g.id, g.course_code, g.title, g.description, g.meets_at, g.location, g.capacity,
                   g.owner_id, u.display_name AS owner_name,
                   (g.capacity - COUNT(m.user_id)) AS places_left
            FROM study_groups g
            JOIN users u ON u.id = g.owner_id
            LEFT JOIN memberships m ON m.group_id = g.id
            GROUP BY g.id, g.course_code, g.title, g.description, g.meets_at, g.location,
                     g.capacity, g.owner_id, u.display_name
            ORDER BY g.meets_at ASC, g.id ASC
        ');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT g.id, g.course_code, g.title, g.description, g.meets_at, g.location, g.capacity,
                   g.owner_id, u.display_name AS owner_name,
                   (g.capacity - COUNT(m.user_id)) AS places_left
            FROM study_groups g
            JOIN users u ON u.id = g.owner_id
            LEFT JOIN memberships m ON m.group_id = g.id
            WHERE g.id = ?
            GROUP BY g.id, g.course_code, g.title, g.description, g.meets_at, g.location,
                     g.capacity, g.owner_id, u.display_name
        ');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** Groups that have not started yet, earliest first (JSON address). @return array<int,array<string,mixed>> */
    public function upcoming(): array
    {
        $stmt = $this->pdo->prepare('
            SELECT g.id, g.course_code, g.title, g.meets_at, g.location, g.capacity,
                   (g.capacity - COUNT(m.user_id)) AS places_left,
                   u.display_name AS owner
            FROM study_groups g
            JOIN users u ON u.id = g.owner_id
            LEFT JOIN memberships m ON m.group_id = g.id
            WHERE g.meets_at > NOW()
            GROUP BY g.id, g.course_code, g.title, g.meets_at, g.location, g.capacity, u.display_name
            ORDER BY g.meets_at ASC, g.id ASC
        ');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Groups this user owns. @return array<int,array<string,mixed>> */
    public function ownedBy(int $userId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT g.id, g.course_code, g.title, g.description, g.meets_at, g.location, g.capacity,
                   g.owner_id, u.display_name AS owner_name,
                   (g.capacity - COUNT(m.user_id)) AS places_left
            FROM study_groups g
            JOIN users u ON u.id = g.owner_id
            LEFT JOIN memberships m ON m.group_id = g.id
            WHERE g.owner_id = ?
            GROUP BY g.id, g.course_code, g.title, g.description, g.meets_at, g.location,
                     g.capacity, g.owner_id, u.display_name
            ORDER BY g.meets_at ASC, g.id ASC
        ');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Groups this user joined but does not own. @return array<int,array<string,mixed>> */
    public function joinedBy(int $userId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT g.id, g.course_code, g.title, g.description, g.meets_at, g.location, g.capacity,
                   g.owner_id, u.display_name AS owner_name,
                   (g.capacity - COUNT(m.user_id)) AS places_left
            FROM study_groups g
            JOIN users u ON u.id = g.owner_id
            LEFT JOIN memberships m ON m.group_id = g.id
            WHERE g.owner_id <> ?
              AND g.id IN (SELECT group_id FROM memberships WHERE user_id = ?)
            GROUP BY g.id, g.course_code, g.title, g.description, g.meets_at, g.location,
                     g.capacity, g.owner_id, u.display_name
            ORDER BY g.meets_at ASC, g.id ASC
        ');
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Insert the group, then a membership row for its owner (the owner counts as a member).
     * Both happen or neither does. $v holds the validated form values.
     *
     * @param array<string,string> $v
     */
    public function create(array $v, int $ownerId): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('
                INSERT INTO study_groups (owner_id, course_code, title, description, meets_at, location, capacity)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $ownerId, $v['course_code'], $v['title'], $v['description'],
                \App\Validator::meetsForDatabase($v['meets_at']), $v['location'], (int) $v['capacity'],
            ]);
            $groupId = (int) $this->pdo->lastInsertId();

            $member = $this->pdo->prepare('INSERT INTO memberships (user_id, group_id) VALUES (?, ?)');
            $member->execute([$ownerId, $groupId]);

            $this->pdo->commit();
            return $groupId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @param array<string,string> $v */
    public function update(int $id, int $ownerId, array $v): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE study_groups
            SET course_code = ?, title = ?, description = ?, meets_at = ?, location = ?, capacity = ?
            WHERE id = ? AND owner_id = ?
        ');
        $stmt->execute([
            $v['course_code'], $v['title'], $v['description'],
            \App\Validator::meetsForDatabase($v['meets_at']), $v['location'], (int) $v['capacity'],
            $id, $ownerId,
        ]);
    }

    /** Delete the group and its membership rows together. */
    public function delete(int $id, int $ownerId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $check = $this->pdo->prepare('SELECT id FROM study_groups WHERE id = ? AND owner_id = ?');
            $check->execute([$id, $ownerId]);
            if ($check->fetch() === false) {
                $this->pdo->rollBack();
                return false;
            }
            $members = $this->pdo->prepare('DELETE FROM memberships WHERE group_id = ?');
            $members->execute([$id]);
            $group = $this->pdo->prepare('DELETE FROM study_groups WHERE id = ? AND owner_id = ?');
            $group->execute([$id, $ownerId]);
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
