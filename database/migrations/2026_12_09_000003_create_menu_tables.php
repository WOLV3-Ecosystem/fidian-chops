<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('title');
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->unsignedInteger('base_price_ngn');              // lowest / default price
            $t->unsignedInteger('range_max_ngn')->nullable();   // set when the dish is sold in sizes
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->unique(['category_id', 'name']);
        });

        Schema::create('menu_item_sizes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->string('label');
            $t->unsignedInteger('price_ngn');
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
            $t->unique(['menu_item_id', 'label']);
        });

        // What each branch sells: listed = on this branch's menu, available = not sold out.
        Schema::create('branch_menu_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->boolean('is_listed')->default(true);
            $t->boolean('is_available')->default(true);
            $t->unsignedInteger('price_override_ngn')->nullable();
            $t->timestamps();
            $t->unique(['branch_id', 'menu_item_id']);
        });

        Schema::create('price_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('old_price_ngn');
            $t->unsignedInteger('new_price_ngn');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['price_histories', 'branch_menu_items', 'menu_item_sizes', 'menu_items', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
