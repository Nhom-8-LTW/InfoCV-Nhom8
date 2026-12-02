<?php
require 'includes/core.php';
check_csrf();
$_SESSION = [];
session_regenerate_id(true);
flash('info', 'Bạn đã đăng xuất.');
redirect('index.php');
