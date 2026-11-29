<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAdmin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SelfRegistrationLanding extends Model
{
    use BelongsToAdmin, HasFactory;

    protected $fillable = [
        'admin_id',
        'slug',
        'page_name',
        'support_phone',
        'guide_text',
        'guide_video_url',
        'logo_path',
        'require_otp',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'require_otp' => 'boolean',
            'status' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SelfRegistrationLanding $landing) {
            if (empty($landing->slug)) {
                $landing->slug = Str::lower(Str::random(8));
            }
        });
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    public function sellingPackages(): HasMany
    {
        return $this->hasMany(SellingPackage::class, 'admin_id', 'admin_id')->where('status', true);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::url($this->logo_path) : null;
    }

    public function publicUrl(): string
    {
        return url('/r/'.$this->slug);
    }
}
