<?php

namespace Modules\Billing\Providers;

use Modules\Billing\Contracts\QrisGateway;
use Modules\Billing\Services\Qris\FakeQrisGateway;
use Modules\Billing\Services\Qris\MidtransQrisGateway;
use Nwidart\Modules\Support\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

class BillingServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Billing';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'billing';

    public function register(): void
    {
        parent::register();

        $this->app->bind(QrisGateway::class, function () {
            $driver = config('simpasar.qris.driver');

            if ($driver === 'midtrans') {
                return new MidtransQrisGateway(
                    (string) config('simpasar.qris.midtrans.server_key'),
                    (bool) config('simpasar.qris.midtrans.is_production'),
                    (int) config('simpasar.qris.expiry_menit'),
                );
            }

            if ($this->app->environment('production')) {
                throw new \RuntimeException('QRIS_DRIVER=fake tidak boleh dipakai di production.');
            }

            return new FakeQrisGateway();
        });
    }

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    // protected array $commands = [];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * Health indicators to register with nwidart/laravel-actuator.
     * Each one is registered as "module:billing:{key}".
     *
     * @var array<string, class-string|array{0: class-string, 1?: array<string, mixed>}>
     */
    // protected array $healthIndicators = [];

    /**
     * Define module schedules.
     * 
     * @param $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }
}
