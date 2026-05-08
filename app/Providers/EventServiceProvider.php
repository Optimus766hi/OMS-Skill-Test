<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

use App\Events\PaymentReceived;
use App\Listeners\UpdateOrderStatusViaEvent;
use App\Listeners\SendEmailNotification;
use App\Listeners\SendPaymentRequest;
use App\Events\OrderCreated;
use App\Events\LowStockDetected;
use App\Listeners\SendLowStockEmail;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        // 2. TAMBAHKAN INI: Trigger saat Create Order
        OrderCreated::class => [
            SendPaymentRequest::class,
        ],

        // Trigger saat Webhook Payment masuk
        PaymentReceived::class => [
            UpdateOrderStatusViaEvent::class,
            SendEmailNotification::class,
        ],

        // Trigger saat Stok Menipis
        LowStockDetected::class => [
            SendLowStockEmail::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
