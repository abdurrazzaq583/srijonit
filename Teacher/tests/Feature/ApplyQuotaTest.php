<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\TuitionJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplyQuotaTest extends TestCase
{
    use RefreshDatabase;

    private function makeJob(): TuitionJob
    {
        return TuitionJob::create([
            'title' => 'Quota Job',
            'parent_phone' => '01712345678',
            'is_active' => true,
        ]);
    }

    public function test_index_grants_50_free_applications_for_the_month(): void
    {
        $user = User::factory()->create(['free_applies_left' => 0, 'free_applies_month' => null]);

        $this->actingAs($user)->get('/')->assertOk();

        $user->refresh();
        $this->assertSame(50, $user->free_applies_left);
        $this->assertSame(now()->format('Y-m'), $user->free_applies_month);
    }

    public function test_monthly_grant_resets_when_month_changes(): void
    {
        $user = User::factory()->create([
            'free_applies_left' => 0,
            'free_applies_month' => '2020-01',
        ]);

        $this->actingAs($user)->get('/')->assertOk();

        $this->assertSame(50, $user->refresh()->free_applies_left);
    }

    public function test_applying_uses_a_free_application_without_charging_coins(): void
    {
        $user = User::factory()->create([
            'credits' => 100,
            'free_applies_left' => 50,
            'free_applies_month' => now()->format('Y-m'),
        ]);
        $job = $this->makeJob();

        $response = $this->actingAs($user)->postJson("/jobs/{$job->id}/apply");

        $response->assertOk()->assertJson(['ok' => true, 'freeApplies' => 49]);
        $user->refresh();
        $this->assertSame(49, $user->free_applies_left);
        $this->assertSame(100, $user->credits);
    }

    public function test_applying_uses_paid_credits_when_free_quota_exhausted(): void
    {
        $user = User::factory()->create([
            'free_applies_left' => 0,
            'free_applies_month' => now()->format('Y-m'),
            'apply_credits' => 5,
        ]);
        $job = $this->makeJob();

        $response = $this->actingAs($user)->postJson("/jobs/{$job->id}/apply");

        $response->assertOk()->assertJson(['ok' => true, 'applyCredits' => 4]);
        $this->assertSame(4, $user->refresh()->apply_credits);
    }

    public function test_applying_without_any_balance_fails(): void
    {
        $user = User::factory()->create([
            'free_applies_left' => 0,
            'free_applies_month' => now()->format('Y-m'),
            'apply_credits' => 0,
        ]);
        $job = $this->makeJob();

        $response = $this->actingAs($user)->postJson("/jobs/{$job->id}/apply");

        $response->assertStatus(422)->assertJson(['ok' => false]);
        $this->assertSame(0, Application::count());
    }

    public function test_purchasing_application_pack_adds_credits(): void
    {
        $user = User::factory()->create(['apply_credits' => 0]);

        $response = $this->actingAs($user)->postJson('/apply-credits', ['count' => 50, 'price' => '100']);

        $response->assertOk()->assertJson(['ok' => true, 'applyCredits' => 50]);
        $this->assertSame(50, $user->refresh()->apply_credits);
    }

    public function test_application_pack_requires_minimum_of_50(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/apply-credits', ['count' => 49])
            ->assertStatus(422);
    }

    public function test_guests_cannot_buy_application_packs(): void
    {
        $this->postJson('/apply-credits', ['count' => 50])->assertUnauthorized();
    }
}
