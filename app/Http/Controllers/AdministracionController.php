<?php

namespace App\Http\Controllers;

use App\Models\BitacoraAuditoria;
use App\Models\Condolencia;
use App\Models\ConfiguracionSistema;
use App\Models\Expediente;
use App\Models\Rol;
use App\Models\Urna;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdministracionController extends Controller
{
    public function usuarios(Request $request): View
    {
        $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $query = User::with(['rol', 'delegadoA']);

        if ($request->filled('buscar')) {
            $term = '%'.trim((string) $request->buscar).'%';
            $query->where(function ($q) use ($term, $like): void {
                $q->where('name', $like, $term)
                    ->orWhere('rut', $like, $term)
                    ->orWhere('email', $like, $term);
            });
        }

        if ($request->filled('rol_id')) {
            $rolToken = $request->query('rol_id');
            abort_unless(is_string($rolToken), 404);

            $rol = Rol::resolveOpaqueKey($rolToken);
            abort_unless($rol !== null, 404);

            $query->where('rol_id', $rol->getKey());
        }

        if ($request->estado === 'ausente') {
            $query->where('en_vacaciones', true);
        } elseif ($request->estado === 'inactivo') {
            $query->where('estado_usuario', 'INACTIVO');
        }

        $usuarios = $query->orderBy('name')->paginate(10)->withQueryString();
        $todosUsuarios = User::where('estado_usuario', 'HABILITADO')->orderBy('name')->limit(200)->get();
        $roles = Rol::where('estado_rol', 'HABILITADO')->orderBy('id')->limit(100)->get();

        return view('admin.usuarios', compact('usuarios', 'todosUsuarios', 'roles'));
    }

    public function storeUsuario(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rut' => 'required|string|max:15|unique:users,rut',
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'telefono' => 'nullable|string|max:25',
            'rol_id' => 'required|exists:roles,id',
            'password' => 'required|string|min:6',
        ]);

        User::create([
            'rut' => trim($data['rut']),
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'telefono' => $data['telefono'] ?? null,
            'rol_id' => $data['rol_id'],
            'password' => Hash::make($data['password']),
            'estado_usuario' => 'HABILITADO',
            'tipo_ausencia' => 'ACTIVO',
        ]);

        return back()->with('success', "Colaborador {$data['name']} creado correctamente.");
    }

    public function updateUsuario(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'rut' => ['required', 'string', 'max:15', Rule::unique('users', 'rut')->ignore($user->id)],
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'telefono' => 'nullable|string|max:25',
            'rol_id' => 'required|exists:roles,id',
            'password' => 'nullable|string|min:6',
        ]);

        $payload = [
            'rut' => trim($data['rut']),
            'name' => $data['name'],
            'email' => strtolower(trim($data['email'])),
            'telefono' => $data['telefono'] ?? null,
            'rol_id' => $data['rol_id'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return back()->with('success', "Ficha de {$user->name} actualizada correctamente.");
    }

    public function actualizarAusencia(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'tipo_ausencia' => 'required|in:ACTIVO,VACACIONES,PERMISO,LICENCIA_MEDICA',
            'ausencia_hasta' => 'nullable|date',
            'delegado_a_id' => 'nullable|exists:users,id',
        ]);

        $ausente = $data['tipo_ausencia'] !== 'ACTIVO';

        $user->update([
            'en_vacaciones' => $ausente,
            'tipo_ausencia' => $data['tipo_ausencia'],
            'ausencia_hasta' => $ausente ? ($data['ausencia_hasta'] ?? null) : null,
            'delegado_a_id' => $ausente ? ($data['delegado_a_id'] ?? null) : null,
        ]);

        return back()->with('success', "Disponibilidad de {$user->name} actualizada.");
    }

    public function cambiarRolUsuario(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'rol_id' => 'required|exists:roles,id',
        ]);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Por seguridad, no puedes cambiar tu propio rol de Administrador en sesión.');
        }

        $user->update(['rol_id' => $data['rol_id']]);
        $user->load('rol');

        return back()->with('success', "Rol de {$user->name} actualizado a {$user->rol->nombre}.");
    }

    public function toggleEstadoUsuario(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'No puedes deshabilitar tu propio usuario en sesión.');
        }

        $nuevoEstado = $user->estado_usuario === 'HABILITADO' ? 'INACTIVO' : 'HABILITADO';
        $user->update(['estado_usuario' => $nuevoEstado]);

        return back()->with('success', "Usuario {$user->name} cambiado a estado {$nuevoEstado}.");
    }

    public function roles(): View
    {
        $roles = Rol::withCount('usuarios')->orderBy('id')->paginate(10, ['*'], 'page_roles')->withQueryString();
        $usuarios = User::with('rol')->orderBy('name')->paginate(10, ['*'], 'page_usuarios')->withQueryString();

        return view('admin.roles', compact('roles', 'usuarios'));
    }

    public function updateRol(Request $request, Rol $rol): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:80',
            'descripcion' => 'nullable|string|max:255',
        ]);

        $rol->update($data);

        return back()->with('success', "Perfil \"{$rol->nombre}\" actualizado.");
    }

    public function bitacora(Request $request): View
    {
        $fechas = $request->validate([
            'fecha_desde' => 'nullable|date_format:Y-m-d',
            'fecha_hasta' => 'nullable|date_format:Y-m-d|after_or_equal:fecha_desde',
        ]);
        $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $query = BitacoraAuditoria::with('usuario');

        if ($request->filled('buscar')) {
            $term = '%'.trim((string) $request->buscar).'%';
            $query->where(function ($q) use ($term, $like): void {
                $q->where('modulo', $like, $term)
                    ->orWhereRaw('CAST(registro_id AS TEXT) LIKE ?', [$term])
                    ->orWhereRaw('CAST(valores_nuevos_json AS TEXT) '.$like.' ?', [$term])
                    ->orWhereRaw('CAST(valores_anteriores_json AS TEXT) '.$like.' ?', [$term]);
            });
        }

        if ($request->filled('usuario_id')) {
            $usuarioToken = $request->query('usuario_id');
            abort_unless(is_string($usuarioToken), 404);

            $usuario = User::resolveOpaqueKey($usuarioToken);
            abort_unless($usuario !== null, 404);

            $query->where('usuario_id', $usuario->getKey());
        }

        if ($request->filled('accion')) {
            $query->where('accion', $request->accion);
        }

        if ($request->filled('tabla')) {
            $query->where('tabla_afectada', $request->tabla);
        }

        if ($request->filled('fecha')) {
            $query->whereDate('created_at', $request->fecha);
        }

        if (! empty($fechas['fecha_desde'])) {
            $query->whereDate('created_at', '>=', $fechas['fecha_desde']);
        }

        if (! empty($fechas['fecha_hasta'])) {
            $query->whereDate('created_at', '<=', $fechas['fecha_hasta']);
        }

        $registros = $query->latest('created_at')->paginate(10)->withQueryString();
        $usuariosFiltro = User::orderBy('name')->limit(200)->get(['id', 'name']);

        return view('admin.bitacora', compact('registros', 'usuariosFiltro'));
    }

    public function notificaciones(): View
    {
        $alertasSeremi = Expediente::with('fallecido')
            ->whereIn('estado_expediente', ['ABIERTO', 'EN_PROCESO'])
            ->where('limite_legal_seremi_at', '<=', now()->addHours(6))
            ->orderBy('limite_legal_seremi_at')
            ->limit(50)
            ->get();

        $serviciosProximos = Expediente::with(['fallecido', 'vehiculo', 'chofer'])
            ->whereIn('estado_expediente', ['ABIERTO', 'EN_PROCESO'])
            ->whereBetween('fecha_cortejo', [now()->startOfDay(), now()->addDays(2)->endOfDay()])
            ->orderBy('fecha_cortejo')
            ->limit(50)
            ->get();

        $sinFlotaAsignada = Expediente::with(['fallecido'])
            ->whereIn('estado_expediente', ['ABIERTO', 'EN_PROCESO'])
            ->where(function ($q): void {
                $q->whereNull('vehiculo_id')->orWhereNull('chofer_id');
            })
            ->orderBy('fecha_cortejo')
            ->limit(50)
            ->get();

        $umbralStockCritico = (int) ConfiguracionSistema::valor('umbral_stock_critico');
        $alertasStock = Urna::where('estado_urna', 'HABILITADO')
            ->whereRaw('(stock_salon + stock_taller) <= ?', [$umbralStockCritico])
            ->orderByRaw('(stock_salon + stock_taller) asc')
            ->limit(50)
            ->get();

        $alertasCobranza = Expediente::with(['cliente', 'fallecido'])
            ->where('estado_expediente', '!=', 'ANULADO_INACTIVO')
            ->where('saldo_pendiente', '>', 0)
            ->where('created_at', '<=', now()->subDays(10))
            ->orderBy('created_at')
            ->limit(50)
            ->get();

        $personalAusente = User::with(['rol', 'delegadoA'])
            ->where('en_vacaciones', true)
            ->limit(100)
            ->get();

        $condolenciasOcultas = Condolencia::where('aprobado', false)->count();

        return view('admin.notificaciones', compact(
            'alertasSeremi',
            'serviciosProximos',
            'sinFlotaAsignada',
            'alertasStock',
            'alertasCobranza',
            'personalAusente',
            'condolenciasOcultas'
        ));
    }

    public function configuracion(): View
    {
        $configuracionSistema = ConfiguracionSistema::valoresConPredeterminados();

        return view('admin.configuracion', compact('configuracionSistema'));
    }

    public function actualizarCuenta(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 403);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($usuario->getKey())],
            'telefono' => 'nullable|string|max:25',
            'current_password' => 'nullable|required_with:password|string',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        if (! empty($data['password']) && ! Hash::check($data['current_password'] ?? '', $usuario->password)) {
            return back()
                ->withErrors(['current_password' => 'La contraseña actual no es correcta.'])
                ->withInput($request->except(['current_password', 'password', 'password_confirmation']));
        }

        $usuario->update([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'telefono' => $data['telefono'] ?? null,
            ...(! empty($data['password']) ? ['password' => Hash::make($data['password'])] : []),
        ]);

        return back()->with('success', 'Tu cuenta se actualizó correctamente.');
    }

    public function actualizarInstitucional(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'razon_social' => 'required|string|max:160',
            'direccion_salon' => 'required|string|max:255',
            'telefono_whatsapp' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]+$/'],
            'correo_contacto' => 'nullable|email|max:120',
            'capacidad_salon' => 'required|integer|min:1|max:1000',
            'lote_santiago' => 'required|integer|min:1|max:1000',
            'umbral_stock_critico' => 'required|integer|min:0|max:1000',
        ]);

        DB::transaction(function () use ($data): void {
            foreach ($data as $clave => $valor) {
                ConfiguracionSistema::updateOrCreate(
                    ['clave' => $clave],
                    ['valor' => $valor === '' ? null : (string) $valor]
                );
            }
        });

        return back()->with('success', 'Los parámetros institucionales se guardaron correctamente.');
    }
}
