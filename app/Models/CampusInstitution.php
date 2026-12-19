<?php

namespace App\Models;

use Database\Factories\CampusInstitutionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CampusInstitution extends Model
{
    /** @use HasFactory<CampusInstitutionFactory> */
    use HasFactory;

    protected $fillable = [
        'slug',
        'label',
        'description',
        'logo_key',
        'logo_path',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function logoUrl(): ?string
    {
        if (filled($this->logo_path)) {
            return Storage::disk('public')->url($this->logo_path);
        }

        if (blank($this->logo_key)) {
            return null;
        }

        foreach (['webp', 'png', 'jpg', 'jpeg', 'svg'] as $extension) {
            $path = 'campus/institutions/'.$this->logo_key.'.'.$extension;

            if (Storage::disk('public')->exists($path)) {
                return Storage::disk('public')->url($path);
            }
        }

        return null;
    }
}
