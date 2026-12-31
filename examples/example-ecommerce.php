<?php

use App\Sepidar\SepidarECommerceClient;

require_once __DIR__ . '/../SepidarECommerceClient.php';

if (PHP_SAPI !== 'cli') {
    exit;
}

$url = getenv('SEPIDAR_API_URL');
$code = getenv('SEPIDAR_CONNECTION_CODE');
if (!$url || !$code) {
    fwrite(STDERR, "Set SEPIDAR_API_URL and SEPIDAR_CONNECTION_CODE first.\n");
    exit(1);
}

$client = new SepidarECommerceClient($url);
$login = $client->login($code);
if (!$login['success']) {
    fwrite(STDERR, "Login failed (HTTP {$login['status']}).\n");
    exit(1);
}

echo "Login succeeded.\n";
try {
    $refresh = $client->refresh();
    echo "Refresh HTTP {$refresh['status']}\n";
} finally {
    $revoke = $client->revoke();
    echo "Revoke HTTP {$revoke['status']}\n";
}
exit($refresh['success'] && $revoke['success'] ? 0 : 1);
