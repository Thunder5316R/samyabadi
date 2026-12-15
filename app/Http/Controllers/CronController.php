<?php

namespace App\Http\Controllers;

use App\Services\PostWorkflow;

/** Free Render sleeps, so an external cron service calls this every few minutes with a secret token. */
class CronController extends Controller
{
    public function __invoke(string $token, PostWorkflow $flow)
    {
        $secret = (string) config('samyabadi.cron_token');
        abort_unless(strlen($secret) >= 32 && hash_equals($secret, $token), 404);

        $published = $flow->publishDue();
        // AI News discovery: at most every 15 minutes, after the response is sent.
        $discover = \App\Models\Setting::get('ai_news_auto_discover') === '1' && \Illuminate\Support\Facades\Cache::add('ai-news:cron', 1, now()->addMinutes(15));
        if ($discover) {
            \Illuminate\Support\defer(fn () => \Illuminate\Support\Facades\Artisan::call('ai-news:discover'));
        }

        // AI News autopilot: at most every 30 minutes, also after the response.
        $pilot = \App\Services\AiNews\Autopilot::enabled() && \Illuminate\Support\Facades\Cache::add('ai-news:autopilot-cron', 1, now()->addMinutes(30));
        if ($pilot) {
            \Illuminate\Support\defer(fn () => \Illuminate\Support\Facades\Artisan::call('ai-news:autopilot'));
        }

        return response()->json(['published' => $published, 'ai_news_discovery' => $discover, 'ai_news_autopilot' => $pilot]);
    }
}
