<?php

namespace App\Providers;

use App\Database\ImmediateSQLiteConnector;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('support.php');

        // Laravel's native IMMEDIATE support starts with PHP 8.4.
        if (PHP_VERSION_ID < 80400) {
            $this->app->bind('db.connector.sqlite', ImmediateSQLiteConnector::class);
        }
    }

    public function boot(): void
    {
        View::composer('*', fn ($view) => $view->with('me', auth()->user()));
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }
        Paginator::defaultView('partials.pages');
        ResetPassword::toMailUsing(fn ($user, $token) => (new MailMessage)
            ->subject('استعادة كلمة المرور في MTC Connect')
            ->greeting('أهلًا '.$user->name)
            ->line('وصلنا طلب لتغيير كلمة مرور حسابك.')
            ->action('اختيار كلمة مرور جديدة', route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->line('لو ما طلبتش تغيير كلمة المرور، تجاهل الرسالة.')
            ->salutation('MTC Connect'));
    }
}
