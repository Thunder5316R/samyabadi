<?php

namespace App\Services;

use App\Models\SecurityLog;
use App\Models\Webhook;
use App\Support\SafeUrl;
use Illuminate\Support\Facades\Http;
use Throwable;

class Webhooks
{
    public static function sign(string $secret, string $timestamp, string $body): string
    {
        return 'sha256='.hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    public function dispatch(string $event, array $data): void
    {
        foreach (Webhook::where('is_active', true)->get() as $hook) {
            if (in_array($event, $hook->events ?? [], true)) {
                $this->deliver($hook, $event, $data);
            }
        }
    }

    public function deliver(Webhook $hook, string $event, array $data): int
    {
        if (! SafeUrl::check($hook->url)) {
            SecurityLog::record('webhook.blocked_url', null, ['webhook_id' => $hook->id], 'warn');
            $hook->forceFill(['last_status' => 0, 'last_delivery_at' => now()])->save();

            return 0;
        }
        $body = json_encode(['event' => $event, 'sent_at' => now()->toIso8601String(), 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ts = (string) time();
        try {
            $res = Http::timeout(5)->withoutRedirecting()->withHeaders([
                'Content-Type' => 'application/json',
                'User-Agent' => 'Samyabadi-Webhooks/1.0',
                'X-Samyabadi-Event' => $event,
                'X-Samyabadi-Timestamp' => $ts,
                'X-Samyabadi-Signature' => self::sign($hook->secret, $ts, $body),
            ])->withBody($body, 'application/json')->post($hook->url);
            $status = $res->status();
        } catch (Throwable) {
            $status = 0;
        }
        $hook->forceFill(['last_status' => $status, 'last_delivery_at' => now()])->save();

        return $status;
    }
}
