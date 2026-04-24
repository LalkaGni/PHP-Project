<?php
namespace App;

use PDO;

class Message
{
    private PDO $pdo;

    public function __construct(PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
    }

    public function create(int $senderId, int $receiverId, string $content): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO messages (sender_id, receiver_id, content) VALUES (:s, :r, :c)');
        $stmt->execute(['s' => $senderId, 'r' => $receiverId, 'c' => $content]);
        return (int)$this->pdo->lastInsertId();
    }

    public function getIncomingForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT m.*, u.username as sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.receiver_id = :user_id ORDER BY m.created_at DESC');
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
