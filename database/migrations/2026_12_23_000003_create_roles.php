<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array ROLES = ['central-admin', 'owner'];

    /**
     * As duas tabelas nasceram com tenant_id obrigatório, que o spatie não preenche: nenhum papel podia
     * ser gravado. O papel vale para a instalação inteira; o negócio está em users.tenant_id.
     */
    public function up(): void
    {
        foreach (['roles', 'model_has_roles'] as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->unsignedBigInteger('tenant_id')->default(0)->change();
            });
        }

        foreach (self::ROLES as $role) {
            DB::table('roles')->insert([
                'name' => $role,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('roles')->whereIn('name', self::ROLES)->where('guard_name', 'web')->delete();
    }
};
