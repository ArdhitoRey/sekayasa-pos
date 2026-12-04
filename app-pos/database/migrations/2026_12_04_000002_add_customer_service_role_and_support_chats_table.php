<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('superadmin', 'owner', 'admin', 'cashier', 'customer_service') NOT NULL DEFAULT 'owner'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 32)->default('owner')->change();
            });
        }

        Schema::create('support_chats', function (Blueprint $table) {
            $table->id();
            $table->string('session_token', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $table->string('visitor_name', 120)->nullable();
            $table->string('visitor_contact', 120)->nullable();
            $table->string('subject', 200)->nullable();
            $table->string('source_page', 120)->nullable();
            $table->string('status', 24)->default('bot')->index(); // bot, waiting_cs, active_cs, resolved
            $table->foreignId('assigned_cs_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('unread_for_cs')->default(0);
            $table->unsignedInteger('unread_for_visitor')->default(0);
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('support_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_chat_id')->constrained('support_chats')->cascadeOnDelete();
            $table->string('sender_type', 24); // visitor, bot, customer_service
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_name', 120);
            $table->text('message');
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_chat_messages');
        Schema::dropIfExists('support_chats');

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE users SET role = 'admin' WHERE role = 'customer_service'");
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('superadmin', 'owner', 'admin', 'cashier') NOT NULL DEFAULT 'owner'");
        }
    }
};
