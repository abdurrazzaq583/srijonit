<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\SelfRegistrationLanding;
use App\Models\SellingPackage;
use Illuminate\Support\Str;

class PackageLinkController extends Controller
{
    public function show(string $slug)
    {
        $package = SellingPackage::where('slug', $slug)
            ->with(['router', 'basePackage', 'admin'])
            ->first();

        if (! $package) {
            abort(404);
        }

        $admin = $package->admin;

        $landing = $admin
            ? SelfRegistrationLanding::firstOrCreate(
                ['admin_id' => $admin->id],
                [
                    'slug' => 'lnd-'.Str::lower(Str::random(8)),
                    'page_name' => $admin->full_name ?: 'Internet Provider',
                    'support_phone' => $admin->phone,
                    'require_otp' => true,
                    'status' => true,
                ]
            )
            : null;

        $companyName = $landing?->page_name ?: $admin?->full_name ?: 'Internet Provider';
        $companyPhone = $landing?->support_phone ?: $admin?->phone;
        $companyLogo = $landing?->logoUrl() ?: null;

        $buyUrl = $package->status && $landing?->status
            ? route('landing.show', [$landing->slug, 'package' => $package->id])
            : null;

        return view('client.package-link.show', compact(
            'package',
            'companyName',
            'companyPhone',
            'companyLogo',
            'buyUrl'
        ));
    }
}
