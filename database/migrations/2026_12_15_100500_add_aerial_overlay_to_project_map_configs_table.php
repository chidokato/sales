<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_map_configs', function (Blueprint $table) {
            $table->string('map_type', 30)->default('3d_model')->after('project_id');
            $table->string('overlay_image_path', 500)->nullable()->after('model_3d_path');
            $table->decimal('overlay_width_m', 10, 2)->default(800)->after('overlay_image_path');
            $table->decimal('overlay_height_m', 10, 2)->nullable()->after('overlay_width_m');
            $table->decimal('overlay_opacity', 4, 2)->default(0.90)->after('overlay_height_m');
        });
    }

    public function down(): void
    {
        Schema::table('project_map_configs', function (Blueprint $table) {
            $table->dropColumn([
                'map_type',
                'overlay_image_path',
                'overlay_width_m',
                'overlay_height_m',
                'overlay_opacity',
            ]);
        });
    }
};
