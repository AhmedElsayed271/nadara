<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGatewayInterface;
use InvalidArgumentException;

class PaymentGatewayManager
{
    /** @var array<string, PaymentGatewayInterface> */
    protected array $gateways = [];

    /**
     * @param  iterable<PaymentGatewayInterface>  $gateways
     */
    public function __construct(iterable $gateways = [])
    {
        foreach ($gateways as $gateway) {
            $this->register($gateway);
        }
    }

    public function register(PaymentGatewayInterface $gateway): self
    {
        $this->gateways[$gateway->name()] = $gateway;

        return $this;
    }

    public function driver(string $name): PaymentGatewayInterface
    {
        if (!$this->has($name)) {
            throw new InvalidArgumentException("Payment gateway [{$name}] is not registered.");
        }

        return $this->gateways[$name];
    }

    public function has(string $name): bool
    {
        return isset($this->gateways[$name]);
    }

    /**
     * @return array<string, PaymentGatewayInterface>
     */
    public function all(): array
    {
        return $this->gateways;
    }

    /**
     * @return array<int, array{name:string,label:string,refunds:bool}>
     */
    public function available(): array
    {
        return collect($this->gateways)
            ->filter(fn (PaymentGatewayInterface $gateway) => $gateway->isAvailable())
            ->map(fn (PaymentGatewayInterface $gateway) => [
                'name' => $gateway->name(),
                'label' => $gateway->label(),
                'refunds' => $gateway->supportsRefunds(),
            ])
            ->values()
            ->all();
    }

    public function default(): ?PaymentGatewayInterface
    {
        $available = $this->available();

        if (empty($available)) {
            return null;
        }

        $configured = config('payments.default');

        if ($configured && $this->has($configured) && $this->driver($configured)->isAvailable()) {
            return $this->driver($configured);
        }

        return $this->driver($available[0]['name']);
    }
}
