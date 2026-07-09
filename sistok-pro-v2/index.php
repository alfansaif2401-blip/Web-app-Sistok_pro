<?php
require_once __DIR__.'/config.php';
header('Location: '.BASE_URL.(!empty($_SESSION['logged_in'])?'/dashboard.php':'/login.php'));
exit;
