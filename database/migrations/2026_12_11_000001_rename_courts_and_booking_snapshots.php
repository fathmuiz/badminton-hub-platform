<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $blueAppearance = [
            'description' => 'Karpet vinyl biru standar kompetisi dengan pencahayaan LED merata dan garis presisi.',
            'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.39.jpeg',
        ];
        $redAppearance = [
            'description' => 'Karpet vinyl merah berdaya cengkeram tinggi dengan jarak antar lapangan yang nyaman.',
            'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.37.jpeg',
        ];

        DB::table('courts')
            ->where('id', 1)
            ->where('description', $blueAppearance['description'])
            ->where('image', $blueAppearance['image'])
            ->update($redAppearance);

        DB::table('courts')
            ->where('id', 3)
            ->where('description', $redAppearance['description'])
            ->where('image', $redAppearance['image'])
            ->update($blueAppearance);

        $renamedCourts = [
            1 => ['Lapangan A', 'Lapangan Merah'],
            2 => ['Lapangan B', 'Lapangan Hijau'],
            3 => ['Lapangan C', 'Lapangan Biru'],
        ];

        foreach ($renamedCourts as $courtId => [$oldName, $newName]) {
            DB::table('courts')
                ->where('id', $courtId)
                ->where('name', $oldName)
                ->update(['name' => $newName]);

            DB::table('bookings')
                ->where('court_name', $oldName)
                ->update(['court_name' => $newName]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $blueAppearance = [
            'description' => 'Karpet vinyl biru standar kompetisi dengan pencahayaan LED merata dan garis presisi.',
            'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.39.jpeg',
        ];
        $redAppearance = [
            'description' => 'Karpet vinyl merah berdaya cengkeram tinggi dengan jarak antar lapangan yang nyaman.',
            'image' => '/images/WhatsApp_Image_2026-12-03_at_16.44.37.jpeg',
        ];

        DB::table('courts')
            ->where('id', 1)
            ->where('description', $redAppearance['description'])
            ->where('image', $redAppearance['image'])
            ->update($blueAppearance);

        DB::table('courts')
            ->where('id', 3)
            ->where('description', $blueAppearance['description'])
            ->where('image', $blueAppearance['image'])
            ->update($redAppearance);

        $renamedCourts = [
            1 => ['Lapangan Merah', 'Lapangan A'],
            2 => ['Lapangan Hijau', 'Lapangan B'],
            3 => ['Lapangan Biru', 'Lapangan C'],
        ];

        foreach ($renamedCourts as $courtId => [$newName, $oldName]) {
            DB::table('courts')
                ->where('id', $courtId)
                ->where('name', $newName)
                ->update(['name' => $oldName]);

            DB::table('bookings')
                ->where('court_name', $newName)
                ->update(['court_name' => $oldName]);
        }
    }
};
