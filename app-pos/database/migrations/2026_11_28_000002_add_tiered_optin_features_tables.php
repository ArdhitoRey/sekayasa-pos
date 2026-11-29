<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained('cashier_shifts')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20)->default('expense'); // expense, cash_in, cash_out
            $table->string('category', 80)->default('Operasional');
            $table->decimal('amount', 12, 2);
            $table->string('description');
            $table->date('expense_date');
            $table->string('reference_no', 60)->nullable();
            $table->timestamps();

            $table->index(['business_id', 'outlet_id', 'expense_date']);
        });

        Schema::create('product_wholesale_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('min_qty');
            $table->decimal('unit_price', 12, 2);
            $table->timestamps();

            $table->unique(['product_id', 'min_qty']);
        });

        Schema::table('outlets', function (Blueprint $table) {
            $table->decimal('service_charge_percentage', 5, 2)->default(0)->after('tax_percentage');
            $table->string('rounding_mode', 20)->default('none')->after('service_charge_percentage'); // none, nearest_100, nearest_500
        });

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('service_commission_rate', 5, 2)->default(0)->after('job_title');
        });

        Schema::table('cashier_shifts', function (Blueprint $table) {
            $table->decimal('cash_in_total', 12, 2)->default(0)->after('non_cash_sales_total');
            $table->decimal('cash_out_total', 12, 2)->default(0)->after('cash_in_total');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->integer('queue_number')->nullable()->after('invoice_number');
            $table->decimal('service_charge_amount', 12, 2)->default(0)->after('tax_amount');
            $table->decimal('rounding_amount', 12, 2)->default(0)->after('service_charge_amount');
            $table->decimal('paid_total', 12, 2)->default(0)->after('total_amount');
            $table->decimal('due_amount', 12, 2)->default(0)->after('paid_total');
            $table->string('receivable_status', 20)->default('settled')->after('payment_status'); // settled, partial, unpaid
            $table->date('receivable_due_date')->nullable()->after('receivable_status');
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->foreignId('performed_by_user_id')->nullable()->after('product_id')->constrained('users')->nullOnDelete();
            $table->decimal('commission_rate', 5, 2)->default(0)->after('performed_by_user_id');
            $table->decimal('commission_amount', 12, 2)->default(0)->after('commission_rate');
            $table->boolean('wholesale_applied')->default(false)->after('commission_amount');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('payment_type', 20)->default('checkout')->after('reference_number'); // checkout, installment
            $table->foreignId('collected_by_user_id')->nullable()->after('payment_type')->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable()->after('collected_by_user_id');
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
            $table->decimal('quantity', 12, 3)->change();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->string('target_type', 20)->default('product')->after('purchase_id'); // product, ingredient
            $table->foreignId('ingredient_id')->nullable()->after('product_id')->constrained('ingredients')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropForeign(['ingredient_id']);
            $table->dropColumn(['target_type', 'ingredient_id']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['collected_by_user_id']);
            $table->dropColumn(['payment_type', 'collected_by_user_id', 'notes']);
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropForeign(['performed_by_user_id']);
            $table->dropColumn(['performed_by_user_id', 'commission_rate', 'commission_amount', 'wholesale_applied']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'queue_number',
                'service_charge_amount',
                'rounding_amount',
                'paid_total',
                'due_amount',
                'receivable_status',
                'receivable_due_date',
            ]);
        });

        Schema::table('cashier_shifts', function (Blueprint $table) {
            $table->dropColumn(['cash_in_total', 'cash_out_total']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('service_commission_rate');
        });

        Schema::table('outlets', function (Blueprint $table) {
            $table->dropColumn(['service_charge_percentage', 'rounding_mode']);
        });

        Schema::dropIfExists('product_wholesale_tiers');
        Schema::dropIfExists('expenses');
    }
};
