<?php

namespace App\Models;

class ProjectMapFeature extends ProjectMapLot
{
    public function replacePayload(array $feature): void
    {
        $this->payload = $feature;
        $this->save();
    }
}
