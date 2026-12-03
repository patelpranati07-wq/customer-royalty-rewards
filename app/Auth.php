<?php
declare(strict_types=1);
final class Auth {
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function login(PDO $db, string $email, string $password): bool {
        $s=$db->prepare('SELECT id,name,email,password_hash,role,points FROM users WHERE email=?');
        $s->execute([strtolower(trim($email))]); $u=$s->fetch();
        if (!$u || !password_verify($password,$u['password_hash'])) return false;
        session_regenerate_id(true);
        $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role'],'points'=>(int)$u['points']];
        return true;
    }
    public static function refresh(PDO $db): void {
        if (!isset($_SESSION['user']['id'])) return;
        $s=$db->prepare('SELECT id,name,email,role,points FROM users WHERE id=?'); $s->execute([$_SESSION['user']['id']]);
        $u=$s->fetch(); if ($u) $_SESSION['user']=$u; else unset($_SESSION['user']);
    }
    public static function requireLogin(): array {
        $u=self::user(); if (!$u) redirect('./?page=login'); return $u;
    }
    public static function requireAdmin(): array {
        $u=self::requireLogin(); if ($u['role']!=='admin') { http_response_code(403); exit('Access denied.'); } return $u;
    }
    public static function logout(): void { $_SESSION=[]; if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']); } session_destroy(); }
}
