<?php

namespace App\Http\Requests\Payment;

use App\Models\Payment;
use App\Services\PaymentGateways\PaymentGatewayFactory;
use Illuminate\Foundation\Http\FormRequest;

class ProcessPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $rules = [
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'payment_method' => ['required', 'string', 'in:' . implode(',', PaymentGatewayFactory::getAvailableGateways())],
        ];

        // Add gateway-specific validation rules
        $paymentMethod = $this->input('payment_method');

        switch ($paymentMethod) {
            case 'credit_card':
                $rules = array_merge($rules, [
                    'card_number' => ['required', 'string', 'min:13', 'max:19'],
                    'expiry_month' => ['required', 'integer', 'min:1', 'max:12'],
                    'expiry_year' => ['required', 'integer', 'min:' . date('Y')],
                    'cvv' => ['required', 'string', 'min:3', 'max:4'],
                    'card_holder_name' => ['required', 'string', 'max:255'],
                ]);
                break;

            case 'paypal':
                $rules = array_merge($rules, [
                    'paypal_email' => ['required', 'email'],
                ]);
                break;

            case 'stripe':
                $rules = array_merge($rules, [
                    'stripe_token' => ['required', 'string'],
                ]);
                break;

            case 'bank_transfer':
                $rules = array_merge($rules, [
                    'bank_name' => ['required', 'string', 'max:255'],
                    'account_number' => ['required', 'string', 'min:8', 'max:20'],
                    'account_holder_name' => ['required', 'string', 'max:255'],
                ]);
                break;
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'order_id.required' => 'Order ID is required',
            'order_id.exists' => 'Order not found',
            'payment_method.required' => 'Payment method is required',
            'payment_method.in' => 'Invalid payment method. Available methods: ' . implode(', ', PaymentGatewayFactory::getAvailableGateways()),
            'card_number.required' => 'Card number is required',
            'expiry_month.required' => 'Expiry month is required',
            'expiry_year.required' => 'Expiry year is required',
            'cvv.required' => 'CVV is required',
            'card_holder_name.required' => 'Card holder name is required',
            'paypal_email.required' => 'PayPal email is required',
            'paypal_email.email' => 'Please provide a valid PayPal email',
            'stripe_token.required' => 'Stripe token is required',
            'bank_name.required' => 'Bank name is required',
            'account_number.required' => 'Account number is required',
            'account_holder_name.required' => 'Account holder name is required',
        ];
    }

    /**
     * Get the payment details from the request.
     *
     * @return array
     */
    public function getPaymentDetails(): array
    {
        $paymentMethod = $this->input('payment_method');
        
        switch ($paymentMethod) {
            case 'credit_card':
                return [
                    'card_number' => $this->input('card_number'),
                    'expiry_month' => $this->input('expiry_month'),
                    'expiry_year' => $this->input('expiry_year'),
                    'cvv' => $this->input('cvv'),
                    'card_holder_name' => $this->input('card_holder_name'),
                ];

            case 'paypal':
                return [
                    'paypal_email' => $this->input('paypal_email'),
                ];

            case 'stripe':
                return [
                    'stripe_token' => $this->input('stripe_token'),
                ];

            case 'bank_transfer':
                return [
                    'bank_name' => $this->input('bank_name'),
                    'account_number' => $this->input('account_number'),
                    'account_holder_name' => $this->input('account_holder_name'),
                ];

            default:
                return [];
        }
    }
}

