<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name');
            $t->string('short_name');
            $t->string('address');
            $t->string('phone', 40)->nullable();
            $t->string('whatsapp', 20)->nullable();
            $t->string('alert_email')->nullable();          // optional shared inbox for new-order alerts
            $t->unsignedInteger('delivery_fee_ngn')->default(0);
            $t->boolean('is_open')->default(true);          // shown as open on the site
            $t->boolean('accepts_orders')->default(true);   // master pause switch
            $t->json('opening_hours')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
