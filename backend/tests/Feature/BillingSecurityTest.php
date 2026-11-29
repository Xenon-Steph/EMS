<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BillingSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'employee'): User
    {
        return User::create(['name' => 'Test', 'email' => uniqid('u').'@example.test', 'password' => 'ValidPassword123!', 'role' => $role, 'salary' => 0, 'salary_currency' => 'EUR', 'is_active' => true]);
    }

    public function test_only_admins_see_billing(): void
    {
        Sanctum::actingAs($this->user());
        $this->getJson('/api/billing')->assertForbidden();
        $this->postJson('/api/billing/checkout')->assertForbidden();
    }

    public function test_admin_sees_seat_count_computed_by_server(): void
    {
        Sanctum::actingAs($this->user('admin'));
        $this->user();
        $this->getJson('/api/billing')->assertOk()->assertJsonPath('subscribed', false)->assertJsonPath('active_employees', 2);
    }

    public function test_free_plan_limits_active_employees(): void
    {
        config()->set('billing.free_employee_limit', 2);
        Sanctum::actingAs($this->user('admin'));
        $this->user();
        $this->postJson('/api/employees', ['name' => 'Troisième', 'email' => 'trois@example.test', 'password' => 'SecurePassword123!', 'role' => 'employee', 'salary' => 1000, 'salary_currency' => 'EUR'])->assertStatus(402);
    }

    public function test_client_cannot_choose_the_price_or_quantity(): void
    {
        config()->set('cashier.secret', null);
        Sanctum::actingAs($this->user('admin'));
        $this->postJson('/api/billing/checkout', ['price' => 'price_gratuit', 'quantity' => 1])->assertStatus(503);
    }

    public function test_unsigned_stripe_webhook_is_rejected(): void
    {
        // Valeur factice, pas un vrai secret.
        config()->set('cashier.webhook.secret', 'fake-signing-value'); // gitleaks:allow
        $this->postJson('/stripe/webhook', ['type' => 'customer.subscription.deleted'])->assertForbidden();
        $this->postJson('/stripe/webhook', ['type' => 'customer.subscription.deleted'], ['Stripe-Signature' => 't=1,v1=fausse'])->assertForbidden();
    }
}
