<?php

namespace App;

use PDO;

class Like
{
    private PDO $pdo;

    public function __construct(PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS `likes_generic` (
                `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id`   INT UNSIGNED NOT NULL,
                `item_id`   INT UNSIGNED NOT NULL,
                `item_type` VARCHAR(32)  NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `user_item_type_unique` (`user_id`,`item_id`,`item_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;'
        );
    }

    public function addLike(int $userId, int $itemId, string $itemType): bool
    {
        $stmt = $this->pdo->prepare('INSERT INTO likes_generic (user_id, item_id, item_type) VALUES (:u, :i, :t)');
        try {
            return (bool)$stmt->execute(['u' => $userId, 'i' => $itemId, 't' => $itemType]);
        } catch (\PDOException $e) {
            return false;
        }
    }

    public function deleteLike(int $userId, int $itemId, string $itemType): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM likes_generic WHERE user_id = :u AND item_id = :i AND item_type = :t');
        return (bool)$stmt->execute(['u' => $userId, 'i' => $itemId, 't' => $itemType]);
    }

    public function getLikesCount(int $itemId, string $itemType): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM likes_generic WHERE item_id = :i AND item_type = :t');
        $stmt->execute(['i' => $itemId, 't' => $itemType]);
        return (int)$stmt->fetchColumn();
    }

    public function isLikedByUser(int $userId, int $itemId, string $itemType): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM likes_generic WHERE user_id = :u AND item_id = :i AND item_type = :t LIMIT 1');
        $stmt->execute(['u' => $userId, 'i' => $itemId, 't' => $itemType]);
        return (bool)$stmt->fetchColumn();
    }
}
