<?php

namespace Tests\Feature;

use App\Models\AnalyticsEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsageDataRetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_usage_data_past_the_promised_period_is_deleted(): void
    {
        config(['naqsha.legal.usage_retention_months' => 12]);
        $this->eventAt('expired', now()->subMonths(12)->subDay());
        $this->eventAt('kept', now()->subMonths(12)->addDay());
        $this->eventAt('recent', now());

        $this->prune();

        $this->assertSame(['kept', 'recent'], AnalyticsEvent::orderBy('created_at')->pluck('name')->all());
    }

    public function test_nothing_is_deleted_without_a_configured_period(): void
    {
        config(['naqsha.legal.usage_retention_months' => null]);
        $this->eventAt('old', now()->subYears(5));

        $this->prune();

        $this->assertSame(1, AnalyticsEvent::count());
    }

    public function test_the_cleanup_is_scheduled_daily(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'model:prune'));

        $this->assertNotNull($event);
        $this->assertSame('0 0 * * *', $event->expression);
        $this->assertStringContainsString('AnalyticsEvent', $event->command);
    }

    private function prune(): void
    {
        $this->artisan('model:prune', ['--model' => [AnalyticsEvent::class]])->assertSuccessful();
    }

    private function eventAt(string $name, \DateTimeInterface $at): void
    {
        AnalyticsEvent::forceCreate(['name' => $name, 'created_at' => $at, 'updated_at' => $at]);
    }
}
