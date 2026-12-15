<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-bold text-xl text-indigo-950">Configuración del Sistema</h2>
            <p class="text-xs text-slate-500">Cuenta personal y parámetros operativos de Funeraria Cristo Rey</p>
        </div>
    </x-slot>

    @if(session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 text-sm">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="p-3 rounded-xl bg-rose-50 border-l-4 border-rose-600 text-rose-900 text-xs">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200/80 space-y-4">
        <div>
            <h3 class="font-bold text-base text-indigo-950">Mi Cuenta y Seguridad</h3>
            <p class="text-xs text-slate-500">Actualiza tus datos de acceso y, si lo deseas, cambia tu contraseña.</p>
        </div>

        <form method="POST" action="{{ route('configuracion.cuenta.actualizar') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            @csrf
            @method('PUT')

            <div>
                <label for="account-name" class="text-xs font-semibold">Nombre completo</label>
                <input id="account-name" type="text" name="name" value="{{ old('name', Auth::user()->name) }}" required maxlength="120" class="w-full mt-1 rounded-xl border-slate-300">
            </div>
            <div>
                <label for="account-email" class="text-xs font-semibold">Correo electrónico</label>
                <input id="account-email" type="email" name="email" value="{{ old('email', Auth::user()->email) }}" required maxlength="120" class="w-full mt-1 rounded-xl border-slate-300">
            </div>
            <div>
                <label for="account-phone" class="text-xs font-semibold">Teléfono</label>
                <input id="account-phone" type="tel" name="telefono" value="{{ old('telefono', Auth::user()->telefono) }}" maxlength="25" class="w-full mt-1 rounded-xl border-slate-300">
            </div>

            <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-4 pt-3 border-t border-slate-100">
                <div>
                    <label for="current-password" class="text-xs font-semibold">Contraseña actual</label>
                    <input id="current-password" type="password" name="current_password" autocomplete="current-password" class="w-full mt-1 rounded-xl border-slate-300">
                </div>
                <div>
                    <label for="new-password" class="text-xs font-semibold">Nueva contraseña</label>
                    <input id="new-password" type="password" name="password" autocomplete="new-password" minlength="8" class="w-full mt-1 rounded-xl border-slate-300">
                </div>
                <div>
                    <label for="confirm-password" class="text-xs font-semibold">Confirmar nueva contraseña</label>
                    <input id="confirm-password" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" class="w-full mt-1 rounded-xl border-slate-300">
                </div>
            </div>

            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="px-5 py-2.5 bg-[#34287d] hover:bg-[#231b59] text-white rounded-xl text-xs font-bold">Guardar Mi Cuenta</button>
            </div>
        </form>
    </section>

    @if(Auth::user()->tieneRol(['admin']))
        <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200/80 space-y-4">
            <div>
                <h3 class="font-bold text-base text-indigo-950">Parámetros Institucionales y WhatsApp 24/7</h3>
                <p class="text-xs text-slate-500">Estos datos se muestran en el portal público y gobiernan los límites operativos del inventario.</p>
            </div>

            <form method="POST" action="{{ route('configuracion.institucional.actualizar') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                @csrf
                @method('PUT')

                <div>
                    <label for="razon-social" class="text-xs font-semibold">Razón Social</label>
                    <input id="razon-social" type="text" name="razon_social" value="{{ old('razon_social', $configuracionSistema['razon_social']) }}" required maxlength="160" class="w-full mt-1 rounded-xl border-slate-300">
                </div>
                <div>
                    <label for="direccion-salon" class="text-xs font-semibold">Dirección Salón de Ventas</label>
                    <input id="direccion-salon" type="text" name="direccion_salon" value="{{ old('direccion_salon', $configuracionSistema['direccion_salon']) }}" required maxlength="255" class="w-full mt-1 rounded-xl border-slate-300">
                </div>
                <div>
                    <label for="telefono-whatsapp" class="text-xs font-semibold">Teléfono / WhatsApp Turno 24/7</label>
                    <input id="telefono-whatsapp" type="tel" name="telefono_whatsapp" value="{{ old('telefono_whatsapp', $configuracionSistema['telefono_whatsapp']) }}" required maxlength="30" placeholder="+56 9 8765 4321" class="w-full mt-1 rounded-xl border-slate-300">
                </div>
                <div>
                    <label for="correo-contacto" class="text-xs font-semibold">Correo Institucional</label>
                    <input id="correo-contacto" type="email" name="correo_contacto" value="{{ old('correo_contacto', $configuracionSistema['correo_contacto']) }}" maxlength="120" class="w-full mt-1 rounded-xl border-slate-300">
                </div>

                <div class="md:col-span-2 border-t border-slate-100 pt-4">
                    <h4 class="font-bold text-sm text-indigo-950 mb-3">Reglas de Operación</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="capacidad-salon" class="text-xs font-semibold">Capacidad máxima del salón</label>
                            <input id="capacidad-salon" type="number" name="capacidad_salon" value="{{ old('capacidad_salon', $configuracionSistema['capacidad_salon']) }}" min="1" max="1000" required class="w-full mt-1 rounded-xl border-slate-300">
                        </div>
                        <div>
                            <label for="lote-santiago" class="text-xs font-semibold">Lote mínimo de Santiago</label>
                            <input id="lote-santiago" type="number" name="lote_santiago" value="{{ old('lote_santiago', $configuracionSistema['lote_santiago']) }}" min="1" max="1000" required class="w-full mt-1 rounded-xl border-slate-300">
                        </div>
                        <div>
                            <label for="umbral-stock" class="text-xs font-semibold">Umbral de stock crítico</label>
                            <input id="umbral-stock" type="number" name="umbral_stock_critico" value="{{ old('umbral_stock_critico', $configuracionSistema['umbral_stock_critico']) }}" min="0" max="1000" required class="w-full mt-1 rounded-xl border-slate-300">
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 bg-[#34287d] hover:bg-[#231b59] text-white rounded-xl text-xs font-bold">Guardar Parámetros Institucionales</button>
                </div>
            </form>
        </section>
    @endif
</x-app-layout>
