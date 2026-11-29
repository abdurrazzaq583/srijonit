<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\PppoeSetting;
use App\Models\PppoeUser;
use App\Models\Router;
use App\Services\PppoeBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Covers the PPPoE-only client CRUD, the four-section add/edit form, the
 * billing ledger and the global PPPoE settings screens that were ported from
 * the reference SPA.
 */
class PppoeClientBillingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create([
            'username' => 'pppoeadmin',
            'email' => 'pppoeadmin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'PPPoE Admin',
            'role' => 'admin',
        ]);
    }

    private function routerFor(Admin $admin): Router
    {
        return Router::create([
            'admin_id' => $admin->id,
            'name' => 'Unreachable Router',
            'ip_address' => '127.0.0.1',
            'api_port' => 1,
            'username' => 'api',
            'password' => 'secret',
            'status' => 'offline',
        ]);
    }

    private function client(Admin $admin, Router $router, array $overrides = []): PppoeUser
    {
        return PppoeUser::create(array_merge([
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'username' => 'testuser',
            'password' => 'secret',
            'profile' => 'default',
            'client_name' => 'Test Client',
            'phone_number' => '01700000000',
            'father_name' => 'Father',
            'mother_name' => 'Mother',
            'dob' => '1995-01-01',
            'id_type' => 'NID',
            'nid_number' => '1234567890',
            'btrc_category' => 'Broadband_Wired',
            'software_client_id' => 'CL-1001',
            'activation_date' => '2026-10-07',
            'billing_type' => 'prorata',
            'monthly_bill' => 500,
            'user_type' => 'Home User',
        ], $overrides));
    }

    public function test_the_pppoe_side_nav_offers_the_new_client_and_setting_entries(): void
    {
        $admin = $this->admin();
        $this->routerFor($admin);

        $this->actingAs($admin, 'admin')
            ->withSession(['app_side' => 'pppoe'])
            ->get(route('admin.pppoe.clients.index'))
            ->assertOk()
            ->assertSee('PPPoE Clients')
            ->assertSee('Add PPPoE Client')
            ->assertSee('PPPoE Setting');
    }

    public function test_the_client_list_renders(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $this->client($admin, $router);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.clients.index'))
            ->assertOk()
            ->assertSee('PPPoE Client List')
            ->assertSee('testuser');
    }

    public function test_the_client_list_filters_by_search_and_status(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $this->client($admin, $router, ['username' => 'alpha']);
        $this->client($admin, $router, ['username' => 'bravo', 'is_disabled' => true]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.clients.index', ['q' => 'alpha']))
            ->assertOk()
            ->assertSee('alpha')
            ->assertDontSee('bravo');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.clients.index', ['status' => 'disabled']))
            ->assertOk()
            ->assertSee('bravo');
    }

    public function test_the_add_client_form_shows_all_four_sections(): void
    {
        $admin = $this->admin();
        $this->routerFor($admin);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.clients.create'))
            ->assertOk()
            ->assertSee('1. PPPoE Client (Server &amp; Network Info)', false)
            ->assertSee('2. Client Personal &amp; Address Info', false)
            ->assertSee('3. KYC &amp; Legal Information (BTRC Compliance)', false)
            ->assertSee('4. PPPoE Client Billing Info &amp; Invoicing Rules', false);
    }

    public function test_the_add_client_form_rejects_a_client_without_the_required_kyc_fields(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);

        $response = $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.clients.create'))
            ->post(route('admin.pppoe.clients.store'), [
                'router_id' => $router->id,
                'profile' => 'default',
                'username' => 'newuser',
                'password' => 'secret',
            ]);

        $response->assertSessionHasErrors([
            'client_name', 'phone_number', 'father_name', 'mother_name',
            'dob', 'id_type', 'nid_number', 'btrc_category',
            'software_client_id', 'activation_date', 'billing_type',
            'monthly_bill', 'user_type',
        ]);

        $this->assertDatabaseCount('pppoe_users', 0);
    }

    public function test_the_edit_form_prefills_the_stored_client(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.clients.edit', $user))
            ->assertOk()
            ->assertSee('value="testuser"', false)
            ->assertSee('value="Test Client"', false);
    }

    public function test_another_admin_cannot_reach_a_client_they_do_not_own(): void
    {
        $owner = $this->admin();
        $router = $this->routerFor($owner);
        $user = $this->client($owner, $router);

        $intruder = Admin::create([
            'username' => 'intruder',
            'email' => 'intruder@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Other Admin',
            'role' => 'admin',
        ]);

        $this->actingAs($intruder, 'admin')
            ->get(route('admin.pppoe.clients.edit', $user))
            ->assertStatus(404);

        $this->actingAs($intruder, 'admin')
            ->get(route('admin.pppoe.billing.ledger', $user))
            ->assertStatus(404);
    }

    public function test_a_prorata_client_gets_a_part_month_then_full_months(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        $service = app(PppoeBillingService::class);
        $this->assertSame(1, $service->generateFor($user));

        $invoice = $user->invoices()->first();
        $this->assertNotNull($invoice);
        $this->assertSame(10, $invoice->month);

        // 7 October - 31 October is 25 days of a 31 day month.
        $this->assertEqualsWithDelta(403.23, (float) $invoice->amount, 0.01);
        $this->assertSame('2026-10-31', $invoice->expire_date->toDateString());
        $this->assertStringContainsString('Pro-rata', $invoice->cycle_tag);

        // Regenerating must not create a second invoice for the same month.
        $this->assertSame(0, $service->generateFor($user));
        $this->assertDatabaseCount('pppoe_invoices', 1);
    }

    public function test_an_anniversary_client_is_charged_the_full_month(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router, ['billing_type' => 'fulled']);

        app(PppoeBillingService::class)->generateFor($user);

        $invoice = $user->invoices()->first();
        $this->assertEqualsWithDelta(500.0, (float) $invoice->amount, 0.01);
        $this->assertSame('Anniversary Cycle', $invoice->cycle_tag);
        $this->assertSame('2026-11-07', $invoice->expire_date->toDateString());
    }

    public function test_a_client_without_a_bill_generates_nothing(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router, [
            'activation_date' => null,
            'monthly_bill' => 0,
        ]);

        $this->assertSame(0, app(PppoeBillingService::class)->generateFor($user));
        $this->assertDatabaseCount('pppoe_invoices', 0);
    }

    public function test_the_ledger_renders_the_month_grid_and_invoice_table(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);
        app(PppoeBillingService::class)->generateFor($user);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.billing.ledger', $user))
            ->assertOk()
            ->assertSee('Client Monthly Invoices Ledger')
            ->assertSee('Monthly Recharge')
            ->assertSee('INV-');
    }

    public function test_a_full_payment_marks_the_invoice_paid_and_a_reversal_rolls_it_back(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);
        app(PppoeBillingService::class)->generateFor($user);

        $invoice = $user->invoices()->first();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.billing.ledger', $user))
            ->post(route('admin.pppoe.billing.pay', [$user, $invoice]), [
                'amount' => 1,
                'full' => 1,
                'method' => 'bkash',
            ])
            ->assertRedirect(route('admin.pppoe.billing.ledger', $user));

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertDatabaseCount('pppoe_invoice_payments', 1);

        $payment = $invoice->payments()->first();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.billing.history', $user))
            ->delete(route('admin.pppoe.billing.void', [$user, $payment]))
            ->assertRedirect(route('admin.pppoe.billing.history', $user));

        $invoice->refresh();
        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame(0.0, (float) $invoice->paid_amount);
        $this->assertDatabaseCount('pppoe_invoice_payments', 0);
    }

    public function test_a_partial_payment_reports_partial_and_an_overpayment_is_rejected(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);
        app(PppoeBillingService::class)->generateFor($user);

        $invoice = $user->invoices()->first();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.pppoe.billing.pay', [$user, $invoice]), [
                'amount' => 100,
            ])
            ->assertSessionHasNoErrors();

        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.pppoe.billing.pay', [$user, $invoice]), [
                'amount' => 999999,
            ]);

        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertEqualsWithDelta(100.0, (float) $invoice->paid_amount, 0.01);
    }

    public function test_the_payment_history_page_renders(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);
        app(PppoeBillingService::class)->generateFor($user);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.billing.history', $user))
            ->assertOk()
            ->assertSee('Invoice &amp; Payment History', false)
            ->assertSee('No payments recorded yet.');
    }

    public function test_the_ledger_rejects_a_payment_for_another_clients_invoice(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $owner = $this->client($admin, $router, ['username' => 'owner']);
        $other = $this->client($admin, $router, ['username' => 'other']);

        app(PppoeBillingService::class)->generateFor($other);
        $foreignInvoice = $other->invoices()->first();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.pppoe.billing.pay', [$owner, $foreignInvoice]), [
                'amount' => 10,
            ])
            ->assertStatus(404);
    }

    public function test_generate_all_creates_invoices_for_every_eligible_client(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $this->client($admin, $router, ['username' => 'one']);
        $this->client($admin, $router, ['username' => 'two']);
        $this->client($admin, $router, ['username' => 'three', 'activation_date' => null]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.clients.index'))
            ->post(route('admin.pppoe.billing.generate-all'))
            ->assertRedirect(route('admin.pppoe.clients.index'));

        $this->assertDatabaseCount('pppoe_invoices', 2);
    }

    public function test_the_global_pppoe_settings_page_renders_and_saves(): void
    {
        $admin = $this->admin();
        $this->routerFor($admin);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.settings.index'))
            ->assertOk()
            ->assertSee('Invoicing Method &amp; Cycle Engine Rules', false)
            ->assertSee('PPPoE &amp; Client ID Generator Rules', false);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.settings.index'))
            ->post(route('admin.pppoe.settings.update'), [
                'activation_date' => '2026-01-15',
                'invoicing_method' => 'fulled',
                'cycle_day' => 5,
                'pppoe_prefix' => 'net_',
                'pppoe_suffix' => '@isp',
                'default_password' => 'letmein',
                'client_id_mode' => 'auto_locked',
                'id_prefix' => 'CL-',
                'id_suffix' => '-BD',
            ])
            ->assertRedirect(route('admin.pppoe.settings.index'));

        $settings = PppoeSetting::forAdmin($admin->id);
        $this->assertSame('fulled', $settings->invoicing_method);
        $this->assertSame(5, $settings->cycle_day);
        $this->assertSame('net_abc@isp', $settings->suggestedUsername('abc'));
        $this->assertSame('CL-1001-BD', $settings->nextClientId(1001));
        $this->assertSame('2026-01-15', $settings->activation_date->toDateString());
    }

    public function test_the_settings_page_rejects_an_unknown_invoicing_method(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.settings.index'))
            ->post(route('admin.pppoe.settings.update'), [
                'invoicing_method' => 'weekly',
                'cycle_day' => 5,
                'default_password' => 'x',
                'client_id_mode' => 'manual',
            ])
            ->assertSessionHasErrors('invoicing_method');
    }

    public function test_creating_a_client_keeps_the_data_out_of_the_database_when_mikrotik_is_unreachable(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);

        $response = $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.clients.create'))
            ->post(route('admin.pppoe.clients.store'), $this->validClientPayload($router->id));

        $response->assertSessionHas('error', 'MikroTik connection failed. The client was not saved.');
        $response->assertSessionHasInput('username');
        $this->assertDatabaseCount('pppoe_users', 0);
    }

    public function test_deleting_a_client_removes_it_even_when_mikrotik_is_unreachable(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);
        app(PppoeBillingService::class)->generateFor($user);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.pppoe.clients.index'))
            ->delete(route('admin.pppoe.clients.destroy', $user))
            ->assertRedirect(route('admin.pppoe.clients.index'));

        $this->assertDatabaseCount('pppoe_users', 0);
        $this->assertDatabaseCount('pppoe_invoices', 0);
        $this->assertDatabaseCount('billing_accounts', 0);
    }

    public function test_generating_invoices_mirrors_the_client_into_the_legacy_billing_account(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);

        app(PppoeBillingService::class)->generateFor($user);

        $account = DB::table('billing_accounts')
            ->where('admin_id', $admin->id)
            ->where('pppoe_user_id', $user->id)
            ->first();

        $this->assertNotNull($account);
        $this->assertSame('pppoe', $account->customer_type);
        $this->assertSame('Test Client', $account->customer_name);
        $this->assertSame('testuser', $account->username);
        $this->assertSame('active', $account->status);
        $this->assertSame(0, (int) $account->is_free);
        $this->assertEqualsWithDelta(500.0, (float) $account->monthly_fee, 0.01);
        $this->assertSame('2026-10-07', $account->billing_started_at);
    }

    public function test_a_client_with_no_monthly_bill_is_mirrored_as_free(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router, ['monthly_bill' => 0]);

        app(PppoeBillingService::class)->generateFor($user);

        $this->assertDatabaseHas('billing_accounts', [
            'pppoe_user_id' => $user->id,
            'is_free' => true,
        ]);
    }

    public function test_a_client_without_an_activation_date_is_not_enrolled_in_billing(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router, ['activation_date' => null]);

        app(PppoeBillingService::class)->generateFor($user);

        $this->assertDatabaseCount('billing_accounts', 0);
    }

    public function test_a_payment_is_mirrored_into_the_legacy_table_and_undone_on_reversal(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);
        app(PppoeBillingService::class)->generateFor($user);

        $invoice = $user->invoices()->first();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.pppoe.billing.pay', [$user, $invoice]), [
                'amount' => 100,
                'method' => 'bkash',
                'note' => 'first instalment',
            ]);

        $this->assertDatabaseCount('billing_payments', 1);
        $mirrored = DB::table('billing_payments')->first();
        $this->assertEqualsWithDelta(100.0, (float) $mirrored->amount, 0.01);
        $this->assertSame('monthly', $mirrored->payment_type);

        $payment = $invoice->payments()->first();
        $this->assertSame($mirrored->id, $payment->billing_payment_id);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.pppoe.billing.void', [$user, $payment]));

        $this->assertDatabaseCount('billing_payments', 0);
        $this->assertDatabaseCount('pppoe_invoice_payments', 0);
    }

    public function test_the_overdue_category_screen_reads_the_mirrored_ledger(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router, [
            'username' => 'lapsed',
            'activation_date' => '2025-01-01',
        ]);
        app(PppoeBillingService::class)->generateFor($user);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.clients.over-due'))
            ->assertOk()
            ->assertSee('Over Due Clients')
            ->assertSee('lapsed');
    }

    public function test_the_pending_category_screen_lists_a_client_billed_this_month(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router, ['username' => 'fresh']);

        app(PppoeBillingService::class)->generateFor($user);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.pppoe.clients.pending'))
            ->assertOk()
            ->assertSee('fresh');
    }

    public function test_the_billing_dashboard_and_report_screens_render_with_the_mirrored_ledger(): void
    {
        $admin = $this->admin();
        $router = $this->routerFor($admin);
        $user = $this->client($admin, $router);
        app(PppoeBillingService::class)->generateFor($user);

        $invoice = $user->invoices()->first();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.pppoe.billing.pay', [$user, $invoice]), ['amount' => 250]);

        foreach (['admin.pppoe.dashboard', 'admin.pppoe.report', 'admin.pppoe.funds', 'admin.pppoe.expense'] as $route) {
            $this->actingAs($admin, 'admin')
                ->get(route($route))
                ->assertOk();
        }
    }

    private function validClientPayload(int $routerId): array
    {
        return [
            'router_id' => $routerId,
            'profile' => 'default',
            'username' => 'newuser',
            'password' => 'secret',
            'client_name' => 'New User',
            'phone_number' => '01700000000',
            'father_name' => 'Father',
            'mother_name' => 'Mother',
            'dob' => '1995-01-01',
            'id_type' => 'NID',
            'nid_number' => '1234567890',
            'btrc_category' => 'Broadband_Wired',
            'software_client_id' => 'CL-1001',
            'activation_date' => '2026-10-07',
            'billing_type' => 'prorata',
            'monthly_bill' => 500,
            'user_type' => 'Home User',
        ];
    }
}
