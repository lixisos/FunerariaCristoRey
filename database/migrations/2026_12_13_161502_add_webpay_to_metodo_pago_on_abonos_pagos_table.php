<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const METODOS = [
        'EFECTIVO',
        'TRANSFERENCIA',
        'TARJETA_DEBITO',
        'TARJETA_CREDITO',
        'WEBPAY',
        'CONVENIO_DIRECTO',
    ];

    private const METODOS_SIN_WEBPAY = [
        'EFECTIVO',
        'TRANSFERENCIA',
        'TARJETA_DEBITO',
        'TARJETA_CREDITO',
        'CONVENIO_DIRECTO',
    ];

    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE abonos_pagos DROP CONSTRAINT IF EXISTS abonos_pagos_metodo_pago_check');
            DB::statement("ALTER TABLE abonos_pagos ADD CONSTRAINT abonos_pagos_metodo_pago_check CHECK (metodo_pago IN ('EFECTIVO', 'TRANSFERENCIA', 'TARJETA_DEBITO', 'TARJETA_CREDITO', 'WEBPAY', 'CONVENIO_DIRECTO'))");

            return;
        }

        Schema::table('abonos_pagos', function (Blueprint $table): void {
            $table->enum('metodo_pago', self::METODOS)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('abonos_pagos')->where('metodo_pago', 'WEBPAY')->exists()) {
            throw new RuntimeException('No se puede revertir Webpay mientras existan abonos Webpay registrados.');
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE abonos_pagos DROP CONSTRAINT IF EXISTS abonos_pagos_metodo_pago_check');
            DB::statement("ALTER TABLE abonos_pagos ADD CONSTRAINT abonos_pagos_metodo_pago_check CHECK (metodo_pago IN ('EFECTIVO', 'TRANSFERENCIA', 'TARJETA_DEBITO', 'TARJETA_CREDITO', 'CONVENIO_DIRECTO'))");

            return;
        }

        Schema::table('abonos_pagos', function (Blueprint $table): void {
            $table->enum('metodo_pago', self::METODOS_SIN_WEBPAY)->change();
        });
    }
};
