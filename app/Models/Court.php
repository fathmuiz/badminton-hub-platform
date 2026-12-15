<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'price_per_hour', 'description', 'image', 'is_active'])]
class Court extends Model
{
    public const PRICE_PER_HOUR = 55000;

    public const ALLOWED_NAMES = ['Lapangan Merah', 'Lapangan Hijau', 'Lapangan Biru'];

    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_per_hour' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Transform court model for Blade & Alpine frontend consumption.
     *
     * @return array{id: int|null, name: string, pricePerHour: int, description: string, image: string, fallbackImage: string, color: string, isActive: bool}
     */
    public function toFrontendArray(): array
    {
        $color = $this->colorName();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'pricePerHour' => self::PRICE_PER_HOUR,
            'description' => $this->description ?? '',
            'image' => $this->resolveImagePath($color),
            'fallbackImage' => $this->fallbackImagePath($color),
            'color' => $color,
            'isActive' => (bool) $this->is_active,
        ];
    }

    private function resolveImagePath(string $color): string
    {
        $courtPhoto = "/images/courts/lapangan-{$color}.jpg";

        if ($this->publicImageExists($courtPhoto)) {
            return $courtPhoto;
        }

        $image = trim((string) $this->image);
        if ($image !== '') {
            $scheme = parse_url($image, PHP_URL_SCHEME);
            if (filter_var($image, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)) {
                return $image;
            }

            if ($this->publicImageExists($image)) {
                return '/' . ltrim($image, '/');
            }
        }

        return $this->fallbackImagePath($color);
    }

    private function fallbackImagePath(string $color): string
    {
        return "/images/courts/lapangan-{$color}.svg";
    }

    private function publicImageExists(string $imagePath): bool
    {
        $relativePath = ltrim($imagePath, '/');

        return $relativePath !== ''
            && ! str_contains($relativePath, '..')
            && is_file(public_path($relativePath));
    }

    private function colorName(): string
    {
        $name = mb_strtolower((string) $this->name);

        return match (true) {
            str_contains($name, 'merah'), str_contains($name, 'red') => 'merah',
            str_contains($name, 'hijau'), str_contains($name, 'green') => 'hijau',
            str_contains($name, 'biru'), str_contains($name, 'blue') => 'biru',
            default => 'merah',
        };
    }
}
