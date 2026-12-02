<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_role(['admin']);

http_response_code(501);
exit('Laporan reservasi belum diimplementasikan.');