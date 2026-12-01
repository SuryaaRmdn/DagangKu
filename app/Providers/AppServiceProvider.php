<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Tampilan pagination yang cocok dengan app.css (class "pagination")
        Paginator::useBootstrapFive();

        // Email reset kata sandi berbahasa Indonesia
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));
            $minutes = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

            return (new MailMessage)
                ->subject('Atur ulang kata sandi DagangKu')
                ->greeting('Halo, ' . $notifiable->name . '!')
                ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun DagangKu Anda.')
                ->action('Atur ulang kata sandi', $url)
                ->line("Tautan ini berlaku {$minutes} menit.")
                ->line('Jika Anda tidak meminta ini, abaikan saja email ini. Kata sandi Anda tidak berubah.')
                ->salutation('Salam, DagangKu');
        });

        // @rp($x) -> Rp1.234.567 | @num($x) -> 1.234,5 | @tgl($x) -> 30 Nov 2026
        Blade::directive('rp', fn ($e) => "<?php echo \\App\\Support\\Fmt::rp($e); ?>");
        Blade::directive('num', fn ($e) => "<?php echo \\App\\Support\\Fmt::num($e); ?>");
        Blade::directive('tgl', fn ($e) => "<?php echo \\App\\Support\\Fmt::date($e); ?>");
    }
}
