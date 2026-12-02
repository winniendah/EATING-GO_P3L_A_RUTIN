<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';

require_role(['pelanggan']);

header('Location: ' . base_url('pelanggan/booking-history.php'));
exit;
