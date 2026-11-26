<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('coach_reviews')) {
            Schema::create('coach_reviews', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('coach_id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedTinyInteger('rating'); // 1 sampai 5 bintang
                $table->text('ulasan')->nullable();
                $table->text('balasan_admin')->nullable();
                $table->timestamp('dibalas_pada')->nullable();
                $table->timestamps();

                $table->unique(['coach_id', 'user_id']);
                $table->index('coach_id');
                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('coach_reviews');
    }
};