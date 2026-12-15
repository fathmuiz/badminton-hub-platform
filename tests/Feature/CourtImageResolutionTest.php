<?php

namespace Tests\Feature;

use App\Models\Court;
use Tests\TestCase;

class CourtImageResolutionTest extends TestCase
{
    public function test_each_standard_court_has_an_existing_color_matched_fallback_image(): void
    {
        $courts = [
            'Lapangan Merah' => '/images/courts/lapangan-merah.svg',
            'Lapangan Hijau' => '/images/courts/lapangan-hijau.svg',
            'Lapangan Biru' => '/images/courts/lapangan-biru.svg',
        ];

        foreach ($courts as $name => $fallbackImage) {
            $court = new Court([
                'name' => $name,
                'image' => '/images/courts/foto-belum-tersedia.jpg',
            ]);
            $presentation = $court->toFrontendArray();

            $this->assertSame($fallbackImage, $presentation['fallbackImage']);
            $this->assertSame($fallbackImage, $presentation['image']);
            $this->assertFileExists(public_path(ltrim($fallbackImage, '/')));
        }
    }
}
