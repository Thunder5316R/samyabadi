<?php

namespace App\Console\Commands;

use App\Models\AiNews\Source;
use App\Models\Setting;
use App\Services\AiNews\Discovery;
use Illuminate\Console\Command;

class AiNewsDiscover extends Command
{
    protected $signature = 'ai-news:discover {--source= : Only this source id} {--extract=5 : Articles to read per source} {--force : Run even if automatic discovery is off}';

    protected $description = 'Collect new headlines from approved AI News sources and purge old research text';

    public function handle(Discovery $discovery): int
    {
        if (! $this->option('force') && ! $this->option('source') && Setting::get('ai_news_auto_discover') !== '1') {
            $this->line('Automatic discovery is off.');

            return self::SUCCESS;
        }
        $q = Source::where('is_active', true)->whereNotNull('terms_confirmed_at')->whereNotNull('feed_url');
        if ($id = $this->option('source')) {
            $q->whereKey($id);
        }
        foreach ($q->get() as $s) {
            $r = $discovery->discover($s, (int) $this->option('extract'));
            $this->line($s->name.': '.($r['error'] ?? "found {$r['found']}, new {$r['new']}, text {$r['extracted']}"));
        }
        $this->line('Purged research text: '.Discovery::purge());

        return self::SUCCESS;
    }
}
