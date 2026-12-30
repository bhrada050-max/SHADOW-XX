<?php
require_once __DIR__ . '/../app/includes/functions.php';

unset($_SESSION['volunteer_id'], $_SESSION['volunteer_username']);
session_regenerate_id(true);

header('Location: volunteer_login.php');
exit;
