<?php
// One-off: send a real, fully clickable test of campaign 6 to a dedicated address.
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Str;
use Sendportal\Base\Models\Campaign;
use Sendportal\Base\Models\Message;
use Sendportal\Base\Models\Subscriber;
use Sendportal\Base\Services\Content\MergeContentService;
use Sendportal\Base\Services\Messages\MessageOptions;
use Sendportal\Base\Services\Messages\MessageTrackingOptions;
use Sendportal\Base\Services\Messages\RelayMessage;
use Sendportal\Base\Services\Messages\ResolveEmailService;

$workspaceId = 6;
$campaignId  = 6;
$recipient   = 'emtiazzahid+unsubtest@gmail.com';

$campaign = Campaign::where('workspace_id', $workspaceId)->findOrFail($campaignId);

// Dedicated subscriber so the real emtiazzahid@gmail.com row is never touched.
$subscriber = Subscriber::where('workspace_id', $workspaceId)->where('email', $recipient)->first();

if (! $subscriber) {
    $subscriber = new Subscriber();
    $subscriber->workspace_id = $workspaceId;
    $subscriber->email        = $recipient;
    $subscriber->first_name   = 'Unsub';
    $subscriber->last_name    = 'Test';
    $subscriber->hash         = (string)Str::uuid();
}
$subscriber->unsubscribed_at = null;
$subscriber->unsubscribe_event_id = null;
$subscriber->save();

// A persisted message with a real hash, so the unsubscribe link actually resolves.
$message = new Message();
$message->hash            = 'unsubtest-' . Str::lower(Str::random(12));
$message->workspace_id    = $workspaceId;
$message->subscriber_id   = $subscriber->id;
$message->source_type     = Campaign::class;
$message->source_id       = $campaign->id;
$message->recipient_email = $recipient;
$message->subject         = '[Unsubscribe test] ' . $campaign->subject;
$message->from_name       = $campaign->from_name;
$message->from_email      = $campaign->from_email;
$message->queued_at       = now();
$message->sent_at         = now();
$message->save();

$mergedContent = app(MergeContentService::class)->handle($message);
$unsubUrl      = route('sendportal.subscriptions.unsubscribe', $message->hash);

echo "unsubscribe url in body : {$unsubUrl}\n";
echo "occurrences in body     : " . substr_count($mergedContent, $unsubUrl) . "\n";
echo 'dead href="#" in body   : ' . (strpos($mergedContent, 'href="#"') !== false ? 'YES' : 'no') . "\n";

$emailService = app(ResolveEmailService::class)->handle($message);
$options = (new MessageOptions())
    ->setTo($message->recipient_email)
    ->setFromEmail($message->from_email)
    ->setFromName($message->from_name)
    ->setSubject($message->subject)
    ->setTrackingOptions(MessageTrackingOptions::fromCampaign($campaign));

$messageId = app(RelayMessage::class)->handle($mergedContent, $options, $emailService);

$message->message_id = $messageId;
$message->save();

echo "relayed via             : {$emailService->name}\n";
echo "provider message id     : {$messageId}\n";
echo "recipient               : {$recipient}\n";
echo "message row id          : {$message->id}\n";
echo "subscriber row id       : {$subscriber->id}\n";
