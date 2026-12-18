<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('project_map_features')) {
            Schema::create('project_map_features', function (Blueprint $table) {
                $table->id();
                $table->foreignId('map_config_id')->constrained('project_map_configs')->cascadeOnDelete();
                $table->string('kind', 16);
                $table->unsignedInteger('position');
                $table->string('code', 255);
                $table->json('payload');
                $table->unique(['map_config_id', 'kind', 'position']);
                $table->index(['map_config_id', 'kind', 'code']);
            });
        }

        DB::table('project_map_configs')->select('id', 'zones', 'ui_settings')->chunkById(25, function ($maps) {
            foreach ($maps as $map) {
                $settings = json_decode($map->ui_settings ?? '{}', true, 512, JSON_THROW_ON_ERROR);
                $zones = json_decode($map->zones ?? '[]', true, 512, JSON_THROW_ON_ERROR);
                $groups = ['zone' => $zones ?? [], 'poi' => $settings['pois'] ?? [], 'amenity' => []];
                $definitions = (int) $map->id === 3 ? config('map_amenities') : [];
                foreach ($definitions as [$code, $name, $points]) {
                    $groups['amenity'][] = [
                        'code' => $code, 'name' => $name, 'points' => $points,
                        'perspective_image' => $settings['amenity_images'][$code] ?? '',
                    ];
                }
                foreach ($groups as $kind => $features) {
                    $rows = [];
                    foreach (array_values($features) as $position => $feature) {
                        $rows[] = [
                            'map_config_id' => $map->id, 'kind' => $kind, 'position' => $position,
                            'code' => $kind === 'amenity' ? $feature['code'] : strtoupper($kind) . '-' . ($position + 1),
                            'payload' => json_encode($feature, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                        ];
                    }
                    foreach (array_chunk($rows, 100) as $chunk) {
                        DB::table('project_map_features')->upsert($chunk, ['map_config_id', 'kind', 'position'], ['code', 'payload']);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Export current map features before removing project_map_features.');
    }
};
