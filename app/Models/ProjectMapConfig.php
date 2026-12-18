<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProjectMapConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'folder_path',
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
        'plan_2d_image_path',
        'overlay_width_m',
        'overlay_height_m',
        'overlay_opacity',
        'exclude_osm_bbox',
        'zones',
        'ui_settings',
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
        'ui_settings' => 'array',
        'is_active' => 'boolean',
    ];

    public function lots()
    {
        return $this->hasMany(ProjectMapLot::class, 'map_config_id')->orderBy('position');
    }

    public function settingsForMap(): array
    {
        $amenities = $this->featuresOfKind('amenity')->pluck('payload');
        return array_replace($this->ui_settings ?? [], [
            'lots_3d' => $this->exists ? $this->lots()->pluck('payload')->all() : [],
            'pois' => $this->featurePayloads('poi'),
            'amenity_images' => $amenities->pluck('perspective_image', 'code')->all(),
            'numbered_amenities' => $amenities->map(fn ($item) => [$item['code'], $item['name'], $item['points']])->all(),
        ]);
    }

    public function featuresOfKind(string $kind)
    {
        return $this->hasMany(ProjectMapFeature::class, 'map_config_id')
            ->where('kind', $kind)->orderBy('position');
    }

    public function featurePayloads(string $kind): array
    {
        if (!$this->exists) {
            return [];
        }
        return $this->featuresOfKind($kind)->get()->map(fn ($row) => array_replace(
            $row->payload, ['_feature_code' => $row->code]
        ))->all();
    }

    public function featureSignature(): string
    {
        return hash('sha256', serialize([
            $this->featurePayloads('zone'), $this->featurePayloads('poi'), $this->featurePayloads('amenity'),
        ]));
    }

    public function syncSpatialFeatures(string $kind, array $features): void
    {
        $relation = $this->featuresOfKind($kind);
        $existing = $relation->get()->keyBy('position');
        $existingCodes = $existing->pluck('code')->flip();
        foreach (array_values($features) as $position => $feature) {
            $code = $feature['_feature_code'] ?? '';
            if (!is_string($code) || !$existingCodes->has($code)) {
                $code = strtoupper($kind) . '-' . Str::ulid();
            }
            $existingCodes->forget($code);
            unset($feature['_feature_code']);
            $row = $existing->get($position) ?? new ProjectMapFeature;
            $row->map_config_id = $this->id;
            $row->position = $position;
            $row->kind = $kind;
            $row->code = $code;
            $row->replacePayload($feature);
        }
        $relation->where('position', '>=', count($features))->delete();
    }

    public function syncLots(array $lots): void
    {
        $rows = [];
        foreach (array_values($lots) as $position => $lot) {
            $rows[] = [
                'map_config_id' => $this->id,
                'position' => $position,
                'code' => isset($lot['code']) ? mb_substr((string) $lot['code'], 0, 255) : null,
                'payload' => json_encode($lot, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
            ];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            $this->lots()->upsert($chunk, ['map_config_id', 'position'], ['code', 'payload']);
        }
        $this->lots()->where('position', '>=', count($rows))->delete();
    }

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
     * Trả về URL công khai để tải ảnh mặt bằng 2D (tùy chọn khi chuyển chế độ 2D).
     */
    public function getPlan2dImageUrlAttribute(): ?string
    {
        if (empty($this->plan_2d_image_path)) {
            return null;
        }

        if (str_starts_with($this->plan_2d_image_path, 'http://') || str_starts_with($this->plan_2d_image_path, 'https://')) {
            return $this->plan_2d_image_path;
        }

        if (str_starts_with($this->plan_2d_image_path, 'maps3d_') || file_exists(public_path($this->plan_2d_image_path))) {
            return asset(ltrim($this->plan_2d_image_path, '/'));
        }

        return route('admin.unit-locators.media', ['path' => ltrim($this->plan_2d_image_path, '/')]);
    }

    /**
     * Sinh tên thư mục chuẩn cho Bản đồ 3D: map-3d/{id}-{slug}.
     */
    public function buildFolderPath(): string
    {
        $slug = Str::slug((string) ($this->name ?: ('ban-do-3d-' . $this->id)));
        if ($slug === '') {
            $slug = 'map-' . $this->id;
        }

        return 'map-3d/' . $this->id . '-' . $slug;
    }

    /**
     * Đảm bảo bản đồ có folder_path trong DB và thư mục vật lý đã được tạo trên disk public.
     */
    public function ensureFolderExists(): string
    {
        if (!$this->exists || !$this->id) {
            return '';
        }

        $folderPath = trim((string) $this->folder_path, '/\\');
        if ($folderPath === '') {
            $folderPath = $this->buildFolderPath();
            $this->folder_path = $folderPath;
            $this->saveQuietly();
        }

        if (!Storage::disk('public')->exists($folderPath)) {
            Storage::disk('public')->makeDirectory($folderPath);
        }

        return $folderPath;
    }

    /**
     * Đường dẫn đầy đủ trên hệ thống tệp tới thư mục của Bản đồ 3D.
     */
    public function getFullFolderPathAttribute(): ?string
    {
        if (empty($this->folder_path)) {
            return null;
        }

        return public_path('media/' . ltrim($this->folder_path, '/\\'));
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
