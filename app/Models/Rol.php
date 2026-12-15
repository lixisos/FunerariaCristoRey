<?php

namespace App\Models;

use App\Traits\HasOpaqueRouteKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rol extends Model
{
    use HasOpaqueRouteKey, SoftDeletes;

    protected $table = 'roles';

    protected $fillable = ['nombre', 'slug', 'descripcion', 'estado_rol'];

    public function usuarios()
    {
        return $this->hasMany(User::class, 'rol_id');
    }
}
