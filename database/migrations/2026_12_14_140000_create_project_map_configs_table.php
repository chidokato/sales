<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_map_configs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id')->unique();
            $table->decimal('longitude', 11, 8)->default(105.78850000);
            $table->decimal('latitude', 10, 8)->default(20.99650000);
            $table->float('altitude')->default(0);
            $table->float('rotation_x')->default(90);
            $table->float('rotation_y')->default(0);
            $table->float('rotation_z')->default(0);
            $table->float('scale')->default(1);
            $table->float('default_zoom')->default(16.2);
            $table->float('default_pitch')->default(60);
            $table->float('default_bearing')->default(-20);
            $table->string('model_3d_path')->nullable();
            $table->json('exclude_osm_bbox')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_map_configs');
    }
};
