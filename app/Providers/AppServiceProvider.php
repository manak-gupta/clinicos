<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use App\Services\WhatsApp\LogWhatsAppClient;
use App\Services\WhatsApp\TwilioWhatsAppClient;
use App\Services\WhatsApp\WhatsAppClient;
use App\Support\CurrentClinic;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Scoped, not singleton: the current clinic must reset between requests and queued jobs.
        $this->app->scoped(CurrentClinic::class);

        $this->app->bind(WhatsAppClient::class, fn (): WhatsAppClient => match (config('services.whatsapp.driver')) {
            'twilio' => new TwilioWhatsAppClient(
                (string) config('services.whatsapp.twilio_sid'),
                (string) config('services.whatsapp.twilio_token'),
                (string) config('services.whatsapp.twilio_from'),
            ),
            default => new LogWhatsAppClient,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Outside production, fail loudly on N+1 lazy loads, typos in attribute names and
        // silently dropped mass-assignment, so tests catch them before users do.
        Model::shouldBeStrict(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());

        Gate::define('view-access-log', fn (User $user): bool => $user->role === Role::Admin);

        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)->by(
            Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip())
        ));

        // Public booking form: generous for real patients, a wall for scripts.
        RateLimiter::for('booking', fn (Request $request): Limit => Limit::perMinute(6)->by($request->ip()));
    }
}
