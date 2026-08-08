<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Arr;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

$svc    = \Sendportal\Base\Models\EmailService::find(4);
$config = $svc->settings;

echo "host={$config['host']} port={$config['port']} encryption=" . ($config['encryption'] ?? 'null') . "\n";

$encryption = Arr::get($config, 'encryption');
$scheme = ! is_null($encryption) && $encryption === 'tls'
    ? ((Arr::get($config, 'port') == 465) ? 'smtps' : 'smtp')
    : '';
echo "computed scheme: '" . $scheme . "'\n";

$dsn = new Dsn($scheme, $config['host'], $config['username'], $config['password'], $config['port']);
$transport = (new EsmtpTransportFactory())->create($dsn);

$email = (new Email())
    ->from(new Address('contact@flowappz.com', 'FlowAppz'))
    ->to('emtiazzahid+unsubtest@gmail.com')
    ->subject('SMTP connectivity probe')
    ->html('<p>probe</p>');

try {
    $sent = (new Mailer($transport))->send($email);
    echo "SEND OK, message id: " . ($sent ? $sent->getMessageId() : 'null') . "\n";
} catch (\Throwable $e) {
    echo "FAILED: " . get_class($e) . "\n";
    echo "MESSAGE: " . $e->getMessage() . "\n";
}
