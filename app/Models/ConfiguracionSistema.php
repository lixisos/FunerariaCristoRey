<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionSistema extends Model
{
    protected $table = 'configuraciones_sistema';

    protected $fillable = ['clave', 'valor'];

    public const VALORES_PREDETERMINADOS = [
        'razon_social' => 'Servicios Funerarios Cristo Rey SpA',
        'direccion_salon' => 'Calle Manuel Blanco #412, Temuco, Región de La Araucanía',
        'telefono_whatsapp' => '+56 9 8765 4321',
        'correo_contacto' => '',
        'capacidad_salon' => '24',
        'lote_santiago' => '24',
        'umbral_stock_critico' => '2',
    ];

    /**
     * @return array<string, string>
     */
    public static function valoresConPredeterminados(): array
    {
        $valores = array_replace(
            self::VALORES_PREDETERMINADOS,
            static::query()->pluck('valor', 'clave')->all()
        );

        foreach (self::VALORES_PREDETERMINADOS as $clave => $predeterminado) {
            if ($valores[$clave] === null || $valores[$clave] === '') {
                $valores[$clave] = $predeterminado;
            }
        }

        return $valores;
    }

    public static function valor(string $clave): ?string
    {
        $valores = static::valoresConPredeterminados();

        return $valores[$clave] ?? null;
    }
}
