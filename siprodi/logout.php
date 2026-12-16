<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
logoutUser();
setFlash('info', 'Anda telah keluar dari sistem.');
redirect('login.php');
