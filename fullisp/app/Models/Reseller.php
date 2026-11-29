<?php

namespace App\Models;

use App\Services\ResellerService;
use Illuminate\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reseller extends Model implements \Illuminate\Contracts\Auth\Authenticatable
{
    use Authenticatable, HasFactory;

    protected $fillable = [
        'admin_id',
        'username',
        'email',
        'password',
        'full_name',
        'phone',
        'avatar',
        'balance',
        'credit_limit',
        'parent_id',
        'id_prefix',
        'id_infix',
        'id_postfix',
        'id_padding',
        'id_next',
        'prorate_days',
        'commission_mode',
        'status',
        'login_attempts',
        'lock_until',
        'last_login',
        'permissions',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status' => 'boolean',
            'balance' => 'decimal:2',
            'credit_limit' => 'decimal:2',
            'id_padding' => 'integer',
            'id_next' => 'integer',
            'prorate_days' => 'boolean',
            'login_attempts' => 'integer',
            'lock_until' => 'datetime',
            'last_login' => 'datetime',
            'permissions' => 'array',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Reseller::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Reseller::class, 'parent_id');
    }

    /**
     * All descendant resellers (children, grandchildren, ...).
     *
     * @return array<int, Reseller>
     */
    public function descendants(): array
    {
        $all = [];
        $stack = $this->children()->get()->all();

        while ($stack) {
            /** @var Reseller $node */
            $node = array_shift($stack);
            $all[] = $node;
            foreach ($node->children()->get() as $grandchild) {
                $stack[] = $grandchild;
            }
        }

        return $all;
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(ResellerTicket::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(ResellerStaff::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function balances(): HasMany
    {
        return $this->hasMany(ResellerBalance::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(ResellerCommission::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function routerMappings(): HasMany
    {
        return $this->hasMany(ResellerRouterMapping::class);
    }

    public function recharges(): HasMany
    {
        return $this->hasMany(ResellerRecharge::class, 'reseller_id');
    }

    /**
     * Recharge requests this reseller is responsible for approving
     * (i.e. requests raised by their own sub-resellers).
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(ResellerRecharge::class, 'approver_id');
    }

    public function accessPoints(): HasMany
    {
        return $this->hasMany(AccessPoint::class);
    }

    public function sellingPackages(): BelongsToMany
    {
        return $this->belongsToMany(SellingPackage::class, 'reseller_selling_packages')
            ->withPivot(['regular_price', 'buy_price', 'is_active'])
            ->withTimestamps();
    }

    public function canAction(string $module, string $action): bool
    {
        $permissions = $this->effectivePermissions();

        if (empty($permissions['actions'])) {
            return true;
        }

        return in_array($action, $permissions['actions'][$module] ?? [], true);
    }

    public function grantedModules(): array
    {
        $all = array_keys(config('saas.reseller_modules', []));
        $permissions = $this->effectivePermissions();

        if (empty($permissions['modules'])) {
            return $all;
        }

        return array_values(array_intersect($all, $permissions['modules']));
    }

    public function canModule(string $module): bool
    {
        $permissions = $this->effectivePermissions();

        if (empty($permissions['modules'])) {
            return true;
        }

        return in_array($module, $permissions['modules'], true);
    }

    /**
     * When a limited staff account is logged in, intersect the reseller's own
     * permissions with the staff's permissions. Otherwise return the
     * reseller's permissions untouched.
     *
     * @return array{modules?: array, actions?: array}
     */
    public function effectivePermissions(): array
    {
        $own = $this->permissions ?? [];

        if (! app()->bound('request')) {
            return $own;
        }

        $staff = session('reseller_staff_permissions');

        if (! is_array($staff)) {
            return $own;
        }

        $ownModules = $own['modules'] ?? null;
        $staffModules = $staff['modules'] ?? null;

        if (empty($ownModules)) {
            $modules = $staffModules ?? [];
        } elseif (empty($staffModules)) {
            $modules = $ownModules;
        } else {
            $modules = array_values(array_intersect($ownModules, $staffModules));
        }

        $ownActions = $own['actions'] ?? null;
        $staffActions = $staff['actions'] ?? null;

        if (empty($ownActions)) {
            $actions = $staffActions ?? [];
        } elseif (empty($staffActions)) {
            $actions = $ownActions;
        } else {
            $actions = [];
            foreach ($ownActions as $mod => $list) {
                $intersect = array_values(array_intersect($list, $staffActions[$mod] ?? []));
                if ($intersect) {
                    $actions[$mod] = $intersect;
                }
            }
        }

        return ['modules' => $modules, 'actions' => $actions];
    }

    public function clientsCount(): int
    {
        return $this->clients()->count();
    }

    public function hasCredit(float $amount, bool $cascade = false): bool
    {
        if (! $cascade) {
            return ((float) $this->balance + (float) $this->credit_limit) >= $amount;
        }

        $available = 0.0;
        foreach (array_merge([$this], $this->ancestry()) as $level) {
            $available += (float) $level->balance + (float) $level->credit_limit;
        }

        return $available >= $amount;
    }

    /**
     * All ancestor resellers (parent, grandparent, ...), nearest first.
     *
     * @return array<int, Reseller>
     */
    public function ancestry(): array
    {
        $chain = [];
        $node = $this->parent;
        $guard = 0;

        while ($node && $guard++ < 50) {
            $chain[] = $node;
            $node = $node->parent;
        }

        return $chain;
    }

    public function usesIdPattern(): bool
    {
        return (bool) ($this->id_prefix || $this->id_infix || $this->id_postfix);
    }

    /**
     * Generate the next auto client id using this reseller's prefix/infix/postfix
     * pattern and advance the sequence counter.
     */
    public function generateClientId(): string
    {
        $padding = max(1, (int) ($this->id_padding ?: 4));
        $seq = max(1, (int) ($this->id_next ?: 1));

        do {
            $id = ($this->id_prefix ?? '')
                .str_pad((string) $seq, $padding, '0', STR_PAD_LEFT)
                .($this->id_infix ?? '')
                .($this->id_postfix ?? '');
            $seq++;
        } while (Client::withoutGlobalScopes()->where('client_id', $id)->exists());

        $this->forceFill(['id_next' => $seq])->save();

        return $id;
    }

    /**
     * Router ids this reseller is assigned to. Null means "no restriction".
     *
     * @return array<int>|null
     */
    public function allowedRouterIds(): ?array    {
        $ids = $this->routerMappings()->pluck('router_id')->unique()->filter()->values()->all();

        return empty($ids) ? null : $ids;
    }

    /**
     * Selling-package ids this reseller is allowed to sell. Null means "no restriction".
     *
     * @return array<int>|null
     */
    public function allowedSellingPackageIds(): ?array
    {
        $ids = $this->sellingPackages()->pluck('selling_packages.id')->unique()->filter()->values()->all();

        return empty($ids) ? null : $ids;
    }

    /**
     * This account plus every reseller below it in the hierarchy.
     *
     * @return array<int, Reseller>
     */
    public function branch(): array
    {
        return array_merge([$this], $this->descendants());
    }

    public function isSubReseller(): bool
    {
        return ! is_null($this->parent_id);
    }

    public function tierLabel(): string
    {
        return $this->isSubReseller() ? 'Sub-Reseller' : 'Reseller';
    }

    /**
     * Effective Regular (customer) and Buy (reseller cost) prices for a package.
     * A per-reseller override on the pivot wins over the package defaults.
     *
     * @return array{regular_price: float, buy_price: float, source: string}
     */
    public function packagePrices(SellingPackage $package): array
    {
        $pivot = $this->sellingPackages()
            ->whereKey($package->id)
            ->first()?->pivot;

        $regular = $pivot?->regular_price;
        $buy = $pivot?->buy_price;

        $regular = $regular !== null ? (float) $regular : (float) ($package->price ?? 0);

        if ($buy === null) {
            $buy = app(ResellerService::class)->getResellerCost($this, $package);
        } else {
            $buy = (float) $buy;
        }

        return [
            'regular_price' => round($regular, 2),
            'buy_price' => round($buy, 2),
            'source' => $pivot && $pivot->buy_price !== null ? 'override' : 'commission',
        ];
    }
}
