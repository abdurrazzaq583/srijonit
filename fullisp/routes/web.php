<?php

use App\Http\Controllers\Admin\AccessPointController;
use App\Http\Controllers\Admin\AiAssistantController;
use App\Http\Controllers\Admin\AiIntelligenceController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ClientCredentialController;
use App\Http\Controllers\Admin\ClientInvoiceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DoctorReportController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\HotspotApiSettingsController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\Pppoe\AuditLogController;
use App\Http\Controllers\Admin\Pppoe\BranchController;
use App\Http\Controllers\Admin\Pppoe\BtrcReportController;
use App\Http\Controllers\Admin\Pppoe\ClientCategoryController;
use App\Http\Controllers\Admin\Pppoe\LogSearchController;
use App\Http\Controllers\Admin\Pppoe\MikrotikAssistantController;
use App\Http\Controllers\Admin\Pppoe\NetworkMonitorController;
use App\Http\Controllers\Admin\Pppoe\OltController;
use App\Http\Controllers\Admin\Pppoe\PppoeAiController;
use App\Http\Controllers\Admin\Pppoe\PppoeBillingController;
use App\Http\Controllers\Admin\Pppoe\PppoeClientController;
use App\Http\Controllers\Admin\Pppoe\PppoeDashboardController;
use App\Http\Controllers\Admin\Pppoe\PppoeLogController;
use App\Http\Controllers\Admin\Pppoe\PppoePagesController;
use App\Http\Controllers\Admin\Pppoe\PppoeReportController;
use App\Http\Controllers\Admin\Pppoe\PppoeRouterController;
use App\Http\Controllers\Admin\Pppoe\PppoeSelfCareController;
use App\Http\Controllers\Admin\Pppoe\PppoeSettingController;
use App\Http\Controllers\Admin\Pppoe\PppoeUserController;
use App\Http\Controllers\Admin\Pppoe\PppProfileController;
use App\Http\Controllers\Admin\Pppoe\StaticClientController;
use App\Http\Controllers\Admin\Pppoe\TrafficGraphController;
use App\Http\Controllers\Admin\Pppoe\ZoneController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\ResellerController;
use App\Http\Controllers\Admin\ResellerRechargeController as AdminResellerRechargeController;
use App\Http\Controllers\Admin\ResellerSupportController;
use App\Http\Controllers\Admin\RouterController;
use App\Http\Controllers\Admin\SellingPackageController;
use App\Http\Controllers\Admin\ServiceSwitchController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaticIpController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Client\LandingController;
use App\Http\Controllers\Client\MacUnlockController;
use App\Http\Controllers\Client\PackageLinkController;
use App\Http\Controllers\Client\PortalController;
use App\Http\Controllers\Client\UserLoginController;
use App\Http\Controllers\Client\VoucherLoginController;
use App\Http\Controllers\HotspotController;
use App\Http\Controllers\PaymentCallbackController;
use App\Http\Controllers\Reseller\ResellerAuthController;
use App\Http\Controllers\Reseller\ResellerAccessPointController;
use App\Http\Controllers\Reseller\ResellerClientController;
use App\Http\Controllers\Reseller\ResellerDashboardController;
use App\Http\Controllers\Reseller\ResellerExpenseController;
use App\Http\Controllers\Reseller\ResellerHierarchyController;
use App\Http\Controllers\Reseller\ResellerHotspotUserController;
use App\Http\Controllers\Reseller\ResellerInvoiceReportController;
use App\Http\Controllers\Reseller\ResellerPackageController;
use App\Http\Controllers\Reseller\ResellerPaymentController;
use App\Http\Controllers\Reseller\ResellerRechargeController;
use App\Http\Controllers\Reseller\ResellerReportController;
use App\Http\Controllers\Reseller\ResellerRouterController;
use App\Http\Controllers\Reseller\ResellerSettingsController;
use App\Http\Controllers\Reseller\ResellerStaffController;
use App\Http\Controllers\Reseller\ResellerTicketController;
use App\Http\Controllers\Reseller\ResellerVoucherController;
use App\Http\Controllers\SaPaymentCallbackController;
use App\Http\Controllers\SelfCare\SelfCareAuthController;
use App\Http\Controllers\SelfCare\SelfCareController;
use App\Http\Controllers\SuperAdmin\AdminController as SaAdminController;
use App\Http\Controllers\SuperAdmin\AuthController as SaAuthController;
use App\Http\Controllers\SuperAdmin\DashboardController as SaDashboardController;
use App\Http\Controllers\SuperAdmin\IspPackageController;
use App\Http\Controllers\SuperAdmin\InvoiceController as SaInvoiceController;
use App\Http\Controllers\SuperAdmin\SettingController as SaSettingController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->name('login.submit');
    Route::get('register', [AdminAuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AdminAuthController::class, 'register'])->name('register.submit');
    Route::get('regions/districts', [RegionController::class, 'districts'])->name('regions.districts');
    Route::get('regions/upazilas', [RegionController::class, 'upazilas'])->name('regions.upazilas');
    Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::get('forgot-password', [AdminAuthController::class, 'showForgotPassword'])->name('forgot-password');
    Route::post('forgot-password', [AdminAuthController::class, 'sendResetLink'])->name('forgot-password.submit');
    Route::get('reset-password/{token}', [AdminAuthController::class, 'showResetPassword'])->name('reset-password');
    Route::post('reset-password', [AdminAuthController::class, 'resetPassword'])->name('reset-password.submit');

    Route::middleware(['auth:admin', 'plan', 'admin.audit'])->group(function () {
        Route::get('plan', [PlanController::class, 'select'])->name('plan.select');
        Route::post('plan', [PlanController::class, 'store'])->name('plan.store');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::get('ai', [AiIntelligenceController::class, 'index'])->name('ai.index');
        Route::post('ai/run', [AiIntelligenceController::class, 'runNow'])->name('ai.run');
        Route::post('ai/ask', [AiAssistantController::class, 'ask'])->name('ai.ask');

        Route::middleware('module:dashboard')->group(function () {
            Route::get('/', fn () => redirect()->route('admin.dashboard'));
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
            Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('dashboard.stats');
            Route::post('/switch-side', [DashboardController::class, 'switchSide'])->name('switchSide');
        });

        Route::middleware('module:reports')->group(function () {
            Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');

            // Hotspot Doctor — Net Doctor diagnostic reports, user-wise.
            Route::get('/doctor', [DoctorReportController::class, 'index'])->name('doctor.index');
            Route::get('/doctor/{report}', [DoctorReportController::class, 'show'])->name('doctor.show');
            Route::delete('/doctor/{report}', [DoctorReportController::class, 'destroy'])->name('doctor.destroy');
        });

        Route::middleware('module:clients')->group(function () {
            Route::get('clients/search', [ClientController::class, 'search'])->name('clients.search');
            Route::resource('clients', ClientController::class);
            Route::post('clients/{id}/enable', [ClientController::class, 'enable'])->name('clients.enable');
            Route::post('clients/{id}/disable', [ClientController::class, 'disable'])->name('clients.disable');
            Route::post('clients/{id}/kick', [ClientController::class, 'kick'])->name('clients.kick');
            Route::post('clients/{id}/refresh', [ClientController::class, 'refresh'])->name('clients.refresh');
            Route::post('clients/bulk', [ClientController::class, 'bulkAction'])->name('clients.bulk');
            Route::post('clients/{client}/service-switch', ServiceSwitchController::class)->name('clients.serviceSwitch');
            Route::get('clients/{client}/service-switches', [ServiceSwitchController::class, 'history'])->name('clients.serviceSwitchHistory');
            Route::post('clients/{client}/reissue-password', [ClientCredentialController::class, 'reissue'])->name('clients.reissuePassword');
        });

        Route::middleware('module:packages')->group(function () {
            Route::resource('packages', PackageController::class)->except(['show']);
            Route::get('packages/sync', [PackageController::class, 'syncIndex'])->name('packages.sync');
            Route::get('packages/sync/fetch', [PackageController::class, 'syncFetchData'])->name('packages.sync.fetch');
            Route::get('packages/sync/fetch-clients', [PackageController::class, 'syncFetchClients'])->name('packages.sync.fetchClients');
            Route::post('packages/sync/servers', [PackageController::class, 'syncServersStore'])->name('packages.sync.servers');
            Route::post('packages/sync', [PackageController::class, 'syncStore'])->name('packages.sync.store');
            Route::post('packages/sync/clients', [PackageController::class, 'syncClientsStore'])->name('packages.sync.clients');
            Route::resource('selling-packages', SellingPackageController::class)->except(['show']);
        });

        Route::middleware('module:vouchers')->group(function () {
            Route::get('vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
            Route::get('vouchers/generate', [VoucherController::class, 'generateForm'])->name('vouchers.generateForm');
            Route::post('vouchers/generate', [VoucherController::class, 'generate'])->name('vouchers.generate');
            Route::get('vouchers/print-list', [VoucherController::class, 'printList'])->name('vouchers.printList');
            Route::get('vouchers/batch/{batchId}', [VoucherController::class, 'printBatch'])->name('vouchers.print');
            Route::get('vouchers/batch/{batchId}/pdf', [VoucherController::class, 'printPdf'])->name('vouchers.printPdf');
            Route::delete('vouchers/{id}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');
            Route::get('vouchers/verify/{code}', [VoucherController::class, 'verify']);
        });

        Route::middleware('module:payments')->group(function () {
            Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
            Route::get('payments/recharge', [PaymentController::class, 'rechargeForm'])->name('payments.recharge');
            Route::post('payments/recharge', [PaymentController::class, 'recharge']);
            Route::get('invoices', [ClientInvoiceController::class, 'index'])->name('invoices.index');
            Route::post('invoices/run', [ClientInvoiceController::class, 'runNow'])->name('invoices.run');
        });

        Route::middleware('module:routers')->group(function () {
            Route::resource('routers', RouterController::class);
            Route::post('routers/{id}/state', [RouterController::class, 'getState'])->name('routers.state');
            Route::post('routers/{id}/kick-all', [RouterController::class, 'kickAll'])->name('routers.kickAll');
            Route::post('routers/{id}/command', [RouterController::class, 'execCommand'])->name('routers.command');
            Route::post('routers/check-connection', [RouterController::class, 'checkConnection'])->name('routers.checkConnection');
            Route::post('routers/{id}/check-connection', [RouterController::class, 'checkConnectionById'])->name('routers.checkConnectionById');
            Route::get('routers/{id}/configure', [RouterController::class, 'configure'])->name('routers.configure');
            Route::post('routers/{id}/sync-packages', [RouterController::class, 'syncPackages'])->name('routers.syncPackages');
            Route::post('routers/{id}/sync-users', [RouterController::class, 'syncUsers'])->name('routers.syncUsers');
            Route::get('routers/{id}/sync', [RouterController::class, 'sync'])->name('routers.sync');
            Route::get('routers/{id}/sync/fetch', [RouterController::class, 'syncFetchData'])->name('routers.sync.fetch');
            Route::post('routers/{id}/sync/servers', [RouterController::class, 'syncServersStore'])->name('routers.sync.servers');
            Route::delete('routers/{id}/servers/{serverId}', [RouterController::class, 'destroyServer'])->name('routers.servers.destroy');
            Route::post('routers/{id}/sync/packages', [RouterController::class, 'syncPackagesStore'])->name('routers.sync.packages');
            Route::post('routers/{id}/sync/clients', [RouterController::class, 'syncClientsStore'])->name('routers.sync.clients');

            Route::get('access-points/discover', [AccessPointController::class, 'discover'])->name('access-points.discover');
            Route::post('access-points/discover/capsman', [AccessPointController::class, 'discoverCapsman'])->name('access-points.discover.capsman');
            Route::post('access-points/discover/scan', [AccessPointController::class, 'discoverScan'])->name('access-points.discover.scan');
            Route::post('access-points/discover/verify', [AccessPointController::class, 'discoverVerify'])->name('access-points.discover.verify');
            Route::post('access-points/discover/import', [AccessPointController::class, 'importDiscovered'])->name('access-points.discover.import');

            Route::resource('access-points', AccessPointController::class);
            Route::post('access-points/{id}/check-connection', [AccessPointController::class, 'checkConnection'])->name('access-points.checkConnection');
            Route::post('access-points/{id}/reboot', [AccessPointController::class, 'reboot'])->name('access-points.reboot');
        });

        Route::middleware('module:settings')->group(function () {
            Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
            Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
            Route::get('settings/login-page', [SettingController::class, 'loginPage'])->name('settings.loginPage');
            Route::post('settings/login-page', [SettingController::class, 'updateLoginPage'])->name('settings.loginPage.update');
            Route::get('settings/login-page/download', [SettingController::class, 'downloadHotspotFiles'])->name('settings.loginPage.download');
            Route::get('settings/landing', [SettingController::class, 'landing'])->name('settings.landing');
            Route::post('settings/landing', [SettingController::class, 'updateLanding'])->name('settings.landing.update');
            Route::get('settings/mac-unlock', [SettingController::class, 'macUnlock'])->name('settings.macUnlock');
            Route::post('settings/mac-unlock', [SettingController::class, 'updateMacUnlock'])->name('settings.macUnlock.update');
            Route::get('settings/ai', [SettingController::class, 'ai'])->name('settings.ai');
            Route::post('settings/ai', [SettingController::class, 'updateAi'])->name('settings.ai.update');
            Route::get('settings/hotspot-api', [HotspotApiSettingsController::class, 'index'])->name('settings.hotspotApi');
            Route::post('settings/hotspot-api', [HotspotApiSettingsController::class, 'update'])->name('settings.hotspotApi.update');
            Route::post('settings/hotspot-api/token', [HotspotApiSettingsController::class, 'rotateToken'])->name('settings.hotspotApi.token');
            Route::get('settings/hotspot-api/login-page', [HotspotApiSettingsController::class, 'downloadLoginPage'])->name('settings.hotspotApi.loginPage');
        });

        Route::middleware('module:expenses')->group(function () {
            Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
            Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::put('expenses/{id}', [ExpenseController::class, 'update'])->name('expenses.update');
            Route::delete('expenses/{id}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
            Route::post('expenses/categories', [ExpenseController::class, 'storeCategory'])->name('expenses.categories.store');
            Route::delete('expenses/categories/{id}', [ExpenseController::class, 'destroyCategory'])->name('expenses.categories.destroy');
        });

        Route::middleware('module:resellers')->group(function () {
            Route::get('resellers', [ResellerController::class, 'index'])->name('resellers.index');
            Route::get('resellers/create', [ResellerController::class, 'create'])->name('resellers.create');
            Route::post('resellers', [ResellerController::class, 'store'])->name('resellers.store');
            Route::get('resellers/{id}', [ResellerController::class, 'show'])->name('resellers.show');
            Route::get('resellers/{id}/edit', [ResellerController::class, 'edit'])->name('resellers.edit');
            Route::put('resellers/{id}', [ResellerController::class, 'update'])->name('resellers.update');
            Route::post('resellers/{id}/toggle-status', [ResellerController::class, 'toggleStatus'])->name('resellers.toggleStatus');
            Route::post('resellers/{id}/add-balance', [ResellerController::class, 'addBalance'])->name('resellers.addBalance');
            Route::post('resellers/{id}/deduct-balance', [ResellerController::class, 'deductBalance'])->name('resellers.deductBalance');
            Route::get('resellers/{id}/commissions', [ResellerController::class, 'commissions'])->name('resellers.commissions');
            Route::post('resellers/{id}/commissions/{packageId}', [ResellerController::class, 'updateCommission'])->name('resellers.updateCommission');
            Route::post('resellers/{id}/impersonate', [ResellerController::class, 'impersonate'])->name('resellers.impersonate');

            Route::get('reseller-tickets', [ResellerSupportController::class, 'index'])->name('reseller-tickets.index');
            Route::get('reseller-tickets/{id}', [ResellerSupportController::class, 'show'])->name('reseller-tickets.show');
            Route::post('reseller-tickets/{id}/reply', [ResellerSupportController::class, 'reply'])->name('reseller-tickets.reply');
            Route::post('reseller-tickets/{id}/status', [ResellerSupportController::class, 'updateStatus'])->name('reseller-tickets.status');

            Route::get('reseller-recharges', [AdminResellerRechargeController::class, 'index'])->name('reseller-recharges.index');
            Route::post('reseller-recharges/{id}/approve', [AdminResellerRechargeController::class, 'approve'])->name('reseller-recharges.approve');
            Route::post('reseller-recharges/{id}/reject', [AdminResellerRechargeController::class, 'reject'])->name('reseller-recharges.reject');
        });

        Route::get('subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
        Route::post('subscription/pay', [SubscriptionController::class, 'pay'])->name('subscription.pay');
        Route::post('subscription/recharge', [SubscriptionController::class, 'recharge'])->name('subscription.recharge');

        Route::middleware('module:pppoe')->group(function () {
            Route::prefix('pppoe')->name('pppoe.')->group(function () {
                Route::get('dashboard', [PppoeDashboardController::class, 'index'])->name('dashboard');
                Route::get('dashboard/stats', [PppoeDashboardController::class, 'stats'])->name('dashboard.stats');
                Route::get('ai', [PppoeAiController::class, 'index'])->name('ai');
                Route::post('ai/run', [PppoeAiController::class, 'runNow'])->name('ai.run');
                Route::get('routers', [PppoeRouterController::class, 'index'])->name('routers');
                Route::post('routers/store', [PppoeRouterController::class, 'store'])->name('routers.store');
                Route::post('routers/test-connection', [PppoeRouterController::class, 'testConnection'])->name('routers.testConnection');
                Route::put('routers/{router}', [PppoeRouterController::class, 'update'])->name('routers.update');
                Route::delete('routers/{router}', [PppoeRouterController::class, 'destroy'])->name('routers.destroy');
                Route::post('routers/{router}/provision', [PppoeRouterController::class, 'provision'])->name('routers.provision');
                Route::get('routers/logs', [PppoeRouterController::class, 'logs'])->name('routers.logs');
                Route::get('logs', [PppoeLogController::class, 'index'])->name('logs');

                Route::get('branches', [BranchController::class, 'index'])->name('branches.index');
                Route::post('branches', [BranchController::class, 'store'])->name('branches.store');
                Route::put('branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
                Route::delete('branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');
                Route::post('branches/{branch}/switch', [BranchController::class, 'switch'])->name('branches.switch');
                Route::post('branches/clear', [BranchController::class, 'clear'])->name('branches.clear');

                Route::get('zones', [ZoneController::class, 'index'])->name('zones.index');
                Route::post('zones', [ZoneController::class, 'store'])->name('zones.store');
                Route::put('zones/{zone}', [ZoneController::class, 'update'])->name('zones.update');
                Route::delete('zones/{zone}', [ZoneController::class, 'destroy'])->name('zones.destroy');
                Route::post('zones/{zone}/subzones', [ZoneController::class, 'storeSubzone'])->name('zones.subzones.store');
                Route::put('zones/{zone}/subzones/{subzone}', [ZoneController::class, 'updateSubzone'])->name('zones.subzones.update');
                Route::delete('zones/{zone}/subzones/{subzone}', [ZoneController::class, 'destroySubzone'])->name('zones.subzones.destroy');
                Route::post('zones/{zone}/boxes', [ZoneController::class, 'storeBox'])->name('zones.boxes.store');
                Route::put('zones/{zone}/boxes/{box}', [ZoneController::class, 'updateBox'])->name('zones.boxes.update');
                Route::delete('zones/{zone}/boxes/{box}', [ZoneController::class, 'destroyBox'])->name('zones.boxes.destroy');

                Route::get('olt', [OltController::class, 'index'])->name('olt.index');
                Route::post('olt', [OltController::class, 'store'])->name('olt.store');
                Route::put('olt/{olt}', [OltController::class, 'update'])->name('olt.update');
                Route::delete('olt/{olt}', [OltController::class, 'destroy'])->name('olt.destroy');
                Route::post('olt/{olt}/test', [OltController::class, 'test'])->name('olt.test');
                Route::post('olt/{olt}/sync', [OltController::class, 'sync'])->name('olt.sync');
                Route::post('olt/sync-all', [OltController::class, 'syncAll'])->name('olt.syncAll');
                Route::get('olt-users', [OltController::class, 'users'])->name('olt.users');

                Route::get('profiles/{router}', [PppProfileController::class, 'index'])->name('profiles.index');
                Route::post('profiles/{router}/sync', [PppProfileController::class, 'sync'])->name('profiles.sync');
                Route::post('profiles/{router}', [PppProfileController::class, 'store'])->name('profiles.store');
                Route::put('profiles/{router}/{profile}', [PppProfileController::class, 'update'])->name('profiles.update');
                Route::delete('profiles/{router}/{profile}', [PppProfileController::class, 'destroy'])->name('profiles.destroy');

                Route::get('users/all', [PppoeUserController::class, 'allIndex'])->name('users.all');
                Route::get('users/{router}', [PppoeUserController::class, 'index'])->name('users.index');
                Route::post('users/{router}/sync', [PppoeUserController::class, 'sync'])->name('users.sync');
                Route::post('users/{router}', [PppoeUserController::class, 'store'])->name('users.store');
                Route::put('users/{router}/{pppoeUser}', [PppoeUserController::class, 'update'])->name('users.update');
                Route::delete('users/{router}/{pppoeUser}', [PppoeUserController::class, 'destroy'])->name('users.destroy');
                Route::post('users/{router}/{pppoeUser}/toggle', [PppoeUserController::class, 'toggleStatus'])->name('users.toggle');
                Route::post('users/{router}/{pppoeUser}/terminate', [PppoeUserController::class, 'terminate'])->name('users.terminate');

                // PPPoE client CRM - 4-section add/edit form + rich client table
                Route::get('clients', [PppoeClientController::class, 'index'])->name('clients.index');
                Route::get('clients/create', [PppoeClientController::class, 'create'])->name('clients.create');
                Route::post('clients', [PppoeClientController::class, 'store'])->name('clients.store');
                Route::get('clients/{pppoeUser}/edit', [PppoeClientController::class, 'edit'])->name('clients.edit');
                Route::put('clients/{pppoeUser}', [PppoeClientController::class, 'update'])->name('clients.update');
                Route::delete('clients/{pppoeUser}', [PppoeClientController::class, 'destroy'])->name('clients.destroy');

                // PPPoE billing engine - invoices, ledger, payments
                Route::post('billing/generate-all', [PppoeBillingController::class, 'generateAll'])->name('billing.generate-all');
                Route::get('billing/{pppoeUser}', [PppoeBillingController::class, 'ledger'])->name('billing.ledger');
                Route::get('billing/{pppoeUser}/history', [PppoeBillingController::class, 'history'])->name('billing.history');
                Route::post('billing/{pppoeUser}/generate', [PppoeBillingController::class, 'generate'])->name('billing.generate');
                Route::post('billing/{pppoeUser}/{invoice}/pay', [PppoeBillingController::class, 'pay'])->name('billing.pay');
                Route::delete('billing/{pppoeUser}/payments/{payment}', [PppoeBillingController::class, 'voidPayment'])->name('billing.void');

                // PPPoE global settings (invoicing rules, ID/username generators)
                Route::get('settings', [PppoeSettingController::class, 'index'])->name('settings.index');
                Route::post('settings', [PppoeSettingController::class, 'update'])->name('settings.update');

                Route::get('clients/static', [StaticClientController::class, 'index'])->name('clients.static');
                Route::get('clients/free', [ClientCategoryController::class, 'free'])->name('clients.free');
                Route::get('clients/full-due', [ClientCategoryController::class, 'fullDue'])->name('clients.full-due');
                Route::get('clients/partial-due', [ClientCategoryController::class, 'partialDue'])->name('clients.partial-due');
                Route::get('clients/over-due', [ClientCategoryController::class, 'overDue'])->name('clients.over-due');
                Route::get('clients/pending', [ClientCategoryController::class, 'pending'])->name('clients.pending');
                Route::get('clients/left', [ClientCategoryController::class, 'left'])->name('clients.left');

                Route::get('btrc', [BtrcReportController::class, 'index'])->name('btrc.index');
                Route::get('btrc/export', [BtrcReportController::class, 'export'])->name('btrc.export');

                Route::get('assistant/{router}', [MikrotikAssistantController::class, 'show'])->name('assistant.show');
                Route::post('assistant/{router}/suggest', [MikrotikAssistantController::class, 'suggest'])->name('assistant.suggest');
                Route::post('assistant/{router}/plan', [MikrotikAssistantController::class, 'plan'])->name('assistant.plan');
                Route::post('assistant/{router}/apply', [MikrotikAssistantController::class, 'apply'])->name('assistant.apply');

                Route::get('report', [PppoeReportController::class, 'report'])->name('report');
                Route::get('funds', [PppoeReportController::class, 'funds'])->name('funds');
                Route::get('expense', [PppoeReportController::class, 'expense'])->name('expense');
                Route::post('expense', [PppoeReportController::class, 'expenseStore'])->name('expense.store');

                // Network monitor - ping status, topology map, Telegram alerts
                Route::get('monitor', [NetworkMonitorController::class, 'index'])->name('monitor.index');
                Route::get('monitor/status', [NetworkMonitorController::class, 'status'])->name('monitor.status');
                Route::get('monitor/sessions', [NetworkMonitorController::class, 'sessions'])->name('monitor.sessions');
                Route::post('monitor/check', [NetworkMonitorController::class, 'check'])->name('monitor.check');
                Route::post('monitor/import', [NetworkMonitorController::class, 'import'])->name('monitor.import');
                Route::post('monitor/demo-data', [NetworkMonitorController::class, 'seedDemoData'])->name('monitor.demo.seed');
                Route::delete('monitor/demo-data', [NetworkMonitorController::class, 'clearDemoData'])->name('monitor.demo.clear');
                Route::post('monitor/devices', [NetworkMonitorController::class, 'storeDevice'])->name('monitor.devices.store');
                Route::put('monitor/devices/{device}', [NetworkMonitorController::class, 'updateDevice'])->name('monitor.devices.update');
                Route::delete('monitor/devices/{device}', [NetworkMonitorController::class, 'destroyDevice'])->name('monitor.devices.destroy');
                Route::post('monitor/links', [NetworkMonitorController::class, 'storeLink'])->name('monitor.links.store');
                Route::delete('monitor/links/{link}', [NetworkMonitorController::class, 'destroyLink'])->name('monitor.links.destroy');
                Route::post('monitor/layout', [NetworkMonitorController::class, 'saveLayout'])->name('monitor.layout');
                Route::post('monitor/sessions/sync', [NetworkMonitorController::class, 'syncSessions'])->name('monitor.sessions.sync');
                Route::post('monitor/sessions/{pppoeActive}/terminate', [NetworkMonitorController::class, 'terminate'])->name('monitor.terminate');
                Route::get('monitor/settings', [NetworkMonitorController::class, 'settings'])->name('monitor.settings');
                Route::post('monitor/settings', [NetworkMonitorController::class, 'saveSettings'])->name('monitor.settings.save');
                Route::post('monitor/test-telegram', [NetworkMonitorController::class, 'testTelegram'])->name('monitor.telegram.test');
                Route::post('monitor/ping', [NetworkMonitorController::class, 'pingHost'])->name('monitor.ping');

                // Log server: NAT search, SNMP traffic graphs and admin audit.
                Route::get('log-server', [LogSearchController::class, 'index'])->name('log-server.index');
                Route::get('log-server/data', [LogSearchController::class, 'data'])->name('log-server.data');
                Route::get('log-server/guide', [LogSearchController::class, 'guide'])->name('log-server.guide');

                Route::get('traffic-graphs', [TrafficGraphController::class, 'index'])->name('traffic.index');
                Route::get('traffic-graphs/series', [TrafficGraphController::class, 'series'])->name('traffic.series');
                Route::get('traffic-graphs/health', [TrafficGraphController::class, 'health'])->name('traffic.health');
                Route::get('traffic-graphs/interfaces', [TrafficGraphController::class, 'interfaces'])->name('traffic.interfaces');
                Route::get('traffic-graphs/latest', [TrafficGraphController::class, 'latest'])->name('traffic.latest');

                Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
                Route::get('audit-logs/data', [AuditLogController::class, 'data'])->name('audit.data');

                // Utility pages
                Route::get('diagram', [PppoePagesController::class, 'diagram'])->name('diagram');                Route::get('google-map', [PppoePagesController::class, 'googleMap'])->name('google-map');
                Route::get('inventory', [PppoePagesController::class, 'inventory'])->name('inventory');
                Route::get('hrm', [PppoePagesController::class, 'hrm'])->name('hrm');
                Route::get('message', [PppoePagesController::class, 'message'])->name('message');
                Route::get('self-care', [PppoeSelfCareController::class, 'index'])->name('self-care');
                Route::post('self-care', [PppoeSelfCareController::class, 'update'])->name('self-care.update');
                Route::post('self-care/tickets/{ticket}/reply', [PppoeSelfCareController::class, 'replyTicket'])->name('self-care.ticket.reply');
                Route::post('self-care/tickets/{ticket}/close', [PppoeSelfCareController::class, 'closeTicket'])->name('self-care.ticket.close');
                Route::post('self-care/requests/{pppoeRequest}/decide', [PppoeSelfCareController::class, 'decideRequest'])->name('self-care.request.decide');
                Route::get('user-activity', [PppoePagesController::class, 'userActivity'])->name('user-activity');
                Route::get('software-support', [PppoePagesController::class, 'softwareSupport'])->name('software-support');
                Route::get('bin', [PppoePagesController::class, 'bin'])->name('bin');
            });
        });

        Route::middleware('module:static')->group(function () {
            Route::prefix('static')->name('static.')->group(function () {
                Route::get('/', [StaticIpController::class, 'index'])->name('index');
                Route::get('create', [StaticIpController::class, 'create'])->name('create');
                Route::post('/', [StaticIpController::class, 'store'])->name('store');
                Route::get('{id}/edit', [StaticIpController::class, 'edit'])->name('edit');
                Route::put('{id}', [StaticIpController::class, 'update'])->name('update');
                Route::delete('{id}', [StaticIpController::class, 'destroy'])->name('destroy');
            });
        });
    });
});

Route::prefix('sa')->name('sa.')->group(function () {
    Route::get('login', [SaAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [SaAuthController::class, 'login'])->name('login.submit');
    Route::post('logout', [SaAuthController::class, 'logout'])->name('logout');

    Route::middleware('auth:superadmin')->group(function () {
        Route::get('/', fn () => redirect()->route('sa.dashboard'));
        Route::get('dashboard', [SaDashboardController::class, 'index'])->name('dashboard');
        Route::post('dashboard/run-billing', [SaDashboardController::class, 'runBilling'])->name('dashboard.runBilling');

        Route::get('admins', [SaAdminController::class, 'index'])->name('admins.index');
        Route::get('admins/create', [SaAdminController::class, 'create'])->name('admins.create');
        Route::post('admins', [SaAdminController::class, 'store'])->name('admins.store');
        Route::get('admins/{id}/edit', [SaAdminController::class, 'edit'])->name('admins.edit');
        Route::put('admins/{id}', [SaAdminController::class, 'update'])->name('admins.update');
        Route::post('admins/{id}/approve', [SaAdminController::class, 'approve'])->name('admins.approve');
        Route::post('admins/{id}/toggle-status', [SaAdminController::class, 'toggleStatus'])->name('admins.toggleStatus');
        Route::post('admins/{id}/permissions', [SaAdminController::class, 'permissions'])->name('admins.permissions');
        Route::get('admins/{id}/invoices', [SaAdminController::class, 'invoices'])->name('admins.invoices');

        Route::get('invoices', [SaInvoiceController::class, 'index'])->name('invoices.index');
        Route::post('invoices/{id}/extend', [SaInvoiceController::class, 'extend'])->name('invoices.extend');
        Route::post('invoices/{id}/mark-paid', [SaInvoiceController::class, 'markPaid'])->name('invoices.markPaid');
        Route::post('invoices/{id}/cancel', [SaInvoiceController::class, 'cancel'])->name('invoices.cancel');

        Route::get('settings', [SaSettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [SaSettingController::class, 'update'])->name('settings.update');

        Route::get('isp-packages', [IspPackageController::class, 'index'])->name('isp-packages.index');
        Route::get('isp-packages/create', [IspPackageController::class, 'create'])->name('isp-packages.create');
        Route::post('isp-packages', [IspPackageController::class, 'store'])->name('isp-packages.store');
        Route::get('isp-packages/{id}/edit', [IspPackageController::class, 'edit'])->name('isp-packages.edit');
        Route::put('isp-packages/{id}', [IspPackageController::class, 'update'])->name('isp-packages.update');
        Route::delete('isp-packages/{id}', [IspPackageController::class, 'destroy'])->name('isp-packages.destroy');
    });
});

foreach (['bkash', 'dgepay', 'eps', 'paystation'] as $gateway) {
    Route::match(['get', 'post'], "api/sa-payment/{$gateway}/callback", [SaPaymentCallbackController::class, 'handle'])
        ->withoutMiddleware(ValidateCsrfToken::class)
        ->defaults('gateway', $gateway)
        ->name("sa.payment.callback.{$gateway}");
}

Route::prefix('portal')->name('client.')->group(function () {
    Route::get('login', [PortalController::class, 'showLogin'])->name('login');
    Route::post('login', [PortalController::class, 'login'])->name('login.post');
    Route::get('register', [PortalController::class, 'showRegister'])->name('register');
    Route::post('register', [PortalController::class, 'register'])->name('register.post');
    Route::post('logout', [PortalController::class, 'logout'])->name('logout');

    Route::middleware('auth:client')->group(function () {
        Route::get('/', fn () => redirect()->route('client.dashboard'));
        Route::get('dashboard', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::post('recharge', [PortalController::class, 'recharge'])->name('recharge.post');
        Route::post('purchase-package', [PortalController::class, 'purchasePackage'])->name('purchase.post');
    });
});

// PPPoE Self Care - the client mobile app
Route::prefix('selfcare')->name('selfcare.')->group(function () {
    Route::get('/', [SelfCareAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [SelfCareAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::post('/logout', [SelfCareAuthController::class, 'logout'])->name('logout');

    Route::middleware('auth:pppoe')->group(function () {
        Route::get('/dashboard', [SelfCareController::class, 'dashboard'])->name('dashboard');
        Route::get('/state', [SelfCareController::class, 'state'])->name('state');
        Route::post('/ping', [SelfCareController::class, 'ping'])->name('ping');
        Route::post('/recharge', [SelfCareController::class, 'recharge'])->name('recharge');
        Route::post('/package-request', [SelfCareController::class, 'packageRequest'])->name('package.request');
        Route::post('/extend-request', [SelfCareController::class, 'extendRequest'])->name('extend.request');
        Route::post('/ticket', [SelfCareController::class, 'ticket'])->name('ticket');
    });
});

foreach (['bkash', 'dgepay', 'eps', 'paystation'] as $gateway) {
    Route::match(['get', 'post'], "api/payment/{$gateway}/callback", [PaymentCallbackController::class, 'handle'])
        ->withoutMiddleware(ValidateCsrfToken::class)
        ->defaults('gateway', $gateway)
        ->name("payment.callback.{$gateway}");
}

Route::prefix('r')->name('landing.')->group(function () {
    Route::get('{slug}', [LandingController::class, 'show'])->name('show');
    Route::post('{slug}/search', [LandingController::class, 'unifiedSearch'])->name('search');
    Route::post('{slug}/login-submit', [LandingController::class, 'loginSubmit'])->name('loginSubmit');
    Route::post('{slug}/kick-login', [LandingController::class, 'kickAndLogin'])->name('kickLogin');
    Route::post('{slug}/send-otp', [LandingController::class, 'sendOtpForPassword'])->name('sendOtp');
    Route::post('{slug}/verify-otp', [LandingController::class, 'verifyOtpAndSetPassword'])->name('verifyOtp');
    Route::post('{slug}/phone', [LandingController::class, 'submitPhone'])->name('phone');
    Route::post('{slug}/otp', [LandingController::class, 'submitOtp'])->name('otp');
    Route::post('{slug}/purchase', [LandingController::class, 'purchase'])->name('purchase');
    Route::get('{slug}/status/{invoice}', [LandingController::class, 'status'])->name('status');
    Route::post('{slug}/demo-confirm/{invoice}', [LandingController::class, 'demoConfirm'])->name('demoConfirm');
    Route::post('{slug}/reset', [LandingController::class, 'reset'])->name('reset');
});

Route::prefix('p')->name('package-link.')->group(function () {
    Route::get('{slug}', [PackageLinkController::class, 'show'])->name('show');
});

Route::prefix('mac-unlock')->name('mac-unlock.')->group(function () {
    Route::get('/', [MacUnlockController::class, 'show'])->name('show');
    Route::post('phone', [MacUnlockController::class, 'submitPhone'])->name('phone');
    Route::post('otp', [MacUnlockController::class, 'submitOtp'])->name('otp');
    Route::post('confirm', [MacUnlockController::class, 'confirm'])->name('confirm');
    Route::get('success', [MacUnlockController::class, 'success'])->name('success');
    Route::post('reset', [MacUnlockController::class, 'reset'])->name('reset');
});

Route::prefix('voucher')->name('voucher-login.')->group(function () {
    Route::get('/', [VoucherLoginController::class, 'show'])->name('show');
    Route::post('/', [VoucherLoginController::class, 'redeem'])->name('redeem');
});

Route::prefix('user-login')->name('user-login.')->group(function () {
    Route::get('/', [UserLoginController::class, 'show'])->name('show');
    Route::post('/', [UserLoginController::class, 'process'])->name('process');
    Route::post('/confirm', [UserLoginController::class, 'confirm'])->name('confirm');
    Route::post('/voucher-phone', [UserLoginController::class, 'voucherPhone'])->name('voucher-phone');
    Route::get('/details/{username}', [UserLoginController::class, 'details'])->name('details');
    Route::get('/buy/{username}', [UserLoginController::class, 'buy'])->name('buy');
    Route::post('/buy-lookup', [UserLoginController::class, 'buyLookup'])->name('buy-lookup');
    Route::post('/pay', [UserLoginController::class, 'pay'])->name('pay');
});

Route::prefix('reseller')->name('reseller.')->group(function () {
    Route::get('login', [ResellerAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [ResellerAuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::post('logout', [ResellerAuthController::class, 'logout'])->name('logout');

    Route::middleware('auth:reseller')->group(function () {
        Route::get('/', fn () => redirect()->route('reseller.dashboard'));
        Route::get('dashboard', [ResellerDashboardController::class, 'index'])->name('dashboard');

        Route::middleware('reseller.module:hierarchy')->group(function () {
            Route::get('hierarchy', [ResellerHierarchyController::class, 'index'])->name('hierarchy.index');
            Route::get('hierarchy/export', [ResellerHierarchyController::class, 'export'])->name('hierarchy.export');
            Route::post('hierarchy', [ResellerHierarchyController::class, 'store'])->name('hierarchy.store');
            Route::put('hierarchy/{id}', [ResellerHierarchyController::class, 'update'])->name('hierarchy.update');
            Route::post('hierarchy/{id}/toggle', [ResellerHierarchyController::class, 'toggle'])->name('hierarchy.toggle');
            Route::post('hierarchy/{id}/transfer', [ResellerHierarchyController::class, 'transfer'])->name('hierarchy.transfer');
        });

        Route::middleware('reseller.module:recharges')->group(function () {
            Route::get('recharges', [ResellerRechargeController::class, 'index'])->name('recharges.index');
            Route::post('recharges', [ResellerRechargeController::class, 'store'])->name('recharges.store');
            Route::post('recharges/transfer', [ResellerRechargeController::class, 'transfer'])->name('recharges.transfer');
            Route::post('recharges/{id}/approve', [ResellerRechargeController::class, 'approve'])->name('recharges.approve');
            Route::post('recharges/{id}/reject', [ResellerRechargeController::class, 'reject'])->name('recharges.reject');
        });

        Route::middleware('reseller.module:hotspot_users')->group(function () {
            Route::get('hotspot-users', [ResellerHotspotUserController::class, 'index'])->name('hotspot-users.index');
            Route::get('hotspot-users/create', [ResellerHotspotUserController::class, 'create'])->name('hotspot-users.create');
            Route::post('hotspot-users', [ResellerHotspotUserController::class, 'store'])->name('hotspot-users.store');
            Route::get('hotspot-users/export', [ResellerHotspotUserController::class, 'export'])->name('hotspot-users.export');
        });

        Route::middleware('reseller.module:access_points')->group(function () {
            Route::get('access-points', [ResellerAccessPointController::class, 'index'])->name('access-points.index');
            Route::post('access-points', [ResellerAccessPointController::class, 'store'])->name('access-points.store');
            Route::post('access-points/ping-all', [ResellerAccessPointController::class, 'pingAll'])->name('access-points.ping-all');
            Route::put('access-points/{id}', [ResellerAccessPointController::class, 'update'])->name('access-points.update');
            Route::delete('access-points/{id}', [ResellerAccessPointController::class, 'destroy'])->name('access-points.destroy');
            Route::post('access-points/{id}/toggle', [ResellerAccessPointController::class, 'toggle'])->name('access-points.toggle');
        });

        Route::middleware('reseller.module:invoices')->group(function () {
            Route::get('invoices/report', [ResellerInvoiceReportController::class, 'index'])->name('invoices.report');
            Route::get('invoices/export', [ResellerInvoiceReportController::class, 'export'])->name('invoices.export');
        });

        Route::middleware('reseller.module:clients')->group(function () {
            Route::get('clients', [ResellerClientController::class, 'index'])->middleware('reseller.action:clients,view')->name('clients.index');
            Route::get('clients/create', [ResellerClientController::class, 'create'])->middleware('reseller.action:clients,create')->name('clients.create');
            Route::post('clients', [ResellerClientController::class, 'store'])->middleware('reseller.action:clients,create')->name('clients.store');
            Route::get('clients/{id}', [ResellerClientController::class, 'show'])->middleware('reseller.action:clients,view')->name('clients.show');
            Route::get('clients/{id}/edit', [ResellerClientController::class, 'edit'])->middleware('reseller.action:clients,edit')->name('clients.edit');
            Route::put('clients/{id}', [ResellerClientController::class, 'update'])->middleware('reseller.action:clients,edit')->name('clients.update');
            Route::delete('clients/{id}', [ResellerClientController::class, 'destroy'])->middleware('reseller.action:clients,delete')->name('clients.destroy');
            Route::post('clients/{id}/enable', [ResellerClientController::class, 'enable'])->middleware('reseller.action:clients,enable')->name('clients.enable');
            Route::post('clients/{id}/disable', [ResellerClientController::class, 'disable'])->middleware('reseller.action:clients,disable')->name('clients.disable');
            Route::post('clients/{id}/kick', [ResellerClientController::class, 'kick'])->middleware('reseller.action:clients,kick')->name('clients.kick');
        });

        Route::middleware('reseller.module:packages')->group(function () {
            Route::get('packages', [ResellerPackageController::class, 'index'])->middleware('reseller.action:packages,view')->name('packages.index');
            Route::get('packages/{id}/edit', [ResellerPackageController::class, 'edit'])->middleware('reseller.action:packages,edit')->name('packages.edit');
            Route::put('packages/{id}', [ResellerPackageController::class, 'update'])->middleware('reseller.action:packages,edit')->name('packages.update');
        });

        Route::middleware('reseller.module:vouchers')->group(function () {
            Route::get('vouchers', [ResellerVoucherController::class, 'index'])->middleware('reseller.action:vouchers,view')->name('vouchers.index');
            Route::get('vouchers/generate', [ResellerVoucherController::class, 'generateForm'])->middleware('reseller.action:vouchers,generate')->name('vouchers.generateForm');
            Route::post('vouchers/generate', [ResellerVoucherController::class, 'generate'])->middleware('reseller.action:vouchers,generate')->name('vouchers.generate');
            Route::get('vouchers/print-list', [ResellerVoucherController::class, 'printList'])->middleware('reseller.action:vouchers,print')->name('vouchers.printList');
            Route::get('vouchers/batch/{batchId}', [ResellerVoucherController::class, 'printBatch'])->middleware('reseller.action:vouchers,print')->name('vouchers.print');
        });

        Route::middleware('reseller.module:payments')->group(function () {
            Route::get('payments', [ResellerPaymentController::class, 'index'])->middleware('reseller.action:payments,view')->name('payments.index');
            Route::get('payments/recharge', [ResellerPaymentController::class, 'rechargeForm'])->middleware('reseller.action:payments,recharge')->name('payments.recharge');
            Route::post('payments/recharge', [ResellerPaymentController::class, 'recharge'])->middleware('reseller.action:payments,recharge')->name('payments.recharge.submit');
        });

        Route::middleware('reseller.module:routers')->group(function () {
            Route::get('routers', [ResellerRouterController::class, 'index'])->middleware('reseller.action:routers,view')->name('routers.index');
            Route::get('routers/{id}', [ResellerRouterController::class, 'show'])->middleware('reseller.action:routers,view')->name('routers.show');
            Route::get('routers/{id}/check-connection', [ResellerRouterController::class, 'checkConnection'])->middleware('reseller.action:routers,check')->name('routers.checkConnection');
            Route::post('routers/{id}/kick-all', [ResellerRouterController::class, 'kickAll'])->middleware('reseller.action:routers,kick')->name('routers.kickAll');
        });

        Route::middleware('reseller.module:reports')->group(function () {
            Route::get('reports', [ResellerReportController::class, 'index'])->middleware('reseller.action:reports,view')->name('reports.index');
        });

        Route::middleware('reseller.module:expenses')->group(function () {
            Route::get('expenses', [ResellerExpenseController::class, 'index'])->middleware('reseller.action:expenses,view')->name('expenses.index');
            Route::post('expenses', [ResellerExpenseController::class, 'store'])->middleware('reseller.action:expenses,create')->name('expenses.store');
            Route::put('expenses/{id}', [ResellerExpenseController::class, 'update'])->middleware('reseller.action:expenses,edit')->name('expenses.update');
            Route::delete('expenses/{id}', [ResellerExpenseController::class, 'destroy'])->middleware('reseller.action:expenses,delete')->name('expenses.destroy');
            Route::post('expenses/categories', [ResellerExpenseController::class, 'storeCategory'])->middleware('reseller.action:expenses,create')->name('expenses.categories.store');
            Route::delete('expenses/categories/{id}', [ResellerExpenseController::class, 'destroyCategory'])->middleware('reseller.action:expenses,delete')->name('expenses.categories.destroy');
        });

        Route::middleware('reseller.module:settings')->group(function () {
            Route::get('settings', [ResellerSettingsController::class, 'index'])->middleware('reseller.action:settings,view')->name('settings.index');
            Route::post('settings', [ResellerSettingsController::class, 'update'])->middleware('reseller.action:settings,edit')->name('settings.update');
        });

        Route::middleware('reseller.module:staff')->group(function () {
            Route::get('staff', [ResellerStaffController::class, 'index'])->middleware('reseller.action:staff,view')->name('staff.index');
            Route::get('staff/create', [ResellerStaffController::class, 'create'])->middleware('reseller.action:staff,create')->name('staff.create');
            Route::post('staff', [ResellerStaffController::class, 'store'])->middleware('reseller.action:staff,create')->name('staff.store');
            Route::get('staff/{id}/edit', [ResellerStaffController::class, 'edit'])->middleware('reseller.action:staff,edit')->name('staff.edit');
            Route::put('staff/{id}', [ResellerStaffController::class, 'update'])->middleware('reseller.action:staff,edit')->name('staff.update');
            Route::post('staff/{id}/toggle', [ResellerStaffController::class, 'toggle'])->middleware('reseller.action:staff,edit')->name('staff.toggle');
            Route::delete('staff/{id}', [ResellerStaffController::class, 'destroy'])->middleware('reseller.action:staff,delete')->name('staff.destroy');
        });

        Route::get('tickets', [ResellerTicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/create', [ResellerTicketController::class, 'create'])->name('tickets.create');
        Route::post('tickets', [ResellerTicketController::class, 'store'])->name('tickets.store');
        Route::get('tickets/{id}', [ResellerTicketController::class, 'show'])->name('tickets.show');
        Route::post('tickets/{id}/reply', [ResellerTicketController::class, 'reply'])->name('tickets.reply');

        Route::post('impersonate/stop', [ResellerAuthController::class, 'stopImpersonation'])->name('impersonate.stop');
    });
});

Route::prefix('user-login')->name('user-login.')->group(function () {
    Route::get('/', [UserLoginController::class, 'show'])->name('show');
    Route::post('/', [UserLoginController::class, 'process'])->name('process');
    Route::post('/confirm', [UserLoginController::class, 'confirm'])->name('confirm');
    Route::post('/voucher-phone', [UserLoginController::class, 'voucherPhone'])->name('voucher-phone');
    Route::get('/details/{username}', [UserLoginController::class, 'details'])->name('details');
    Route::get('/buy/{username}', [UserLoginController::class, 'buy'])->name('buy');
    Route::post('/buy-lookup', [UserLoginController::class, 'buyLookup'])->name('buy-lookup');
    Route::post('/pay', [UserLoginController::class, 'pay'])->name('pay');
});

Route::prefix('hotspot')->name('hotspot.')->group(function () {
    Route::get('/', [HotspotController::class, 'showLogin'])->name('login');
    Route::post('login', [HotspotController::class, 'login'])->name('login.submit');
    Route::post('phone-login', [HotspotController::class, 'phonePinLogin'])->name('phone-login');
    Route::get('forgot', [HotspotController::class, 'showForgot'])->name('forgot');
    Route::post('forgot/phone', [HotspotController::class, 'submitForgotPhone'])->name('forgot.phone');
    Route::post('forgot/otp', [HotspotController::class, 'submitForgotOtp'])->name('forgot.otp');
    Route::post('forgot/confirm', [HotspotController::class, 'confirmPinReset'])->name('forgot.confirm');
    Route::post('forgot/reset', [HotspotController::class, 'resetForgot'])->name('forgot.reset');
    Route::post('voucher', [HotspotController::class, 'voucherLogin'])->name('voucher');
    Route::get('status', [HotspotController::class, 'status'])->name('status');
});

Route::get('/', fn () => redirect('/admin/login'));
