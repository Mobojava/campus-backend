<?php

namespace App\Models;

use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    protected $fillable = ['name', 'guard_name', 'label', 'description', 'is_preset'];

    protected function casts(): array
    {
        return [
            'is_preset' => 'boolean',
        ];
    }

    public function displayName(): string
    {
        return $this->label ?: $this->name;
    }

    public function isSuperAdmin(): bool
    {
        return $this->name === 'super_admin';
    }
}
