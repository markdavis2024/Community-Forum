<?php
// delete-thread.php
require_once 'includes/config.php';
requireLogin();
$user = auth();
$tid  = (int)($_GET['id'] ?? 0);
$st   = db()->prepare("SELECT * FROM threads WHERE id=?"); $st->execute([$tid]);
$t    = $st->fetch();
if ($t && ($t['user_id']==$user['id']||in_array($user['role'],['admin','moderator']))) {
    db()->prepare("DELETE FROM threads WHERE id=?")->execute([$tid]);
    flashSet('success','Thread deleted.');
}
header('Location: '.BASE_URL.'/threads.php'); exit;
