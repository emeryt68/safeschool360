<?php

namespace App\Modules\Notifications;

use App\Models\PushSubscription;
use App\Models\User;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/** F-14: treść ogólna – bez danych osobowych, lokalizacji i kategorii. */
final class WebPushSender
{
    public function send(User $user): void
    {
        $vapid = config('safeschool.vapid');
        if (! $vapid['public_key'] || ! $vapid['private_key'] || ($user->notification_prefs['push'] ?? true) === false) {
            return;
        }
        $subs = $user->pushSubscriptions()->whereNull('revoked_at')->get();
        if ($subs->isEmpty()) {
            return;
        }
        $push = new WebPush(['VAPID' => ['subject' => $vapid['subject'], 'publicKey' => $vapid['public_key'], 'privateKey' => $vapid['private_key']]], ['TTL' => 3600]);
        $payload = json_encode(['title' => config('app.name'), 'body' => 'Masz nowe powiadomienie.', 'url' => '/notifications']);

        foreach ($subs as $s) {
            $push->queueNotification(Subscription::create(['endpoint' => $s->endpoint, 'publicKey' => $s->p256dh, 'authToken' => $s->auth]), $payload);
        }
        foreach ($push->flush() as $report) {
            $status = $report->getResponse()?->getStatusCode();
            if (in_array($status, [404, 410], true)) {
                PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
            }
        }
    }
}
