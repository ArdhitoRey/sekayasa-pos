<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'province')) {
                $table->string('province', 100)->nullable()->after('job_title');
            }
            if (!Schema::hasColumn('users', 'city')) {
                $table->string('city', 100)->nullable()->after('province');
            }
            if (!Schema::hasColumn('users', 'postal_code')) {
                $table->string('postal_code', 10)->nullable()->after('city');
            }
            if (!Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable()->after('postal_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('users', 'province') ? 'province' : null,
                Schema::hasColumn('users', 'city') ? 'city' : null,
                Schema::hasColumn('users', 'postal_code') ? 'postal_code' : null,
                Schema::hasColumn('users', 'address') ? 'address' : null,
            ]);
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
