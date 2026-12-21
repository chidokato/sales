<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_home_visibility', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->primary();
            $table->boolean('visible');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_home_visibility');
    }
};
