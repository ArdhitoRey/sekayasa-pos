<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            if (!Schema::hasColumn('businesses', 'pos_focus_mode')) {
                $table->string('pos_focus_mode', 20)->default('both')->after('service_type');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'item_type')) {
                $table->string('item_type', 20)->default('product')->after('name');
            }
            if (!Schema::hasColumn('products', 'uses_recipe')) {
                $table->boolean('uses_recipe')->default(false)->after('item_type');
            }
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            if (!Schema::hasColumn('transaction_items', 'item_type')) {
                $table->string('item_type', 20)->default('product')->after('product_name');
            }
            if (!Schema::hasColumn('transaction_items', 'recipe_snapshot')) {
                $table->json('recipe_snapshot')->nullable()->after('subtotal');
            }
        });

        if (!Schema::hasTable('ingredients')) {
            Schema::create('ingredients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
                $table->string('name');
                $table->string('sku', 50)->nullable();
                $table->string('unit_name', 30)->default('gram');
                $table->decimal('cost_per_unit', 12, 4)->default(0);
                $table->decimal('min_stock_alert', 12, 3)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['business_id', 'is_active']);
            });
        }

        if (!Schema::hasTable('ingredient_inventories')) {
            Schema::create('ingredient_inventories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->foreignId('ingredient_id')->constrained('ingredients')->cascadeOnDelete();
                $table->decimal('stock_quantity', 12, 3)->default(0);
                $table->timestamps();

                $table->unique(['outlet_id', 'ingredient_id']);
            });
        }

        if (!Schema::hasTable('ingredient_movements')) {
            Schema::create('ingredient_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
                $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
                $table->foreignId('ingredient_id')->constrained('ingredients')->cascadeOnDelete();
                $table->string('type', 30); // adjustment_add, adjustment_sub, waste, sale, void
                $table->decimal('quantity_before', 12, 3);
                $table->decimal('quantity_change', 12, 3);
                $table->decimal('quantity_after', 12, 3);
                $table->string('reason')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('product_recipes')) {
            Schema::create('product_recipes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('ingredient_id')->constrained('ingredients')->cascadeOnDelete();
                $table->decimal('quantity_required', 12, 3);
                $table->timestamps();

                $table->unique(['product_id', 'ingredient_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_recipes');
        Schema::dropIfExists('ingredient_movements');
        Schema::dropIfExists('ingredient_inventories');
        Schema::dropIfExists('ingredients');

        Schema::table('transaction_items', function (Blueprint $table) {
            if (Schema::hasColumn('transaction_items', 'recipe_snapshot')) {
                $table->dropColumn('recipe_snapshot');
            }
            if (Schema::hasColumn('transaction_items', 'item_type')) {
                $table->dropColumn('item_type');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'uses_recipe')) {
                $table->dropColumn('uses_recipe');
            }
            if (Schema::hasColumn('products', 'item_type')) {
                $table->dropColumn('item_type');
            }
        });

        Schema::table('businesses', function (Blueprint $table) {
            if (Schema::hasColumn('businesses', 'pos_focus_mode')) {
                $table->dropColumn('pos_focus_mode');
            }
        });
    }
};
