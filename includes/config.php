<?php
// ============================================================
//  includes/config.php  —  NexusForum
//  Student : NGWA PRINCE MARK DAVIS | IAI Cameroon BA2A G9
// ============================================================

// ── Database Credentials ─────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_USER',    'root');        // ← change to your MySQL user
define('DB_PASS',    '');            // ← change to your MySQL password
define('DB_NAME',    'nexusforum');

// ── App Constants ─────────────────────────────────────────────
define('SITE_NAME',  'NexusForum');
define('BASE_URL',   'http://localhost/forum');   // ← no trailing slash
define('UPLOAD_DIR', __DIR__ . '/../uploads/avatars/');
define('UPLOAD_URL', BASE_URL . '/uploads/avatars/');

// ── PDO Singleton ─────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('
<div style="font:14px monospace;padding:2rem;max-width:600px;margin:2rem auto;
            background:#FFEBE6;color:#BF2600;border-left:4px solid #FF5630;border-radius:4px;">
  <b>⚠ Database Error</b><br><br>'
  . htmlspecialchars($e->getMessage()) .
  '<br><br>Check your credentials in <code>includes/config.php</code>
</div>');
        }
    }
    return $pdo;
}

// ── Session Helpers ───────────────────────────────────────────
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
}
function auth(): ?array {
    startSession();
    return $_SESSION['user'] ?? null;
}
function requireLogin(): void {
    if (!auth()) { header('Location: ' . BASE_URL . '/login.php'); exit; }
}
function flashSet(string $type, string $msg): void {
    startSession();
    $_SESSION['flash'] = compact('type', 'msg');
}
function flashGet(): ?array {
    startSession();
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ── Utilities ─────────────────────────────────────────────────
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function timeAgo(string $dt): string {
    $d = time() - strtotime($dt);
    if ($d < 60)      return 'just now';
    if ($d < 3600)    return floor($d/60)   . 'm ago';
    if ($d < 86400)   return floor($d/3600) . 'h ago';
    if ($d < 604800)  return floor($d/86400). 'd ago';
    return date('M j, Y', strtotime($dt));
}
function avatarUrl(?string $av, string $username): string {
    if ($av && file_exists(UPLOAD_DIR . $av))
        return UPLOAD_URL . urlencode($av);
    $n = urlencode(mb_strtoupper(mb_substr($username, 0, 2)));
    return "https://ui-avatars.com/api/?name={$n}&background=0052CC&color=fff&bold=true&size=128";
}
function getVoteScore(string $type, int $id): int {
    $st = db()->prepare(
        "SELECT COALESCE(SUM(CASE WHEN vote_type='up' THEN 1 ELSE -1 END),0)
         FROM votes WHERE target_type=? AND target_id=?");
    $st->execute([$type, $id]);
    return (int)$st->fetchColumn();
}
function getUserVote(int $uid, string $type, int $id): ?string {
    $st = db()->prepare(
        "SELECT vote_type FROM votes WHERE user_id=? AND target_type=? AND target_id=?");
    $st->execute([$uid, $type, $id]);
    return $st->fetchColumn() ?: null;
}
function replyCount(int $tid): int {
    $st = db()->prepare("SELECT COUNT(*) FROM replies WHERE thread_id=?");
    $st->execute([$tid]);
    return (int)$st->fetchColumn();
}
function allCategories(): array {
    return db()->query(
        "SELECT c.*, COUNT(t.id) as thread_count
         FROM categories c LEFT JOIN threads t ON t.category_id=c.id
         GROUP BY c.id ORDER BY c.id"
    )->fetchAll();
}
