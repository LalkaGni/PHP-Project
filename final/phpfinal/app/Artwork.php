<?php

namespace App;

use PDO;

require_once __DIR__ . '/Like.php';

class Artwork
{
    private PDO $pdo;

    public function __construct(PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
    }

    private function ensureArtworkColumns(): void
    {
        $cols = [
            'software'    => "ALTER TABLE `artworks` ADD COLUMN `software`    TEXT          NOT NULL DEFAULT '[]'",
            'category'    => "ALTER TABLE `artworks` ADD COLUMN `category`    VARCHAR(64)   NOT NULL DEFAULT ''",
            'is_for_sale' => "ALTER TABLE `artworks` ADD COLUMN `is_for_sale` TINYINT(1)    NOT NULL DEFAULT 0",
            'price'       => "ALTER TABLE `artworks` ADD COLUMN `price`       DECIMAL(10,2) NULL     DEFAULT NULL",
            'currency'    => "ALTER TABLE `artworks` ADD COLUMN `currency`    VARCHAR(3)    NOT NULL DEFAULT 'USD'",
        ];

        foreach ($cols as $col => $sql) {
            $has = $this->pdo->query("SHOW COLUMNS FROM `artworks` LIKE '{$col}'")->fetch();
            if (!$has) {
                $this->pdo->exec($sql);
            }
        }
    }

    public function getForSale(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT a.*, u.username,
                       COUNT(l.id) AS likes_count
                FROM artworks a
                JOIN users u ON a.user_id = u.id
                LEFT JOIN likes_generic l ON l.item_id = a.id AND l.item_type = 'artworks'
                WHERE a.is_for_sale = 1
                GROUP BY a.id
                ORDER BY a.created_at DESC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            return [];
        }
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, u.username
             FROM artworks a
             JOIN users u ON a.user_id = u.id
             WHERE a.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $row['additional_images'] = json_decode($row['additional_images'] ?? '[]', true) ?: [];
        $row['software']          = json_decode($row['software']          ?? '[]', true) ?: [];
        $row['category']          = $row['category']    ?? '';
        $row['is_for_sale']       = (int)($row['is_for_sale'] ?? 0);
        $row['price']             = $row['price'] !== null ? (float)$row['price'] : null;
        $row['currency']          = $row['currency'] ?? 'USD';

        return $row;
    }

    public function create(
        int     $userId,
        string  $title,
        string  $description,
        ?string $mainImage,
        array   $additional = [],
        array   $software   = [],
        string  $category   = '',
        bool    $isForSale  = false,
        ?float  $price      = null,
        string  $currency   = 'USD'
    ): int {
        $this->ensureArtworkColumns();

        $stmt = $this->pdo->prepare("
            INSERT INTO artworks
                (user_id, title, description, main_image, additional_images,
                 software, category, is_for_sale, price, currency)
            VALUES
                (:user_id, :title, :description, :main_image, :additional_images,
                 :software, :category, :is_for_sale, :price, :currency)
        ");
        $stmt->execute([
            'user_id'           => $userId,
            'title'             => $title,
            'description'       => $description,
            'main_image'        => $mainImage,
            'additional_images' => json_encode(array_values($additional)),
            'software'          => json_encode(array_values($software)),
            'category'          => $category,
            'is_for_sale'       => $isForSale ? 1 : 0,
            'price'             => $isForSale ? $price : null,
            'currency'          => $currency,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(
        int     $id,
        string  $title,
        string  $description,
        ?string $mainImage  = null,
        ?array  $additional = null,
        ?array  $software   = null,
        ?string $category   = null,
        ?bool   $isForSale  = null,
        ?float  $price      = null,
        ?string $currency   = null
    ): bool {
        $this->ensureArtworkColumns();

        $sql    = 'UPDATE artworks SET title = :title, description = :description';
        $fields = ['title' => $title, 'description' => $description, 'id' => $id];

        if ($mainImage !== null) {
            $sql .= ', main_image = :main_image';
            $fields['main_image'] = $mainImage;
        }
        if ($additional !== null) {
            $sql .= ', additional_images = :additional_images';
            $fields['additional_images'] = json_encode(array_values($additional));
        }
        if ($software !== null) {
            $sql .= ', software = :software';
            $fields['software'] = json_encode(array_values($software));
        }
        if ($category !== null) {
            $sql .= ', category = :category';
            $fields['category'] = $category;
        }
        if ($isForSale !== null) {
            $sql .= ', is_for_sale = :is_for_sale, price = :price, currency = :currency';
            $fields['is_for_sale'] = $isForSale ? 1 : 0;
            $fields['price']       = $isForSale ? $price : null;
            $fields['currency']    = $currency ?? 'USD';
        }

        $sql .= ' WHERE id = :id';

        return $this->pdo->prepare($sql)->execute($fields);
    }

    public function delete(int $id): bool
    {
        return $this->pdo->prepare('DELETE FROM artworks WHERE id = :id')->execute(['id' => $id]);
    }

    public function getByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM artworks WHERE user_id = :user_id ORDER BY created_at DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLikedByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT a.*, u.username
            FROM artworks a
            JOIN likes_generic l ON l.item_id = a.id AND l.item_type = 'artworks'
            JOIN users u ON a.user_id = u.id
            WHERE l.user_id = :user_id
            ORDER BY a.created_at DESC
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
