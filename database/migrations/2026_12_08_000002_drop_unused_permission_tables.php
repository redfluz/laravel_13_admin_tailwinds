<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['role_has_permissions', 'model_has_permissions', 'model_has_roles', 'permissions'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    public function down(): void {}
};
