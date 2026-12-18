<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectMapLot extends Model
{
    public $timestamps = false;

    protected $casts = ['payload' => 'array'];

    public function replacePayload(array $lot): void
    {
        $this->code = isset($lot['code']) ? mb_substr((string) $lot['code'], 0, 255) : null;
        $this->payload = $lot;
        $this->save();
    }
}
