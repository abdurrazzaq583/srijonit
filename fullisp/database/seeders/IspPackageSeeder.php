<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\IspPackage;
use Illuminate\Database\Seeder;

class IspPackageSeeder extends Seeder
{
    /**
     * Placeholder ISP capacity packages. Prices are only starting points;
     * the Super Admin can edit them from the panel at any time.
     */
    protected array $packages = [
        ['name' => 'P1', 'user_limit' => 100, 'price' => 500, 'sort_order' => 1],
        ['name' => 'P2', 'user_limit' => 200, 'price' => 900, 'sort_order' => 2],
        ['name' => 'P3', 'user_limit' => 300, 'price' => 1300, 'sort_order' => 3],
        ['name' => 'P4', 'user_limit' => 500, 'price' => 2000, 'sort_order' => 4],
        ['name' => 'P5', 'user_limit' => 1000, 'price' => 3500, 'sort_order' => 5],
        ['name' => 'P6', 'user_limit' => 2000, 'price' => 6000, 'sort_order' => 6],
    ];

    public function run(): void
    {
        foreach ($this->packages as $package) {
            IspPackage::updateOrCreate(
                ['name' => $package['name']],
                $package + ['is_active' => true, 'description' => $package['user_limit'].' users']
            );
        }

        $all = IspPackage::ordered()->get();

        if ($all->isEmpty()) {
            return;
        }

        // Existing admins already run a panel: give them a matching package so
        // they are not forced through the first-login package picker.
        Admin::whereNull('package_id')->get()->each(function (Admin $admin) use ($all) {
            $match = $all->first(fn (IspPackage $p) => $p->user_limit >= $admin->user_limit)
                ?? $all->last();

            $admin->update(['package_id' => $match->id]);
        });
    }
}
