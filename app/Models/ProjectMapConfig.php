<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProjectMapConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'map_type',
        'longitude',
        'latitude',
        'altitude',
        'rotation_x',
        'rotation_y',
        'rotation_z',
        'scale',
        'default_zoom',
        'default_pitch',
        'default_bearing',
        'model_3d_path',
        'overlay_image_path',
        'overlay_width_m',
        'overlay_height_m',
        'overlay_opacity',
        'exclude_osm_bbox',
        'zones',
        'is_active',
    ];

    protected $casts = [
        'project_id' => 'integer',
        'longitude' => 'float',
        'latitude' => 'float',
        'altitude' => 'float',
        'rotation_x' => 'float',
        'rotation_y' => 'float',
        'rotation_z' => 'float',
        'scale' => 'float',
        'default_zoom' => 'float',
        'default_pitch' => 'float',
        'default_bearing' => 'float',
        'overlay_width_m' => 'float',
        'overlay_height_m' => 'float',
        'overlay_opacity' => 'float',
        'exclude_osm_bbox' => 'array',
        'zones' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Trả về URL công khai để tải file mô hình 3D (.glb/.gltf).
     */
    public function getModelUrlAttribute(): ?string
    {
        if (empty($this->model_3d_path)) {
            return null;
        }

        if (str_starts_with($this->model_3d_path, 'http://') || str_starts_with($this->model_3d_path, 'https://')) {
            return $this->model_3d_path;
        }

        return route('admin.unit-locators.media', ['path' => ltrim($this->model_3d_path, '/')]);
    }

    /**
     * Trả về URL công khai để tải ảnh mặt bằng tổng thể từ trên cao.
     */
    public function getOverlayImageUrlAttribute(): ?string
    {
        if (empty($this->overlay_image_path)) {
            return null;
        }

        if (str_starts_with($this->overlay_image_path, 'http://') || str_starts_with($this->overlay_image_path, 'https://')) {
            return $this->overlay_image_path;
        }

        return route('admin.unit-locators.media', ['path' => ltrim($this->overlay_image_path, '/')]);
    }

    /**
     * Lấy Mapbox Access Token ưu tiên từ cấu hình Admin, fallback sang .env.
     */
    public static function getMapboxToken(): string
    {
        if (Storage::disk('local')->exists('mapbox_settings.json')) {
            $data = json_decode(Storage::disk('local')->get('mapbox_settings.json'), true);
            if (!empty($data['token'])) {
                return trim((string) $data['token']);
            }
        }

        return trim((string) config('services.mapbox.token', ''));
    }

    /**
     * Lưu Mapbox Access Token từ trang quản trị Admin.
     */
    public static function saveMapboxToken(?string $token): void
    {
        Storage::disk('local')->put('mapbox_settings.json', json_encode([
            'token' => trim((string) $token),
            'updated_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT));
    }
}
