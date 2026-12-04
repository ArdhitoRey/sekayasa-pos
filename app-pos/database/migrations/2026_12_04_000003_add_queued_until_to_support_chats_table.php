<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_chats', function (Blueprint $table) {
            if (!Schema::hasColumn('support_chats', 'queued_until')) {
                $table->timestamp('queued_until')->nullable()->index()->after('last_message_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('support_chats', function (Blueprint $table) {
            if (Schema::hasColumn('support_chats', 'queued_until')) {
                $table->dropIndex(['queued_until']);
                $table->dropColumn('queued_until');
            }
        });
    }
};
