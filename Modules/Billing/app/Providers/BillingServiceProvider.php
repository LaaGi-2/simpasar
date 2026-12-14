<?php

namespace Modules\Billing\Providers;

use Modules\Billing\Contracts\PaymentGateway;
use Modules\Billing\Services\FakePaymentGateway;
use Modules\Billing\Services\MidtransSnapGateway;
use Nwidart\Modules\Support\ModuleServiceProvider;
use RuntimeException;

class BillingServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Billing';
    protected string $nameLower = 'billing';

    public function register(): void
    {
        parent::register();

        $this->app->bind(PaymentGateway::class, function () {
            $driver = config('simpasar.payment.driver');

            if ($driver === 'midtrans') {
                return new MidtransSnapGateway(
                    (string) config('simpasar.payment.midtrans.server_key'),
                    (bool) config('simpasar.payment.midtrans.is_production'),
                );
            }

            if ($driver === 'fake' && ! $this->app->environment('production')) {
                return new FakePaymentGateway();
            }

            throw new RuntimeException("Payment driver [{$driver}] is invalid or unavailable in production.");
        });
    }

    /** @var class-string[] */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];
}
