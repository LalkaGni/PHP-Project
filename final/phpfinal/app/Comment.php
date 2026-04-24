<?php

namespace App;

use PDO;

class Comment
{
    private PDO $pdo;

    public function __construct(PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
        $this->ensureTable();
    }

    private function ensureTable(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `comments` (
                `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id`    INT UNSIGNED NOT NULL,
                `item_type`  VARCHAR(20)  NOT NULL,
                `item_id`    INT UNSIGNED NOT NULL,
                `body`       TEXT         NOT NULL,
                `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_item` (`item_type`, `item_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    public function getForItem(string $itemType, int $itemId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT c.id, c.user_id, c.body, c.created_at,
                   u.username,
                   COALESCE(u.avatar, '') AS avatar
            FROM comments c
            JOIN users u ON c.user_id = u.id
            WHERE c.item_type = :type AND c.item_id = :id
            ORDER BY c.created_at DESC
        ");
        $stmt->execute(['type' => $itemType, 'id' => $itemId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function add(int $userId, string $itemType, int $itemId, string $body): int
    {
        $body = trim($body);
        if ($body === '') {
            return 0;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO comments (user_id, item_type, item_id, body)
            VALUES (:uid, :type, :iid, :body)
        ");
        $stmt->execute([
            'uid'  => $userId,
            'type' => $itemType,
            'iid'  => $itemId,
            'body' => $body,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function delete(int $commentId, int $requestingUserId, bool $isAdmin): bool
    {
        if ($isAdmin) {
            $stmt = $this->pdo->prepare("DELETE FROM comments WHERE id = :id");
            return $stmt->execute(['id' => $commentId]);
        }

        $stmt = $this->pdo->prepare("DELETE FROM comments WHERE id = :id AND user_id = :uid");
        return $stmt->execute(['id' => $commentId, 'uid' => $requestingUserId]);
    }

    public function edit(int $commentId, string $newBody, int $requestingUserId, bool $isAdmin): bool
    {
        $newBody = trim($newBody);
        if ($newBody === '') {
            return false;
        }

        if ($isAdmin) {
            $stmt = $this->pdo->prepare("UPDATE comments SET body = :body WHERE id = :id");
            return $stmt->execute(['body' => $newBody, 'id' => $commentId]);
        }

        $stmt = $this->pdo->prepare(
            "UPDATE comments SET body = :body WHERE id = :id AND user_id = :uid"
        );
        return $stmt->execute(['body' => $newBody, 'id' => $commentId, 'uid' => $requestingUserId]);
    }
}
