<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('project_map_lots')) {
            Schema::create('project_map_lots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('map_config_id')->constrained('project_map_configs')->cascadeOnDelete();
                $table->unsignedInteger('position');
                $table->string('code', 255)->nullable();
                $table->json('payload');
                $table->unique(['map_config_id', 'position']);
                $table->index(['map_config_id', 'code']);
            });
        }

        DB::table('project_map_configs')->select('id', 'ui_settings')->chunkById(25, function ($maps) {
            foreach ($maps as $map) {
                $settings = json_decode($map->ui_settings ?? '{}', true, 512, JSON_THROW_ON_ERROR);
                $rows = [];
                foreach (array_values($settings['lots_3d'] ?? []) as $position => $lot) {
                    $rows[] = [
                        'map_config_id' => $map->id,
                        'position' => $position,
                        'code' => isset($lot['code']) ? mb_substr((string) $lot['code'], 0, 255) : null,
                        'payload' => json_encode($lot, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                    ];
                }
                foreach (array_chunk($rows, 100) as $chunk) {
                    DB::table('project_map_lots')->upsert($chunk, ['map_config_id', 'position'], ['code', 'payload']);
                }
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Export current map lots before removing project_map_lots.');
    }
};
