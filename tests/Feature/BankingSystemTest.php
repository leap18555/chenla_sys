<?php

namespace Tests\Feature;

use App\Models\Collateral;
use App\Models\Customer;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BankingSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_api_endpoints_return_json(): void
    {
        $this->getJson('/api')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['status', 'message', 'data' => ['products', 'menu']]);

        $this->getJson('/api/exchange')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['status', 'message', 'data' => ['base_currency', 'currencies']]);
    }

    public function test_api_dashboards_return_json_for_authenticated_admin(): void
    {
        $admin = User::create([
            'name'     => 'Admin User',
            'email'    => 'admin@example.com',
            'password' => Hash::make('leap18'),
            'role'     => 1,
        ]);

        $token = $admin->createToken('test_token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['status', 'message', 'data' => ['totalLoansCount', 'activeLoansCount', 'monthlyRevenue']]);

        $this->withToken($token)
            ->getJson('/api/admin-dashboard')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.email', 'admin@example.com');
    }

    public function test_full_repayment_updates_loan_status_to_paid(): void
    {
        $admin = User::create([
            'name'     => 'Admin User',
            'email'    => 'admin@example.com',
            'password' => Hash::make('leap18'),
            'role'     => 1,
        ]);

        $customer = Customer::create([
            'name'   => 'Sok Dara',
            'email'  => 'dara@example.com',
            'phone'  => '012345678',
            'gender' => 'Male',
            'job'    => 'Merchant',
        ]);

        $loan = Loan::create([
            'user_id'         => $admin->id,
            'customer_id'     => $customer->id,
            'loan_number'     => 'LN-2026-001',
            'purpose'         => 'Business',
            'type'            => 'Personal',
            'amount'          => 1000.00,
            'interest_rate'   => 12.00,
            'duration'        => 12,
            'frequency'       => 'Monthly',
            'start_date'      => now()->toDateString(),
            'method'          => 'Fixed',
            'currency'        => 'USD',
            'total_interest'  => 120.00,
            'total_payable'   => 1120.00,
            'monthly_payment' => 93.33,
            'status'          => 'Active',
        ]);

        Collateral::create([
            'customer_id'   => $customer->id,
            'loan_id'       => $loan->id,
            'type'          => 'Land Title',
            'value'         => 5000.00,
            'received_date' => now()->toDateString(),
            'status'        => 'in_storage',
        ]);

        $token = $admin->createToken('test_token')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/repayments', [
                'loan_id'        => $loan->id,
                'payment_date'   => now()->toDateString(),
                'amount_paid'    => 1120.00,
                'payment_method' => 'Cash',
            ])
            ->assertCreated()
            ->assertJsonPath('status', 'success');

        $loan->refresh();
        $this->assertSame('Paid', $loan->status);
        $this->assertSame(0.0, (float) $loan->total_payable);

        $this->actingAs($admin)
            ->get('/customers/old')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/customers/history')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/transactions')
            ->assertOk();
    }
}
