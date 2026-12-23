<?php

namespace App\Jobs;

use App\Support\DevicePush;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeliverPush implements ShouldQueue
{
    use Queueable;

    public $tries = 3;

    public $backoff = [30, 150];

    public function __construct(public int $id, public ?int $deviceId = null) {}

    public function handle()
    {
        $a = DB::table('alerts')->find($this->id);
        if (! $a || $a->seen || ! DB::table('users')->where('id', $a->user_id)->where('state', '!=', 'suspended')->exists()) {
            return;
        }
        $devices = DB::table('subscriptions')->where('user_id', $a->user_id);
        if ($this->deviceId === null) {
            // Retry each device independently so one expired or offline device cannot block others.
            foreach ($devices->pluck('id') as $id) {
                self::dispatch($this->id, $id);
            }

            return;
        }
        $device = $devices->find($this->deviceId);
        if (! $device) {
            return;
        }
        $message = ['id' => $a->id];
        if ($a->announcement_id) {
            $message['title'] = $a->title;
            $message['body'] = Str::limit(Str::squish($a->body), 180);
        }
        app(DevicePush::class)->send($device, $message);
    }
}
