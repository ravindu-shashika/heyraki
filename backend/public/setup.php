<?php

/**
 * Browser setup for cPanel hosts without SSH/Terminal.
 * Open: https://heyraki.newgenideas.com/api/setup.php?key=YOUR_SETUP_KEY
 * Delete this file after a successful run.
 */

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

$key = (string) ($_GET['key'] ?? '');

require __DIR__.'/../vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$expected = (string) env('SETUP_KEY', '');
header('Content-Type: text/html; charset=utf-8');

if ($expected === '' || ! hash_equals($expected, $key)) {
    http_response_code(403);
    echo '<h1>Forbidden</h1><p>Set SETUP_KEY in api/.env and open setup.php?key=...</p>';
    exit;
}

$steps = [
    'config:clear' => [],
    'route:clear' => [],
    'view:clear' => [],
    'migrate' => ['--force' => true],
    'storage:link' => [],
    'config:cache' => [],
];

$lines = [];
$ok = true;

foreach ($steps as $command => $params) {
    try {
        $exit = Artisan::call($command, $params);
        $out = trim(Artisan::output());
        $lines[] = [
            'cmd' => $command,
            'exit' => $exit,
            'out' => $out !== '' ? $out : '(ok)',
        ];
        if ($exit !== 0) {
            $ok = false;
        }
    } catch (Throwable $e) {
        $ok = false;
        $lines[] = [
            'cmd' => $command,
            'exit' => 1,
            'out' => $e->getMessage(),
        ];
    }
}

http_response_code($ok ? 200 : 500);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Heyraki setup</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        pre { background: #111; color: #eee; padding: 1rem; overflow: auto; }
        .ok { color: #0a0; }
        .bad { color: #c00; }
    </style>
</head>
<body>
    <h1 class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'Setup finished' : 'Setup had errors' ?></h1>
    <pre><?php foreach ($lines as $line): ?>
$ php artisan <?= htmlspecialchars($line['cmd']) ?> (exit <?= (int) $line['exit'] ?>)
<?= htmlspecialchars($line['out']) ?>


<?php endforeach; ?></pre>
    <p><strong>Delete</strong> <code>public/setup.php</code> from the server now (File Manager).</p>
</body>
</html>
