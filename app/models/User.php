<?php
class User {
    public static function findByEmail(string $email): ?array {
        $s=db()->prepare('SELECT * FROM users WHERE email = ?'); $s->execute([$email]); return $s->fetch() ?: null;
    }
    public static function create(string $name,string $email,string $password): void {
        $s=db()->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)');
        $s->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),'customer']);
    }
}
