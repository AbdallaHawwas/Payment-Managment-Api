<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentGateways\BankTransferGateway;
use App\Services\PaymentGateways\CreditCardGateway;
use App\Services\PaymentGateways\PaymentGatewayFactory;
use App\Services\PaymentGateways\PayPalGateway;
use App\Services\PaymentGateways\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();
        
        $order = Order::factory()->create(['total_amount' => 100.00]);
        $this->payment = Payment::factory()->create([
            'order_id' => $order->id,
            'amount' => 100.00,
        ]);
    }

    /**
     * Test PaymentGatewayFactory creates correct gateway instances.
     */
    public function test_factory_creates_correct_gateway_instances(): void
    {
        $this->assertInstanceOf(CreditCardGateway::class, PaymentGatewayFactory::create('credit_card'));
        $this->assertInstanceOf(PayPalGateway::class, PaymentGatewayFactory::create('paypal'));
        $this->assertInstanceOf(StripeGateway::class, PaymentGatewayFactory::create('stripe'));
        $this->assertInstanceOf(BankTransferGateway::class, PaymentGatewayFactory::create('bank_transfer'));
    }

    /**
     * Test factory throws exception for unknown gateway.
     */
    public function test_factory_throws_exception_for_unknown_gateway(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PaymentGatewayFactory::create('unknown_gateway');
    }

    /**
     * Test getting available gateways.
     */
    public function test_can_get_available_gateways(): void
    {
        $gateways = PaymentGatewayFactory::getAvailableGateways();
        
        $this->assertContains('credit_card', $gateways);
        $this->assertContains('paypal', $gateways);
        $this->assertContains('stripe', $gateways);
        $this->assertContains('bank_transfer', $gateways);
    }

    /**
     * Test credit card gateway processes successful payment.
     */
    public function test_credit_card_gateway_processes_successful_payment(): void
    {
        $gateway = new CreditCardGateway();
        
        $result = $gateway->processPayment($this->payment, [
            'card_number' => '4532015112830366', // Valid Visa test card
            'expiry_month' => 12,
            'expiry_year' => date('Y') + 1,
            'cvv' => '123',
            'card_holder_name' => 'John Doe',
        ]);

        $this->assertTrue($result->isSuccessful());
        $this->assertNotNull($result->getTransactionId());
        $this->assertEquals('successful', $result->getStatus());
    }

    /**
     * Test credit card gateway handles declined card.
     */
    public function test_credit_card_gateway_handles_declined_card(): void
    {
        $gateway = new CreditCardGateway();
        
        $result = $gateway->processPayment($this->payment, [
            'card_number' => '4111111111110000', // Ends in 0000 = decline
            'expiry_month' => 12,
            'expiry_year' => date('Y') + 1,
            'cvv' => '123',
            'card_holder_name' => 'John Doe',
        ]);

        $this->assertFalse($result->isSuccessful());
        $this->assertEquals('failed', $result->getStatus());
    }

    /**
     * Test credit card gateway validates required fields.
     */
    public function test_credit_card_gateway_validates_required_fields(): void
    {
        $gateway = new CreditCardGateway();
        
        $errors = $gateway->validatePaymentDetails([]);

        $this->assertNotEmpty($errors);
        $this->assertContains('Card number is required', $errors);
        $this->assertContains('Expiry date is required', $errors);
        $this->assertContains('CVV is required', $errors);
        $this->assertContains('Card holder name is required', $errors);
    }

    /**
     * Test PayPal gateway processes successful payment.
     */
    public function test_paypal_gateway_processes_successful_payment(): void
    {
        $gateway = new PayPalGateway();
        
        $result = $gateway->processPayment($this->payment, [
            'paypal_email' => 'customer@example.com',
        ]);

        $this->assertTrue($result->isSuccessful());
        $this->assertNotNull($result->getTransactionId());
    }

    /**
     * Test PayPal gateway handles failed payment.
     */
    public function test_paypal_gateway_handles_failed_payment(): void
    {
        $gateway = new PayPalGateway();
        
        $result = $gateway->processPayment($this->payment, [
            'paypal_email' => 'fail@example.com', // fail@ prefix = failure
        ]);

        $this->assertFalse($result->isSuccessful());
        $this->assertEquals('failed', $result->getStatus());
    }

    /**
     * Test Stripe gateway processes successful payment.
     */
    public function test_stripe_gateway_processes_successful_payment(): void
    {
        $gateway = new StripeGateway();
        
        $result = $gateway->processPayment($this->payment, [
            'stripe_token' => 'tok_visa',
        ]);

        $this->assertTrue($result->isSuccessful());
        $this->assertNotNull($result->getTransactionId());
    }

    /**
     * Test Stripe gateway handles failed payment.
     */
    public function test_stripe_gateway_handles_failed_payment(): void
    {
        $gateway = new StripeGateway();
        
        $result = $gateway->processPayment($this->payment, [
            'stripe_token' => 'tok_fail_card', // tok_fail prefix = failure
        ]);

        $this->assertFalse($result->isSuccessful());
        $this->assertEquals('failed', $result->getStatus());
    }

    /**
     * Test bank transfer gateway creates pending payment.
     */
    public function test_bank_transfer_gateway_creates_pending_payment(): void
    {
        $gateway = new BankTransferGateway();
        
        $result = $gateway->processPayment($this->payment, [
            'bank_name' => 'Test Bank',
            'account_number' => '1234567890',
            'account_holder_name' => 'John Doe',
        ]);

        $this->assertTrue($result->isSuccessful()); // Pending is considered successful initiation
        $this->assertEquals('pending', $result->getStatus());
        $this->assertNotNull($result->getTransactionId());
    }

    /**
     * Test gateway availability check.
     */
    public function test_gateway_availability_check(): void
    {
        $creditCard = new CreditCardGateway();
        $paypal = new PayPalGateway();
        $stripe = new StripeGateway();
        $bankTransfer = new BankTransferGateway();

        $this->assertTrue($creditCard->isAvailable());
        $this->assertTrue($paypal->isAvailable());
        $this->assertTrue($stripe->isAvailable());
        $this->assertTrue($bankTransfer->isAvailable());
    }

    /**
     * Test gateway names.
     */
    public function test_gateway_names(): void
    {
        $this->assertEquals('credit_card', (new CreditCardGateway())->getName());
        $this->assertEquals('paypal', (new PayPalGateway())->getName());
        $this->assertEquals('stripe', (new StripeGateway())->getName());
        $this->assertEquals('bank_transfer', (new BankTransferGateway())->getName());
    }

    /**
     * Test registering a custom gateway.
     */
    public function test_can_register_custom_gateway(): void
    {
        // Register a mock gateway
        PaymentGatewayFactory::register('custom', CreditCardGateway::class);
        
        $this->assertTrue(PaymentGatewayFactory::hasGateway('custom'));
        $this->assertContains('custom', PaymentGatewayFactory::getAvailableGateways());
    }
}

