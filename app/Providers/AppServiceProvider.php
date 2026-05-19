<?php

namespace App\Providers;

use App\Helpers\BladeHelpers;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Blade::directive('rupiah', function ($expression) {
            return "<?php echo App\\Helpers\\BladeHelpers::rupiah($expression); ?>";
        });

        Blade::directive('rupiahShort', function ($expression) {
            return "<?php echo App\\Helpers\\BladeHelpers::rupiahShort($expression); ?>";
        });

        Blade::directive('idDate', function ($expression) {
            return "<?php echo App\\Helpers\\BladeHelpers::idDate($expression); ?>";
        });
    }
}
