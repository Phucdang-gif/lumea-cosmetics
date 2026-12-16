<?php

declare(strict_types=1);

use App\Helpers\CsrfHelper;
use App\Services\AuthService;

require_once __DIR__ . '/../config/database.php';

$authService = new AuthService(get_pdo());

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && CsrfHelper::verifyRequest('admin_logout')) {
    $authService->logoutAdmin();
    header('Location: ' . app_url('admin/login.php?logged_out=1'));
    exit;
}

header('Location: ' . app_url('admin/index.php'));
exit;
