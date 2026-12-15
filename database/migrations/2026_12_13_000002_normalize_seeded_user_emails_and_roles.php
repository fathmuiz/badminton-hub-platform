<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Normalize built-in account emails and retire the legacy owner role.
     */
    public function up(): void
    {
        $defaultEmailMappings = [
            'pelanggan@lebahbadminton.id' => 'andi.pratama@gmail.com',
            'admin@lebahbadminton.id' => 'admin.lebahbadminton@gmail.com',
            'owner@lebahbadminton.id' => 'hendra.wijaya@gmail.com',
            'budi@example.com' => 'budi.santoso@gmail.com',
            'siti@example.com' => 'siti.rahayu@gmail.com',
            'ahmad@example.com' => 'ahmad.fauzi@gmail.com',
            'diana@example.com' => 'diana.putri@gmail.com',
            'rizky@example.com' => 'rizky.pratama@gmail.com',
            'lina@example.com' => 'lina.susanti@gmail.com',
        ];

        foreach ($defaultEmailMappings as $oldEmail => $gmailAddress) {
            DB::table('users')
                ->where('email', $oldEmail)
                ->update(['email' => $gmailAddress]);
        }

        DB::table('users')
            ->where('role', 'owner')
            ->update(['role' => 'admin']);
    }

    /**
     * Keep normalized account data and retired roles unchanged if this migration is rolled back.
     */
    public function down(): void
    {
    }
};