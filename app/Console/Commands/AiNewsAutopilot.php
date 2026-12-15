<?php

namespace App\Console\Commands;

use App\Services\AiNews\Autopilot;
use Illuminate\Console\Command;

class AiNewsAutopilot extends Command
{
    protected $signature = 'ai-news:autopilot {--max= : Reports to write in this run} {--dry-run : Only show which stories would be picked} {--force : Run even if the autopilot is switched off}';

    protected $description = 'Collect headlines, pick stories covered by several sources, write AI reports and file them as drafts';

    public function handle(Autopilot $pilot): int
    {
        if (! Autopilot::enabled() && ! $this->option('force') && ! $this->option('dry-run')) {
            $this->line('Autopilot is off.');

            return self::SUCCESS;
        }
        $r = $pilot->run($this->option('max') !== null ? (int) $this->option('max') : null, (bool) $this->option('dry-run'));
        foreach ($r['log'] as $line) {
            $this->line($line);
        }
        $this->info("New headlines {$r['discovered']} · eligible stories {$r['stories']} · drafts {$r['drafts']} · insufficient {$r['insufficient']} · failed {$r['failed']}".($r['note'] ? ' · '.$r['note'] : ''));

        return $r['failed'] ? self::FAILURE : self::SUCCESS;
    }
}
