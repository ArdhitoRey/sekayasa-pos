<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (!Schema::hasColumn('expenses', 'cost_group')) {
                    $table->string('cost_group', 40)->nullable()->after('category');
                }
                if (!Schema::hasColumn('expenses', 'payment_source')) {
                    $table->string('payment_source', 20)->default('cash')->after('amount');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (Schema::hasColumn('expenses', 'cost_group')) {
                    $table->dropColumn('cost_group');
                }
                if (Schema::hasColumn('expenses', 'payment_source')) {
                    $table->dropColumn('payment_source');
                }
            });
        }
    }
};
