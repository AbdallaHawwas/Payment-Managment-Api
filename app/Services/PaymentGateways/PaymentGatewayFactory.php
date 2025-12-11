<?php

namespace App\Services\PaymentGateways;

use InvalidArgumentException;

/**
 * Class PaymentGatewayFactory
 *
 * Factory class for creating payment gateway instances.
 * To add a new payment gateway:
 *
 * 1. Create a new class implementing PaymentGatewayInterface
 * 2. Register it in the $gateways array below
 *
 * @package App\Services\PaymentGateways
 */
class PaymentGatewayFactory
{
    /**
     * Registered payment gateways.
     * Add new gateways here to make them available.
     *
     * @var array<string, class-string<PaymentGatewayInterface>>
     */
    protected static array $gateways = [
        'credit_card' => CreditCardGateway::class,
        'paypal' => PayPalGateway::class,
        'stripe' => StripeGateway::class,
        'bank_transfer' => BankTransferGateway::class,
    ];

    /**
     * Create a payment gateway instance.
     *
     * @param string $gatewayName
     * @param array $config
     * @return PaymentGatewayInterface
     * @throws InvalidArgumentException
     */
    public static function create(string $gatewayName, array $config = []): PaymentGatewayInterface
    {
        if (!isset(self::$gateways[$gatewayName])) {
            throw new InvalidArgumentException("Unknown payment gateway: {$gatewayName}");
        }

        $gatewayClass = self::$gateways[$gatewayName];

        // Merge with default config from services.php
        $defaultConfig = config("services.{$gatewayName}", []);
        $mergedConfig = array_merge($defaultConfig, $config);

        return new $gatewayClass($mergedConfig);
    }

    /**
     * Register a new payment gateway.
     *
     * @param string $name
     * @param class-string<PaymentGatewayInterface> $gatewayClass
     * @return void
     */
    public static function register(string $name, string $gatewayClass): void
    {
        self::$gateways[$name] = $gatewayClass;
    }

    /**
     * Get all registered gateway names.
     *
     * @return array
     */
    public static function getAvailableGateways(): array
    {
        return array_keys(self::$gateways);
    }

    /**
     * Check if a gateway is registered.
     *
     * @param string $gatewayName
     * @return bool
     */
    public static function hasGateway(string $gatewayName): bool
    {
        return isset(self::$gateways[$gatewayName]);
    }

    /**
     * Get all available and configured gateways.
     *
     * @return array
     */
    public static function getConfiguredGateways(): array
    {
        $configured = [];

        foreach (self::$gateways as $name => $class) {
            try {
                $gateway = self::create($name);
                if ($gateway->isAvailable()) {
                    $configured[] = $name;
                }
            } catch (\Exception $e) {
                // Gateway not properly configured
                continue;
            }
        }

        return $configured;
    }
}

