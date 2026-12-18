<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('cashier')->after('password');
            $t->foreignId('branch_id')->nullable()->after('role')->constrained('branches')->restrictOnDelete();
            $t->boolean('is_active')->default(true)->after('branch_id');
            $t->timestamp('last_login_at')->nullable();
            $t->index(['branch_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex(['branch_id', 'role']);
            $t->dropConstrainedForeignId('branch_id');
            $t->dropColumn(['role', 'is_active', 'last_login_at']);
        });
    }
};
