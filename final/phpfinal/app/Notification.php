<?php

namespace App;

use PDO;

class Notification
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
            CREATE TABLE IF NOT EXISTS `notifications` (
                `id`           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
                `user_id`      INT UNSIGNED  NOT NULL,
                `from_user_id` INT UNSIGNED  NOT NULL,
                `type`         VARCHAR(30)   NOT NULL,
                `item_id`      INT UNSIGNED  NULL,
                `item_title`   VARCHAR(255)  NULL,
                `is_read`      TINYINT(1)    NOT NULL DEFAULT 0,
                `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_recipient` (`user_id`, `is_read`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    public function add(
        int    $recipientId,
        int    $fromUserId,
        string $type,
        int    $itemId,
        string $itemTitle = ''
    ): void {
        if ($recipientId === $fromUserId) {
            return;
        }

        $dup = $this->pdo->prepare("
            SELECT id FROM notifications
            WHERE user_id      = :uid
              AND from_user_id = :fid
              AND type         = :type
              AND item_id      = :iid
              AND created_at   > DATE_SUB(NOW(), INTERVAL 60 SECOND)
            LIMIT 1
        ");
        $dup->execute([
            'uid'  => $recipientId,
            'fid'  => $fromUserId,
            'type' => $type,
            'iid'  => $itemId,
        ]);
        if ($dup->fetch()) {
            return;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO notifications (user_id, from_user_id, type, item_id, item_title)
            VALUES (:uid, :fid, :type, :iid, :title)
        ");
        $stmt->execute([
            'uid'   => $recipientId,
            'fid'   => $fromUserId,
            'type'  => $type,
            'iid'   => $itemId,
            'title' => mb_substr($itemTitle, 0, 255),
        ]);
    }

    public function getForUser(int $userId, int $limit = 25): array
    {
        $stmt = $this->pdo->prepare("
            SELECT n.id, n.type, n.item_id, n.item_title, n.is_read, n.created_at,
                   u.username AS from_username
            FROM notifications n
            JOIN users u ON u.id = n.from_user_id
            WHERE n.user_id = :uid
            ORDER BY n.is_read ASC, n.created_at DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUnreadCount(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0"
        );
        $stmt->execute(['uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public function markAllRead(int $userId): void
    {
        $this->pdo->prepare(
            "UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0"
        )->execute(['uid' => $userId]);
    }
}
