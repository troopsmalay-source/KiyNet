<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ROLES = [
        ['owner', 'Owner'],
        ['finance', 'Finance'],
        ['admin_kantor', 'Admin Kantor'],
        ['teknisi', 'Teknisi'],
        ['customer', 'Customer'],
        ['network_operator', 'Network Operator'],
    ];

    public function up(): void
    {
        foreach (self::ROLES as [$name, $label]) {
            DB::table('roles')->insertOrIgnore([
                'name' => $name,
                'label' => $label,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $names = array_column(self::ROLES, 0);
        DB::table('users')->whereIn('role_id', fn ($q) => $q->select('id')->from('roles')->whereIn('name', $names))->update(['role_id' => null]);
        DB::table('roles')->whereIn('name', $names)->delete();
    }
};
