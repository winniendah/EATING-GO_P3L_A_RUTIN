<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Metode logout tidak valid.');
}

if (!verify_csrf_token(request_string($_POST, 'csrf_token'))) {
    http_response_code(403);
    exit('Token keamanan tidak valid.');
}

logout_user();

header('Location: ' . base_url('login.php'));
exit;