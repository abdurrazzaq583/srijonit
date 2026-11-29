<?php

return [

    // ISP admin numbering starts from this ID
    'isp_id_start' => (int) env('SAAS_ISP_ID_START', 1087),

    // Default settings applied when an ISP admin is created/approved
    'default_user_limit' => (int) env('SAAS_DEFAULT_USER_LIMIT', 100),
    'default_monthly_fee' => (float) env('SAAS_DEFAULT_MONTHLY_FEE', 0),

    // Invoice expiry: how many days after the period ends before the panel locks
    'grace_days' => (int) env('SAAS_GRACE_DAYS', 0),

    // How many days before expiry the notice banner appears
    'notice_before_days' => (int) env('SAAS_NOTICE_BEFORE_DAYS', 7),

    // Settings keys that are managed by the Super Admin (system level).
    // ISP admins see these as read-only.
    'system_settings' => [
        'radius_secret',
        'radius_host',
        'radius_shared_secret',
        'api_base_url',
        'api_mode',
        'router_api_host',
        'router_api_username',
        'router_api_password',
        'hotspot_essid',
        'hotspot_address',
    ],

    // Modules that the Super Admin can grant/revoke per ISP admin.
    'modules' => [
        'dashboard' => 'Dashboard',
        'routers' => 'Routers',
        'packages' => 'Packages',
        'clients' => 'Clients',
        'vouchers' => 'Vouchers',
        'payments' => 'Payments',
        'reports' => 'Reports',
        'expenses' => 'Expenses',
        'settings' => 'Settings',
        'resellers' => 'Resellers',
        'pppoe' => 'PPPoE / ISP Billing',
        'static' => 'Static IP',
    ],

    // Services an ISP can offer. Chosen (one or more) at signup and used to
    // gate the corresponding navigation sections.
    'services' => [
        'hotspot' => 'Hotspot',
        'pppoe' => 'PPPoE',
        'static' => 'Static IP',
    ],

    // Connection mode options for the whole ISP.
    'connection_modes' => [
        'api' => 'API',
        'radius' => 'RADIUS',
    ],

    // Granular permissions for resellers
    'reseller_permissions' => [
        'clients' => ['view', 'create', 'edit', 'delete'],
        'vouchers' => ['view', 'generate', 'delete'],
        'packages' => ['view', 'create'],
        'payments' => ['view', 'track'],
        'reports' => ['view'],
    ],

    // Modules a reseller can be granted access to (nav + route gating).
    'reseller_modules' => [
        'dashboard' => 'Dashboard',
        'routers' => 'Routers',
        'clients' => 'Clients',
        'hotspot_users' => 'Hotspot Users',
        'hierarchy' => 'Manage Users',
        'recharges' => 'Recharge & Approvals',
        'access_points' => 'Access Points',
        'invoices' => 'Invoice Reports',
        'packages' => 'Packages',
        'vouchers' => 'Vouchers',
        'payments' => 'Payments',
        'reports' => 'Reports',
        'expenses' => 'Expenses',
        'staff' => 'Staff',
        'settings' => 'Settings',
    ],

    // Fine-grained actions a reseller can perform inside each module.
    'reseller_actions' => [
        'clients' => ['view', 'create', 'edit', 'delete', 'enable', 'disable', 'kick'],
        'routers' => ['view', 'check', 'kick'],
        'hotspot_users' => ['view', 'create', 'export'],
        'hierarchy' => ['view', 'create', 'edit', 'transfer'],
        'recharges' => ['view', 'request', 'approve'],
        'access_points' => ['view', 'create', 'edit', 'delete', 'ping'],
        'invoices' => ['view', 'export'],
        'packages' => ['view', 'edit'],
        'vouchers' => ['view', 'generate', 'print', 'delete'],
        'payments' => ['view', 'recharge'],
        'reports' => ['view'],
        'expenses' => ['view', 'create', 'edit', 'delete'],
        'staff' => ['view', 'create', 'edit', 'delete'],
        'settings' => ['view', 'edit'],
    ],

];
