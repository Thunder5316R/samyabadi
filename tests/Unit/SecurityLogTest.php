<?php

namespace Tests\Unit;

use App\Models\SecurityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class SecurityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_entries_cannot_be_changed_or_deleted(): void
    {
        $log = SecurityLog::record('auth.login');
        $this->expectException(LogicException::class);
        $log->update(['event' => 'tampered']);
    }

    public function test_log_entries_cannot_be_deleted(): void
    {
        $log = SecurityLog::record('auth.login');
        $this->expectException(LogicException::class);
        $log->delete();
    }
}
