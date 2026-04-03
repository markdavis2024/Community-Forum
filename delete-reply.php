<?php
// delete-reply.php
require_once 'includes/config.php';
requireLogin();
$user = auth();
$rid  = (int)($_GET['id']     ?? 0);
$tid  = (int)($_GET['thread'] ?? 0);
$st   = db()->prepare("SELECT * FROM replies WHERE id=?"); $st->execute([$rid]);
$r    = $st->fetch();
if ($r && ($r['user_id']==$user['id']||in_array($user['role'],['admin','moderator']))) {
    db()->prepare("DELETE FROM replies WHERE id=?")->execute([$rid]);
    flashSet('success','Reply deleted.');
}
header("Location: ".BASE_URL."/thread.php?id=$tid"); exit;
