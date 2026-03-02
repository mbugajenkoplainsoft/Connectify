<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interest_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->notNull();
            $table->string('definition', 100)->nullable();
            $table->tinyInteger('approval_status')->notNull(); // 1 or 0 based on diagram
            $table->foreignId('category_id')->nullable()->constrained('interest_categories')->onDelete('set null');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interest_tags');
    }
};