<?php

namespace App\Providers;

use App\Models\ConfiguracionSistema;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['publico.*', 'pdf.hoja_medidas', 'auth.login'], static function (ViewInstance $view): void {
            $configuracionSistema = ConfiguracionSistema::valoresConPredeterminados();
            $telefonoWhatsApp = $configuracionSistema['telefono_whatsapp'] ?: '+56 9 8765 4321';
            $telefonoWhatsAppDigitos = preg_replace('/\D+/', '', $telefonoWhatsApp) ?? '';

            $view->with([
                'configuracionSistema' => $configuracionSistema,
                'telefonoWhatsApp' => $telefonoWhatsApp,
                'telefonoWhatsAppDigitos' => $telefonoWhatsAppDigitos,
            ]);
        });

        VerifyEmail::createUrlUsing(static function (User $user): string {
            return URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(config('auth.verification.expire', 60)),
                [
                    'user' => $user->getRouteKey(),
                    'hash' => sha1($user->getEmailForVerification()),
                ]
            );
        });
    }
}
