<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectMapConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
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
        'exclude_osm_bbox',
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
        'exclude_osm_bbox' => 'array',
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
}
