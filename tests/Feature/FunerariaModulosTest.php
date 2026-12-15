<?php

namespace Tests\Feature;

use App\Models\AbonoPago;
use App\Models\BitacoraAuditoria;
use App\Models\Cliente;
use App\Models\Condolencia;
use App\Models\ConvenioPrevisional;
use App\Models\DocumentoExpediente;
use App\Models\Expediente;
use App\Models\MovimientoInventario;
use App\Models\Rol;
use App\Models\Urna;
use App\Models\User;
use App\Models\Vehiculo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class FunerariaModulosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $chofer;

    private User $bodega;

    private User $finanzas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@cristorey.cl')->firstOrFail();
        $this->chofer = User::where('email', 'chofer@cristorey.cl')->firstOrFail();
        $this->bodega = User::where('email', 'bodega@cristorey.cl')->firstOrFail();
        $this->finanzas = User::where('email', 'finanzas@cristorey.cl')->firstOrFail();
    }

    public function test_public_and_authenticated_modules_render_their_real_views(): void
    {
        $this->get('/')->assertOk();
        $this->get('/catalogo')->assertOk();
        $this->get('/memorial/EXP-2026-0001')->assertOk();

        $viewsByRoute = [
            '/dashboard' => 'dashboard',
            '/urnas' => 'urnas.index',
            '/bodega' => 'urnas.bodega',
            '/vehiculos' => 'vehiculos.index',
            '/expedientes' => 'expedientes.index',
            '/calendario' => 'operaciones.calendario',
            '/clientes' => 'operaciones.clientes',
            '/fallecidos' => 'operaciones.fallecidos',
            '/finanzas' => 'finanzas.index',
            '/reportes' => 'reportes.index',
            '/cobranzas' => 'finanzas.cobranzas',
            '/convenios' => 'finanzas.convenios',
            '/documentos' => 'documentos.index',
            '/pdf-centro' => 'documentos.centro_pdf',
            '/condolencias' => 'documentos.condolencias',
            '/usuarios' => 'admin.usuarios',
            '/roles' => 'admin.roles',
            '/bitacora' => 'admin.bitacora',
            '/notificaciones' => 'admin.notificaciones',
            '/configuracion' => 'admin.configuracion',
        ];

        foreach ($viewsByRoute as $uri => $expectedView) {
            $this->actingAs($this->admin)
                ->get($uri)
                ->assertOk()
                ->assertViewIs($expectedView);
        }

        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Ver gráficos y reportes gerenciales completos')
            ->assertDontSee('Servicios por mes')
            ->assertDontSee('chartServiciosMes');

        $this->actingAs($this->admin)
            ->get(route('expedientes.show', Expediente::firstOrFail()))
            ->assertOk()
            ->assertViewIs('expedientes.show');
    }

    public function test_dashboard_exports_filtered_management_reports_and_rejects_reversed_dates(): void
    {
        $periodo = now()->toDateString();
        $urlExcel = URL::signedRoute('dashboard.exportar.excel', [
            'fecha_inicio' => $periodo,
            'fecha_fin' => $periodo,
        ]);

        $csvResponse = $this->actingAs($this->admin)->get($urlExcel);
        $csvResponse->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition');

        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('VENTAS MENSUALES', $csv);
        $this->assertStringContainsString('RANKING DE CLIENTES', $csv);
        $this->assertStringContainsString('CONVENIOS DEL PERIODO', $csv);
        $this->assertStringContainsString('EXP-2026-0001', $csv);
        $this->assertStringContainsString('DETALLE DE ABONOS', $csv);

        $csvFueraDelPeriodo = $this->get(URL::signedRoute('dashboard.exportar.excel', [
            'fecha_inicio' => now()->subYears(5)->toDateString(),
            'fecha_fin' => now()->subYears(5)->toDateString(),
        ]))->streamedContent();
        $this->assertStringNotContainsString('EXP-2026-0001', $csvFueraDelPeriodo);

        $this->get(URL::signedRoute('dashboard.exportar.pdf', [
            'fecha_inicio' => $periodo,
            'fecha_fin' => $periodo,
        ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(URL::signedRoute('dashboard.exportar.excel', [
            'fecha_inicio' => now()->addDay()->toDateString(),
            'fecha_fin' => $periodo,
        ]))
            ->assertSessionHasErrors('fecha_fin');
    }

    public function test_reports_module_is_role_restricted_and_reuses_filtered_exports(): void
    {
        $desde = now()->startOfMonth()->toDateString();
        $hasta = now()->toDateString();

        $this->actingAs($this->finanzas)
            ->get(route('reportes.index', ['desde' => $desde, 'hasta' => $hasta]))
            ->assertOk()
            ->assertViewIs('reportes.index')
            ->assertSee('Consolidado Mensual de Ventas y Cartera')
            ->assertSee('Cobertura IPS / AFP')
            ->assertSee('Servicios y Facturación por mes')
            ->assertSee('Distribución por Convenio Previsional')
            ->assertSee('Análisis de Ventas y Margen por Modelo de Urna')
            ->assertSee('Registro Detallado de Expedientes y Estado Financiero')
            ->assertSee('$1.070.000')
            ->assertSee(URL::signedRoute('reportes.exportar.csv', ['desde' => $desde, 'hasta' => $hasta]));

        $this->actingAs($this->bodega)
            ->get(route('reportes.index'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('reportes.index', [
                'desde' => now()->addDay()->toDateString(),
                'hasta' => $hasta,
            ]))
            ->assertSessionHasErrors('hasta');

        $csvResponse = $this->actingAs($this->admin)
            ->get(URL::signedRoute('reportes.exportar.csv', ['desde' => $desde, 'hasta' => $hasta]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString('EXP-2026-0001', $csvResponse->streamedContent());

        $this->actingAs($this->admin)
            ->get(URL::signedRoute('reportes.exportar.pdf', ['desde' => $desde, 'hasta' => $hasta]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_public_urna_hash_resolves_without_exposing_internal_price(): void
    {
        $urna = Urna::where('estado_urna', 'HABILITADO')->firstOrFail();
        $urna->update(['precio_compra' => 987654]);
        $urlPublica = route('publico.urna.hash', $urna->hash_publico);

        $this->assertSame(
            substr(hash('sha256', $urna->id.'|'.$urna->codigo_sku.'|'.config('app.key')), 0, 16),
            $urna->hash_publico
        );
        $this->assertStringContainsString("/catalogo/urna/{$urna->hash_publico}", $urlPublica);
        $this->assertStringNotContainsString("/catalogo/urna/{$urna->id}", $urlPublica);

        $this->get($urlPublica)
            ->assertOk()
            ->assertViewIs('publico.urna_detalle')
            ->assertSee($urna->modelo)
            ->assertDontSee('987.654');

        $this->get(route('publico.urna.hash', 'not-a-hash'))->assertNotFound();
    }

    public function test_opaque_route_keys_hide_ids_and_reject_unsigned_or_numeric_bindings(): void
    {
        $expediente = Expediente::firstOrFail();
        MovimientoInventario::create([
            'urna_id' => $expediente->urna_id,
            'tipo_movimiento' => 'AJUSTE_INVENTARIO',
            'cantidad' => 1,
            'origen' => 'Bodega',
            'destino' => 'Salón',
        ]);
        $routeKey = $expediente->getRouteKey();

        $models = [
            AbonoPago::firstOrFail(),
            $expediente,
            Urna::firstOrFail(),
            Cliente::firstOrFail(),
            $expediente->fallecido,
            Vehiculo::firstOrFail(),
            DocumentoExpediente::firstOrFail(),
            User::firstOrFail(),
            ConvenioPrevisional::firstOrFail(),
            Rol::firstOrFail(),
            Condolencia::firstOrFail(),
            MovimientoInventario::firstOrFail(),
            BitacoraAuditoria::firstOrFail(),
        ];

        foreach ($models as $model) {
            $this->assertMatchesRegularExpression('/\A[a-f0-9]{24}\z/', $model->getRouteKey());
            $this->assertNotSame((string) $model->id, $model->getRouteKey());
            $this->assertSame($model->getKey(), $model::resolveOpaqueKey($model->getRouteKey())?->getKey());
            $this->assertNull($model::resolveOpaqueKey((string) $model->id));

            $tokenAlterado = substr($model->getRouteKey(), 0, -1).($model->getRouteKey()[-1] === '0' ? '1' : '0');
            $this->assertNull($model::resolveOpaqueKey($tokenAlterado));
        }

        $this->assertSame(
            $expediente->id,
            (new Expediente)->resolveRouteBinding($expediente->folio, 'folio')?->id
        );

        $this->actingAs($this->admin)
            ->get('/expedientes/'.$expediente->id)
            ->assertNotFound();

        $firmaAlterada = substr($routeKey, 0, -1).($routeKey[-1] === '0' ? '1' : '0');
        $this->actingAs($this->admin)
            ->get('/expedientes/'.$firmaAlterada)
            ->assertNotFound();
    }

    public function test_numeric_ids_are_rejected_from_model_endpoints_and_filter_queries(): void
    {
        $expediente = Expediente::firstOrFail();
        $urna = Urna::firstOrFail();
        $abono = AbonoPago::firstOrFail();
        $cliente = Cliente::firstOrFail();
        $fallecido = $expediente->fallecido;
        $vehiculo = Vehiculo::firstOrFail();
        $documento = DocumentoExpediente::firstOrFail();
        $convenio = ConvenioPrevisional::firstOrFail();
        $condolencia = Condolencia::firstOrFail();
        $usuario = User::firstOrFail();
        $rol = Rol::firstOrFail();

        $numericEndpoints = [
            ['GET', '/expedientes/'.$expediente->id],
            ['GET', '/urnas/'.$urna->id.'/hoja-medidas'],
            ['PUT', '/urnas/'.$urna->id],
            ['DELETE', '/urnas/'.$urna->id],
            ['PATCH', '/vehiculos/'.$vehiculo->id.'/estado'],
            ['DELETE', '/vehiculos/'.$vehiculo->id],
            ['DELETE', '/clientes/'.$cliente->id],
            ['PUT', '/fallecidos/'.$fallecido->id],
            ['PATCH', '/finanzas/comprobantes/'.$abono->id.'/anular'],
            ['GET', '/finanzas/comprobantes/'.$abono->id.'/pdf'],
            ['PUT', '/convenios/'.$convenio->id],
            ['GET', '/convenios/'.$expediente->id.'/pdf'],
            ['GET', '/documentos/'.$documento->id.'/ver'],
            ['DELETE', '/documentos/'.$documento->id],
            ['PATCH', '/condolencias/'.$condolencia->id.'/toggle'],
            ['DELETE', '/condolencias/'.$condolencia->id],
            ['PUT', '/usuarios/'.$usuario->id],
            ['PATCH', '/usuarios/'.$usuario->id.'/rol'],
            ['PUT', '/roles/'.$rol->id],
        ];

        foreach ($numericEndpoints as [$method, $uri]) {
            $this->actingAs($this->admin)->call($method, $uri)->assertNotFound();
        }

        $numericFilters = [
            '/expedientes?convenio_id='.$convenio->id,
            '/bodega?urna_id='.$urna->id,
            '/documentos?expediente_id='.$expediente->id,
            '/condolencias?expediente_id='.$expediente->id,
            '/convenios?convenio_id='.$convenio->id,
            '/usuarios?rol_id='.$rol->id,
            '/bitacora?usuario_id='.$usuario->id,
        ];

        foreach ($numericFilters as $uri) {
            $this->actingAs($this->admin)->get($uri)->assertNotFound();
        }
    }

    public function test_webpay_sandbox_records_payment_and_blocks_direct_webpay_abonos(): void
    {
        $expediente = Expediente::firstOrFail();
        $saldoInicial = $expediente->saldo_pendiente;
        $monto = 125000;

        $this->actingAs($this->admin)
            ->get(route('finanzas.index'))
            ->assertOk()
            ->assertSee('Webpay Plus (Transbank)', false)
            ->assertSee(route('webpay.iniciar', $expediente), false);

        $inicioResponse = $this->actingAs($this->admin)->post(route('webpay.iniciar', $expediente), [
            'monto_abonado' => $monto,
        ]);
        $inicioResponse->assertRedirect();

        $checkoutUrl = $inicioResponse->headers->get('Location');
        $token = basename((string) parse_url($checkoutUrl, PHP_URL_PATH));

        $this->get(route('webpay.checkout', $token))
            ->assertOk()
            ->assertSee('Webpay Plus')
            ->assertSee($expediente->folio);

        $this->post(route('webpay.confirmar', $token), ['accion' => 'autorizar'])
            ->assertRedirect(route('finanzas.index'));

        $this->assertDatabaseHas('abonos_pagos', [
            'expediente_id' => $expediente->id,
            'metodo_pago' => 'WEBPAY',
            'monto_abonado' => $monto,
        ]);
        $this->assertDatabaseHas('bitacora_auditoria', [
            'tabla_afectada' => 'abonos_pagos',
            'accion' => 'PAGO_WEBPAY_AUTORIZADO',
        ]);
        $this->assertSame($saldoInicial - $monto, $expediente->fresh()->saldo_pendiente);

        $this->from(route('finanzas.index'))
            ->post(route('finanzas.abonos.store', $expediente), [
                'monto_abonado' => 1000,
                'metodo_pago' => 'WEBPAY',
            ])
            ->assertRedirect(route('finanzas.index'))
            ->assertSessionHas('error');
    }

    public function test_webpay_sandbox_works_in_production_without_environment_restrictions(): void
    {
        config(['app.env' => 'production']);

        $expediente = Expediente::firstOrFail();
        $saldoInicial = $expediente->saldo_pendiente;
        $response = $this->actingAs($this->admin)
            ->post(route('webpay.iniciar', $expediente), ['monto_abonado' => 1000]);
        $response->assertRedirect();

        $token = basename((string) parse_url($response->headers->get('Location'), PHP_URL_PATH));

        $this->get(route('webpay.checkout', $token))
            ->assertOk()
            ->assertSee('Simulación de sandbox');

        $this->post(route('webpay.confirmar', $token), ['accion' => 'autorizar'])
            ->assertRedirect(route('finanzas.index'));

        $this->assertDatabaseHas('abonos_pagos', [
            'expediente_id' => $expediente->id,
            'metodo_pago' => 'WEBPAY',
            'monto_abonado' => 1000,
        ]);
        $this->assertSame($saldoInicial - 1000, $expediente->fresh()->saldo_pendiente);
    }

    public function test_orphaned_expediente_records_are_excluded_from_related_views(): void
    {
        $expediente = Expediente::firstOrFail();
        $abono = AbonoPago::where('expediente_id', $expediente->id)->firstOrFail();
        $documento = DocumentoExpediente::where('expediente_id', $expediente->id)->firstOrFail();
        $condolencia = Condolencia::where('expediente_id', $expediente->id)->firstOrFail();

        $expediente->delete();

        $this->actingAs($this->admin)
            ->get(route('finanzas.index'))
            ->assertOk()
            ->assertDontSee($abono->folio_comprobante);

        $this->get(route('pdf.centro'))
            ->assertOk()
            ->assertDontSee($abono->folio_comprobante);

        $this->get(route('documentos.index'))
            ->assertOk()
            ->assertDontSee($documento->nombre_archivo);

        $this->get(route('condolencias.admin'))
            ->assertOk()
            ->assertDontSee($condolencia->mensaje);
    }

    public function test_navigation_groups_subpages_by_route_name_and_path(): void
    {
        $urlsByGroup = [
            route('expedientes.index') => 'op',
            route('bodega.index') => 'inv',
            route('finanzas.index') => 'fin',
            route('pdf.centro') => 'doc',
            route('usuarios.index') => 'adm',
        ];

        foreach ($urlsByGroup as $url => $group) {
            $this->actingAs($this->admin)
                ->get($url)
                ->assertOk()
                ->assertSee("activo: '{$group}'", false);
        }

        $pathsByGroup = [
            '/expedientes-legacy' => 'op',
            '/bodega-legacy' => 'inv',
            '/webpay-legacy' => 'fin',
            '/pdf-centro-legacy' => 'doc',
            '/notificaciones-legacy' => 'adm',
        ];

        foreach ($pathsByGroup as $index => $group) {
            Route::get($index, fn () => view('layouts.navigation'))
                ->middleware('auth')
                ->name('navigation.path.'.$group);

            $this->actingAs($this->admin)
                ->get($index)
                ->assertOk()
                ->assertSee("activo: '{$group}'", false);
        }
    }

    public function test_all_pdf_endpoints_return_valid_pdf_responses(): void
    {
        $expediente = Expediente::firstOrFail();
        $urna = Urna::firstOrFail();
        $abono = AbonoPago::firstOrFail();

        $pdfRoutes = [
            URL::signedRoute('urnas.hoja-medidas', ['urna' => $urna]),
            URL::signedRoute('expedientes.contrato-pdf', ['expediente' => $expediente]),
            URL::signedRoute('finanzas.comprobante-pdf', ['abono' => $abono]),
            URL::signedRoute('convenios.pdf', ['expediente' => $expediente]),
            URL::signedRoute('condolencias.pdf', ['expediente' => $expediente]),
        ];

        foreach ($pdfRoutes as $uri) {
            $this->actingAs($this->admin)
                ->get($uri)
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_signed_pdf_urls_reject_query_string_tampering(): void
    {
        $abono = AbonoPago::firstOrFail();
        $signedUrl = URL::signedRoute('finanzas.comprobante-pdf', ['abono' => $abono]);

        $this->actingAs($this->admin)
            ->get($signedUrl.'&alterado=1')
            ->assertForbidden()
            ->assertSeeText('Firma de enlace inválida o alterada.');
    }

    public function test_pdf_views_render_when_optional_expediente_relations_are_missing(): void
    {
        $expediente = Expediente::firstOrFail();
        $abono = AbonoPago::firstOrFail();

        $expediente->cliente?->delete();
        $expediente->fallecido?->delete();
        $expediente->urna?->delete();
        $expediente->convenio?->delete();

        $pdfRoutes = [
            URL::signedRoute('expedientes.contrato-pdf', ['expediente' => $expediente]),
            URL::signedRoute('convenios.pdf', ['expediente' => $expediente]),
            URL::signedRoute('condolencias.pdf', ['expediente' => $expediente]),
            URL::signedRoute('finanzas.comprobante-pdf', ['abono' => $abono]),
            URL::signedRoute('dashboard.exportar.pdf', [
                'fecha_inicio' => now()->toDateString(),
                'fecha_fin' => now()->toDateString(),
            ]),
        ];

        foreach ($pdfRoutes as $url) {
            $this->actingAs($this->admin)
                ->get($url)
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_rbac_blocks_unauthorized_roles_including_admin_modules(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        foreach (['/usuarios', '/roles', '/bitacora', '/notificaciones', '/finanzas', '/urnas', '/documentos', '/reportes'] as $uri) {
            $this->actingAs($this->chofer)->get($uri)->assertForbidden();
        }
        $this->actingAs($this->chofer)->get('/dashboard/exportar/excel')->assertForbidden();

        $this->actingAs($this->chofer)->get('/vehiculos')->assertOk()->assertViewIs('vehiculos.index');
        $this->actingAs($this->chofer)->get('/expedientes')->assertOk();

        $this->actingAs($this->bodega)->get('/finanzas')->assertForbidden();
        $this->actingAs($this->bodega)->get('/expedientes')->assertForbidden();
        $this->actingAs($this->bodega)->get('/usuarios')->assertForbidden();
        $this->actingAs($this->bodega)->get('/urnas')->assertOk();

        $this->actingAs($this->finanzas)->get('/urnas')->assertForbidden();
        $this->actingAs($this->finanzas)->get('/usuarios')->assertForbidden();
        $this->actingAs($this->finanzas)->get('/convenios')->assertOk();
        $this->actingAs($this->finanzas)->get('/reportes')->assertOk();
    }

    public function test_vehicle_state_change_and_assignment_audit_without_database_errors(): void
    {
        $vehiculo = Vehiculo::where('estado_vehiculo', 'DISPONIBLE')->firstOrFail();
        $expediente = Expediente::firstOrFail();

        $this->actingAs($this->admin)
            ->patch(route('vehiculos.estado', $vehiculo), [
                'estado_vehiculo' => 'MANTENCION',
                'kilometraje' => 60000,
            ])
            ->assertRedirect();

        $this->assertSame('MANTENCION', $vehiculo->fresh()->estado_vehiculo);
        $this->assertDatabaseHas('bitacora_auditoria', [
            'tabla_afectada' => 'vehiculos',
            'registro_id' => $vehiculo->id,
            'accion' => 'CAMBIO_ESTADO_FLOTA',
            'modulo' => 'Flota / Vehículos',
        ]);

        // Vehículo en mantención debe bloquear asignación
        $this->actingAs($this->admin)
            ->patch(route('vehiculos.asignar', $expediente), [
                'vehiculo_id' => $vehiculo->id,
                'chofer_id' => $this->chofer->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $vehiculo->refresh();
        $vehiculo->update(['estado_vehiculo' => 'DISPONIBLE']);

        $this->actingAs($this->admin)
            ->patch(route('vehiculos.asignar', $expediente), [
                'vehiculo_id' => $vehiculo->id,
                'chofer_id' => $this->chofer->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bitacora_auditoria', [
            'tabla_afectada' => 'expedientes',
            'registro_id' => $expediente->id,
            'accion' => 'ASIGNACION_FLOTA_PERSONAL',
            'modulo' => 'Flota / Despacho Personal',
        ]);
    }

    public function test_safe_soft_delete_and_integrity_guards_for_business_entities(): void
    {
        // Cliente sin expedientes activos puede eliminarse
        $this->actingAs($this->admin)->post('/clientes', [
            'rut' => '19.555.444-7',
            'nombre_completo' => 'Cliente Temporal',
            'direccion' => 'Calle 1',
            'comuna' => 'Temuco',
            'telefono' => '+56912345678',
        ])->assertRedirect();

        $clienteLibre = Cliente::where('rut', '19.555.444-7')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('clientes.destroy', $clienteLibre))->assertRedirect();
        $this->assertSoftDeleted('clientes', ['id' => $clienteLibre->id]);

        // Cliente con expediente activo está protegido
        $clienteActivo = Expediente::firstOrFail()->cliente;
        $this->actingAs($this->admin)->delete(route('clientes.destroy', $clienteActivo))->assertSessionHas('error');
        $this->assertNotSoftDeleted('clientes', ['id' => $clienteActivo->id]);

        // Urna sin uso puede darse de baja; urna reservada en vida está protegida
        $urnaReservada = Urna::where('reservada_en_vida', true)->firstOrFail();
        $this->actingAs($this->admin)->delete(route('urnas.destroy', $urnaReservada))->assertSessionHas('error');
        $this->assertNotSoftDeleted('urnas', ['id' => $urnaReservada->id]);

        $urnaLibre = Urna::where('codigo_sku', 'URN-XL-004')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('urnas.destroy', $urnaLibre))->assertRedirect();
        $this->assertSoftDeleted('urnas', ['id' => $urnaLibre->id]);

        // Vehículo disponible puede retirarse; vehículo EN_SERVICIO está protegido
        $vehEnServicio = Vehiculo::where('estado_vehiculo', 'EN_SERVICIO')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('vehiculos.destroy', $vehEnServicio))->assertSessionHas('error');
        $this->assertNotSoftDeleted('vehiculos', ['id' => $vehEnServicio->id]);

        $vehLibre = Vehiculo::where('estado_vehiculo', 'DISPONIBLE')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('vehiculos.destroy', $vehLibre))->assertRedirect();
        $this->assertSoftDeleted('vehiculos', ['id' => $vehLibre->id]);

        // Convenio sin expedientes activos puede eliminarse
        $convenioLibre = ConvenioPrevisional::where('tipo', 'PARTICULAR')->firstOrFail();
        $this->actingAs($this->admin)->delete(route('convenios.destroy', $convenioLibre))->assertRedirect();
        $this->assertSoftDeleted('convenios_previsionales', ['id' => $convenioLibre->id]);

        // Condolencia y Documento pueden eliminarse
        $condolencia = Condolencia::firstOrFail();
        $this->actingAs($this->admin)->delete(route('condolencias.destroy', $condolencia))->assertRedirect();
        $this->assertDatabaseMissing('condolencias', ['id' => $condolencia->id]);

        $documento = DocumentoExpediente::firstOrFail();
        $this->actingAs($this->admin)->delete(route('documentos.destroy', $documento))->assertRedirect();
        $this->assertSoftDeleted('documentos_expediente', ['id' => $documento->id]);

        // Expediente se anula, libera vehículo y registra ELIMINACION en bitácora
        $expediente = Expediente::firstOrFail();
        $vehiculoAsignadoId = $expediente->vehiculo_id;

        $this->actingAs($this->admin)->delete(route('expedientes.destroy', $expediente))->assertRedirect(route('expedientes.index'));
        $this->assertSoftDeleted('expedientes', ['id' => $expediente->id]);
        $this->assertSame('DISPONIBLE', Vehiculo::find($vehiculoAsignadoId)?->estado_vehiculo);
        $this->assertTrue(
            BitacoraAuditoria::where('tabla_afectada', 'expedientes')
                ->where('registro_id', $expediente->id)
                ->where('accion', 'ELIMINACION')
                ->exists()
        );
    }

    public function test_document_viewer_blocks_path_traversal(): void
    {
        $expediente = Expediente::firstOrFail();
        $docMalicioso = DocumentoExpediente::create([
            'expediente_id' => $expediente->id,
            'tipo_documento' => 'OTRO',
            'nombre_archivo' => 'malicious.txt',
            'ruta_s3' => '../../.env',
            'validado' => false,
            'subido_por_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->get(URL::signedRoute('documentos.ver', ['documento' => $docMalicioso]))
            ->assertForbidden();
    }

    public function test_bitacora_displays_human_readable_spanish_details_instead_of_raw_json(): void
    {
        $response = $this->actingAs($this->admin)->get(route('bitacora.index', ['tabla' => 'vehiculos']));

        $response->assertOk()
            ->assertSee('Bitácora de Auditoría')
            ->assertSee('Creación')
            ->assertSee('Vehículo')
            ->assertSee('Patente:')
            ->assertDontSee('"marca_modelo":')
            ->assertDontSee('"creado_por_id":');
    }

    public function test_visible_ui_text_contains_no_raw_technical_codes_across_modules(): void
    {
        $forbiddenVisibleTokens = [
            'EN_PROCESO',
            'ANULADO_INACTIVO',
            'CARROZA_PANORAMICA',
            'FURGON_TRASLADO',
            'PALOMA_BIBLIA',
            'NINO_SEREMI',
            'ESPECIAL_XL',
            'SAN_JAVIER',
            'INGRESO_PROVEEDOR',
            'TRASPASO_TALLER_SALON',
            'REBAJA_VENTA',
            'LICENCIA_MEDICA',
            'CERTIFICADO_DEFUNCION',
            'VELATORIO_Y_SEPULTACION',
            'FFAA_ORDEN',
            'RBAC',
            'JSONB',
            'PostgreSQL',
        ];

        $pages = [
            '/',
            '/dashboard',
            '/expedientes',
            route('expedientes.show', Expediente::firstOrFail()),
            '/urnas',
            '/bodega',
            '/vehiculos',
            '/finanzas',
            '/convenios',
            '/documentos',
            '/calendario',
            '/usuarios',
            '/roles',
            '/bitacora',
            '/notificaciones',
        ];

        foreach ($pages as $uri) {
            $html = $this->actingAs($this->admin)->get($uri)->assertOk()->getContent();
            $visibleText = strip_tags(preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', (string) $html));

            foreach ($forbiddenVisibleTokens as $token) {
                $this->assertStringNotContainsString(
                    $token,
                    $visibleText,
                    "Se encontró texto técnico [{$token}] visible en la ruta {$uri}."
                );
            }
        }

        $this->actingAs($this->admin)->get('/dashboard')->assertSee('Dashboard');

        $this->actingAs($this->admin)->get('/profile')
            ->assertOk()
            ->assertSee('Información del perfil')
            ->assertSee('Actualizar contraseña')
            ->assertDontSee('Profile Information')
            ->assertDontSee('Update Password');

        auth()->logout();

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Enviar enlace de recuperación')
            ->assertDontSee('Email Password Reset Link');
    }

    public function test_account_and_institutional_configuration_updates_are_authorized_and_publicly_shared(): void
    {
        $this->actingAs($this->admin)
            ->from(route('configuracion.index'))
            ->put(route('configuracion.cuenta.actualizar'), [
                'name' => 'Renato Osses',
                'email' => $this->admin->email,
                'telefono' => '+56 9 1111 2222',
                'current_password' => 'incorrecta',
                'password' => 'NuevaClave123',
                'password_confirmation' => 'NuevaClave123',
            ])
            ->assertRedirect(route('configuracion.index'))
            ->assertSessionHasErrors('current_password');

        $this->actingAs($this->admin)
            ->from(route('configuracion.index'))
            ->put(route('configuracion.cuenta.actualizar'), [
                'name' => 'Renato Osses Actualizado',
                'email' => $this->admin->email,
                'telefono' => '+56 9 1111 2222',
                'current_password' => '12345678',
                'password' => 'NuevaClave123',
                'password_confirmation' => 'NuevaClave123',
            ])
            ->assertRedirect(route('configuracion.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $this->admin->id,
            'name' => 'Renato Osses Actualizado',
            'telefono' => '+56 9 1111 2222',
        ]);
        $this->assertTrue(password_verify('NuevaClave123', $this->admin->fresh()->password));

        $parametros = [
            'razon_social' => 'Funeraria Cristo Rey SpA',
            'direccion_salon' => 'Calle Nueva 123, Temuco',
            'telefono_whatsapp' => '+56 9 1111 2222',
            'correo_contacto' => 'contacto@cristorey.cl',
            'capacidad_salon' => 30,
            'lote_santiago' => 30,
            'umbral_stock_critico' => 3,
        ];

        $this->actingAs($this->finanzas)
            ->put(route('configuracion.institucional.actualizar'), $parametros)
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->put(route('configuracion.institucional.actualizar'), $parametros)
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('configuraciones_sistema', [
            'clave' => 'telefono_whatsapp',
            'valor' => '+56 9 1111 2222',
        ]);

        $this->get(route('publico.catalogo'))
            ->assertOk()
            ->assertSee('+56 9 1111 2222')
            ->assertSee('https://wa.me/56911112222', false)
            ->assertSee('Calle Nueva 123, Temuco');

        $urna = Urna::firstOrFail();
        $this->get(route('publico.urna.hash', $urna->hash_publico))
            ->assertOk()
            ->assertSee('href="tel:56911112222"', false)
            ->assertSee('+56 9 1111 2222')
            ->assertDontSee('Consultar o Solicitar por WhatsApp');
    }

    public function test_urna_registration_accepts_gallery_images_and_technical_pdf_embeds_local_photo(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin)->post(route('urnas.store'), [
            'codigo_sku' => 'URN-TEST-IMG',
            'modelo' => 'Urna de prueba fotográfica',
            'descripcion' => 'Descripción de prueba',
            'categoria_tamano' => 'ESTANDAR',
            'acabado_tallado' => 'LISA',
            'color' => 'Caoba',
            'largo_cm' => 195,
            'ancho_cm' => 64,
            'alto_cm' => 52,
            'precio_compra' => 500000,
            'precio_venta' => 800000,
            'stock_salon' => 0,
            'stock_taller' => 1,
            'proveedor_origen' => 'SAN_JAVIER',
            'foto' => UploadedFile::fake()->image('principal.jpg'),
            'fotos_galeria' => [
                UploadedFile::fake()->image('frente.jpg'),
                UploadedFile::fake()->image('costado.jpg'),
            ],
        ]);
        $response->assertRedirect()->assertSessionHas('success');

        $urna = Urna::where('codigo_sku', 'URN-TEST-IMG')->firstOrFail();
        $this->assertCount(2, $urna->galeria_fotos);
        $fotoPrincipal = str_replace('/storage/', '', (string) $urna->foto_s3_url);
        Storage::disk('public')->assertExists($fotoPrincipal);

        $pdfUrl = URL::signedRoute('urnas.hoja-medidas', ['urna' => $urna]);
        $this->actingAs($this->admin)
            ->get($pdfUrl)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_operational_date_filters_preserve_inputs_and_limit_results_to_ten_per_page(): void
    {
        $expediente = Expediente::firstOrFail();
        $expediente->update(['fecha_contratacion' => '2000-01-15']);
        AbonoPago::firstOrFail()->update(['fecha_pago' => '2000-01-15']);
        DocumentoExpediente::firstOrFail()->forceFill(['created_at' => '2000-01-15 12:00:00'])->saveQuietly();
        Condolencia::firstOrFail()->forceFill(['created_at' => '2000-01-15 12:00:00'])->saveQuietly();
        $movimiento = MovimientoInventario::create([
            'urna_id' => Urna::firstOrFail()->id,
            'tipo_movimiento' => 'INGRESO_PROVEEDOR',
            'cantidad' => 1,
            'origen' => 'Fábrica',
            'destino' => 'Bodega',
        ]);
        $movimiento->forceFill(['created_at' => '2000-01-15 12:00:00'])->saveQuietly();
        BitacoraAuditoria::firstOrFail()->forceFill(['created_at' => '2000-01-15 12:00:00'])->saveQuietly();
        $desde = '2000-01-01';
        $hasta = '2000-01-31';

        $response = $this->actingAs($this->admin)->get(route('expedientes.index', [
            'fecha_desde' => $desde,
            'fecha_hasta' => $hasta,
        ]));
        $response->assertOk()
            ->assertSee('name="fecha_desde" value="'.$desde.'"', false)
            ->assertViewHas('expedientes', fn ($items) => $items->perPage() === 10 && $items->total() === 1);

        $response = $this->actingAs($this->admin)->get(route('expedientes.index', [
            'fecha_desde' => '2000-02-01',
            'fecha_hasta' => '2000-02-28',
        ]));
        $response->assertOk()
            ->assertViewHas('expedientes', fn ($items) => $items->total() === 0);

        $this->actingAs($this->admin)
            ->get(route('finanzas.index', [
                'fecha_desde' => $desde,
                'fecha_hasta' => $hasta,
            ]))
            ->assertOk()
            ->assertSee('name="fecha_hasta" value="'.$hasta.'"', false)
            ->assertViewHas('abonos', fn ($items) => $items->perPage() === 10 && $items->total() === 1);

        $this->actingAs($this->admin)
            ->get(route('documentos.index', [
                'fecha_desde' => $desde,
                'fecha_hasta' => $hasta,
            ]))
            ->assertOk()
            ->assertViewHas('documentos', fn ($items) => $items->perPage() === 10 && $items->total() === 1);

        $this->actingAs($this->admin)
            ->get(route('condolencias.admin', [
                'fecha_desde' => $desde,
                'fecha_hasta' => $hasta,
            ]))
            ->assertOk()
            ->assertViewHas('condolencias', fn ($items) => $items->perPage() === 10 && $items->total() === 1);

        $this->actingAs($this->admin)
            ->get(route('bitacora.index', [
                'fecha_desde' => $desde,
                'fecha_hasta' => $hasta,
            ]))
            ->assertOk()
            ->assertViewHas('registros', fn ($items) => $items->perPage() === 10 && $items->total() === 1);

        $this->actingAs($this->admin)
            ->get(route('bodega.index', [
                'fecha_desde' => $desde,
                'fecha_hasta' => $hasta,
            ]))
            ->assertOk()
            ->assertViewHas('movimientos', fn ($items) => $items->perPage() === 10 && $items->total() === 1);

        $this->actingAs($this->admin)
            ->get(route('cobranzas.index', [
                'fecha_desde' => $desde,
                'fecha_hasta' => $hasta,
            ]))
            ->assertOk()
            ->assertViewHas('deudores', fn ($items) => $items->perPage() === 10 && $items->total() === 1);
    }
}
