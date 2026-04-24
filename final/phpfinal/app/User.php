<?php

namespace App;

use PDO;

class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
    }

    private function ensureUserColumns(): void
    {
        $hasBio = $this->pdo->query("SHOW COLUMNS FROM `users` LIKE 'bio'")->fetch();
        if (!$hasBio) {
            $this->pdo->exec("ALTER TABLE `users` ADD COLUMN `bio` TEXT NULL DEFAULT NULL");
        }

        $hasAvatar = $this->pdo->query("SHOW COLUMNS FROM `users` LIKE 'avatar'")->fetch();
        if (!$hasAvatar) {
            $this->pdo->exec("ALTER TABLE `users` ADD COLUMN `avatar` VARCHAR(255) NOT NULL DEFAULT ''");
        }

        $hasPro = $this->pdo->query("SHOW COLUMNS FROM `users` LIKE 'is_pro'")->fetch();
        if (!$hasPro) {
            $this->pdo->exec("ALTER TABLE `users` ADD COLUMN `is_pro` TINYINT(1) NOT NULL DEFAULT 0");
        }
    }

    public function setProStatus(int $userId, bool $isPro): bool
    {
        $this->ensureUserColumns();
        $stmt = $this->pdo->prepare("UPDATE users SET is_pro = :v WHERE id = :id");
        return $stmt->execute(['v' => $isPro ? 1 : 0, 'id' => $userId]);
    }

    public function register(string $username, string $email, string $password): array
    {
        $errors   = [];
        $username = trim($username);
        $email    = trim($email);

        if ($username === '') {
            $errors[] = 'Username is required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format.';
        }
        if (strlen($password) <= 2) {
            $errors[] = 'Password must be longer than 2 characters.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->pdo->prepare(
            'SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1'
        );
        $stmt->execute(['email' => $email, 'username' => $username]);
        if ($stmt->fetch()) {
            return ['success' => false, 'errors' => ['User with this email or username already exists.']];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->ensureUserColumns();

        $ins = $this->pdo->prepare(
            'INSERT INTO users (username, email, password_hash, role, bio, avatar)
             VALUES (:username, :email, :password_hash, :role, :bio, :avatar)'
        );
        $ins->execute([
            'username'      => $username,
            'email'         => $email,
            'password_hash' => $hash,
            'role'          => 'user',
            'bio'           => '',
            'avatar'        => '',
        ]);

        return ['success' => true, 'user_id' => (int)$this->pdo->lastInsertId()];
    }

    public function login(string $email, string $password): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, username, password_hash, role FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'errors' => ['Invalid credentials.']];
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION['user'] = [
            'id'       => (int)$user['id'],
            'username' => $user['username'],
            'role'     => $user['role'],
        ];

        return ['success' => true];
    }

    public function getById(int $id): ?array
    {
        $this->ensureUserColumns();

        $stmt = $this->pdo->prepare(
            'SELECT id, username, email, bio, avatar, role, is_pro FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $row['bio']    = $row['bio']    ?? '';
        $row['avatar'] = $row['avatar'] ?? '';
        $row['is_pro'] = (int)($row['is_pro'] ?? 0);

        return $row;
    }

    public function updateProfile(int $userId, string $bio, ?string $avatarPath = null): bool
    {
        $this->ensureUserColumns();

        $sql    = 'UPDATE users SET bio = :bio';
        $params = ['bio' => trim($bio), 'id' => $userId];

        if ($avatarPath !== null) {
            $sql .= ', avatar = :avatar';
            $params['avatar'] = $avatarPath;
        }

        $sql .= ' WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
}
