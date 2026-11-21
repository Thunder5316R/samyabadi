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

        return response()->json(['published' => $flow->publishDue()]);
    }
}
