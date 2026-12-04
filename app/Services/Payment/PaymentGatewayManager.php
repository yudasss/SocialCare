<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Payment\Drivers\MidtransPaymentDriver;
use App\Services\Payment\Drivers\SimulatorPaymentDriver;
use InvalidArgumentException;

class PaymentGatewayManager
{
    /**
     * @var array<string, PaymentGatewayInterface>
     */
    protected array $drivers = [];

    /**
     * Mengambil instance driver payment gateway aktif.
     */
    public function driver(?string $name = null): PaymentGatewayInterface
    {
        $name = $name ?: config('payment.default', 'simulator');

        if (! isset($this->drivers[$name])) {
            $this->drivers[$name] = $this->createDriver($name);
        }

        return $this->drivers[$name];
    }

    /**
     * Membuat instance driver baru berdasarkan nama.
     */
    protected function createDriver(string $name): PaymentGatewayInterface
    {
        return match ($name) {
            'simulator' => new SimulatorPaymentDriver(config('payment.simulator', [])),
            'midtrans' => new MidtransPaymentDriver(config('payment.midtrans', [])),
            default => throw new InvalidArgumentException("Payment gateway driver [{$name}] tidak didukung."),
        };
    }

    /**
     * Proxy semua pemanggilan method ke driver default.
     *
     * @param string $method
     * @param array<mixed> $arguments
     * @return mixed
     */
    public function __call(string $method, array $arguments)
    {
        return $this->driver()->{$method}(...$arguments);
    }
}

