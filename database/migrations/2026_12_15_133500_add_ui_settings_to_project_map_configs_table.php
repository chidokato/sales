<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_map_configs', function (Blueprint $table) {
            if (!Schema::hasColumn('project_map_configs', 'plan_2d_image_path')) {
                $table->string('plan_2d_image_path')->nullable()->after('overlay_image_path');
            }
            if (!Schema::hasColumn('project_map_configs', 'ui_settings')) {
                $table->json('ui_settings')->nullable()->after('zones');
            }
        });
    }

    public function down(): void
    {
        Schema::table('project_map_configs', function (Blueprint $table) {
            if (Schema::hasColumn('project_map_configs', 'ui_settings')) {
                $table->dropColumn('ui_settings');
            }
            if (Schema::hasColumn('project_map_configs', 'plan_2d_image_path')) {
                $table->dropColumn('plan_2d_image_path');
            }
        });
    }
};
