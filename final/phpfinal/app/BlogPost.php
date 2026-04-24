<?php

namespace App;

use PDO;

class BlogPost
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
            CREATE TABLE IF NOT EXISTS `blog_posts` (
                `id`        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
                `user_id`   INT UNSIGNED  NOT NULL,
                `body`      TEXT          NOT NULL,
                `file_path` VARCHAR(500)  NULL,
                `file_name` VARCHAR(255)  NULL,
                `file_size` INT UNSIGNED  NULL,
                `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_user` (`user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    public function getByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM blog_posts WHERE user_id = :uid ORDER BY created_at DESC"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function add(
        int     $userId,
        string  $body,
        ?string $filePath = null,
        ?string $fileName = null,
        ?int    $fileSize = null
    ): int {
        $body = trim($body);
        if ($body === '' && $filePath === null) {
            return 0;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO blog_posts (user_id, body, file_path, file_name, file_size)
            VALUES (:uid, :body, :fp, :fn, :fs)
        ");
        $stmt->execute([
            'uid'  => $userId,
            'body' => $body,
            'fp'   => $filePath,
            'fn'   => $fileName,
            'fs'   => $fileSize,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function delete(int $postId, int $requestingUserId, bool $isAdmin): ?string
    {
        $stmt = $this->pdo->prepare("SELECT user_id, file_path FROM blog_posts WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $postId]);
        $post = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$post) {
            return null;
        }

        if (!$isAdmin && (int)$post['user_id'] !== $requestingUserId) {
            return null;
        }

        $this->pdo->prepare("DELETE FROM blog_posts WHERE id = :id")->execute(['id' => $postId]);
        return $post['file_path'];
    }
}
