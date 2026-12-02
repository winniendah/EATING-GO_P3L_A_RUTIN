<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['admin']);

require dirname(__DIR__, 2) . '/pelanggan/cafes.php';