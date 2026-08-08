<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$svc = \Sendportal\Base\Models\EmailService::find(4);
$s = $svc->settings;
echo "name      : {$svc->name}\n";
echo "type_id   : {$svc->type_id}\n";
echo "type      : " . optional($svc->type)->name . "\n";
foreach ((array)$s as $k => $v) {
    $safe = in_array(strtolower($k), ['host','port','encryption','domain','region','scheme'], true);
    echo str_pad($k, 10) . ": " . ($safe ? $v : '<' . (strlen((string)$v)) . ' chars, hidden>') . "\n";
}
