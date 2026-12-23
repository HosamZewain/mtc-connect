<?php

namespace App\Support;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;

class DevicePush
{
    public function __construct(private ?ClientInterface $client = null) {}

    public function send(object $device, array $message): bool
    {
        $push = new WebPush(['VAPID' => config('mtc.vapid')], [], $this->client ?? new Client(['allow_redirects' => false, 'timeout' => 10]));
        $data = json_decode(decrypt($device->payload), true, flags: JSON_THROW_ON_ERROR);
        $subscription = Subscription::create($data + ['contentEncoding' => 'aes128gcm']);
        $report = $push->sendOneNotification($subscription, json_encode($message, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), ['TTL' => isset($message['test']) ? 120 : 86400, 'urgency' => 'high']);
        if ($report->isSubscriptionExpired()) {
            DB::table('subscriptions')->where(['id' => $device->id, 'payload' => $device->payload])->delete();

            return false;
        }
        if (! $report->isSuccess()) {
            throw new \RuntimeException('Push provider unavailable');
        }

        return true;
    }
}
