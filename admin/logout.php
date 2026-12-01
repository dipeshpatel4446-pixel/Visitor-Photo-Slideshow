<?php
require_once __DIR__ . '/../includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) admin_logout();
redirect('admin/login.php');
