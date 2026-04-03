<?php
// logout.php
require_once 'includes/config.php';
startSession();
session_destroy();
header('Location: '.BASE_URL.'/login.php'); exit;
