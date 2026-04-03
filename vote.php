<?php
// vote.php
require_once 'includes/config.php';
requireLogin();
$user = auth();

$type     = $_POST['target_type'] ?? '';
$targetId = (int)($_POST['target_id'] ?? 0);
$vote     = $_POST['vote'] ?? '';
$redirect = $_POST['redirect'] ?? BASE_URL.'/index.php';

if (!in_array($type,['thread','reply'])||!$targetId||!in_array($vote,['up','down'])) {
    header("Location: $redirect"); exit;
}

$tbl = $type==='thread' ? 'threads' : 'replies';
$st = db()->prepare("SELECT user_id FROM $tbl WHERE id=?"); $st->execute([$targetId]);
$owner = $st->fetchColumn();

if ($owner == $user['id']) {
    flashSet('error',"You can't vote on your own content.");
    header("Location: $redirect"); exit;
}

$existing = getUserVote($user['id'],$type,$targetId);

if ($existing === $vote) {
    db()->prepare("DELETE FROM votes WHERE user_id=? AND target_type=? AND target_id=?")->execute([$user['id'],$type,$targetId]);
    $rep = ($vote==='up') ? -2 : 2;
} elseif ($existing) {
    db()->prepare("UPDATE votes SET vote_type=? WHERE user_id=? AND target_type=? AND target_id=?")->execute([$vote,$user['id'],$type,$targetId]);
    $rep = ($vote==='up') ? 4 : -4;
} else {
    db()->prepare("INSERT INTO votes (user_id,target_type,target_id,vote_type) VALUES(?,?,?,?)")->execute([$user['id'],$type,$targetId,$vote]);
    $rep = ($vote==='up') ? 2 : -2;
}

if ($owner) db()->prepare("UPDATE users SET reputation=reputation+? WHERE id=?")->execute([$rep,$owner]);

header("Location: $redirect"); exit;
