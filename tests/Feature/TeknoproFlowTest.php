<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeknoproFlowTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $customerUser;
    private Customer $customer;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = Customer::create([
            'name'    => 'PT Test Industri ' . uniqid(),
            'address' => 'Jl. Industri No. 1',
            'phone'   => '021-123456',
            'email'   => 'test@industri.co.id',
        ]);

        $this->admin = User::create([
            'username'            => 'adm_' . uniqid(),
            'email'               => 'adm_' . uniqid() . '@teknopro.co.id',
            'password'            => Hash::make('secret123'),
            'full_name'           => 'Test Admin',
            'role'                => 'admin',
            'customer_id'         => null,
            'password_changed_at' => now(),
        ]);

        $this->customerUser = User::create([
            'username'            => 'usr_' . uniqid(),
            'email'               => 'usr_' . uniqid() . '@industri.co.id',
            'password'            => Hash::make('secret123'),
            'full_name'           => 'Test Customer User',
            'role'                => 'user',
            'customer_id'         => $this->customer->id,
            'password_changed_at' => now(),
        ]);

        $this->project = Project::create([
            'project_number'            => 'PRJ/20261126/999',
            'project_name'              => 'Test Project Conveyor',
            'customer_name'             => $this->customer->name,
            'customer_id'               => $this->customer->id,
            'quotation_number'          => 'QUO/20261126/999',
            'po_number'                 => 'PO/20261126/999',
            'po_date'                   => '2026-11-26',
            'invoice_number'            => 'INV/20261126/999',
            'delivery_date'             => '2026-12-10',
            'total_payment_exclude_ppn' => 10000000.00,
            'ppn_rate'                  => 11.00,
            'dp_90_percent'             => 9990000.00,
            'pelunasan_10_percent'      => 1110000.00,
            'status'                    => 'pending',
            'current_stage'             => 'received',
            'created_by'                => $this->admin->id,
        ]);
    }

    public function test_guest_is_redirected_to_login_and_can_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/login')->assertOk()->assertSee('Masuk ke akun Anda');

        $response = $this->post('/login', [
            'username' => $this->admin->username,
            'password' => 'secret123',
        ]);
        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_admin_can_render_all_core_pages(): void
    {
        $this->actingAs($this->admin);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('projects.index'))->assertOk();
        $this->get(route('projects.create'))->assertOk();
        $this->get(route('projects.show', $this->project))->assertOk();
        $this->get(route('projects.edit', $this->project))->assertOk();
        $this->get(route('order-status.index'))->assertOk();
        $this->get(route('pelunasan.index'))->assertOk();
        $this->get(route('customers.index'))->assertOk();
        $this->get(route('users.index'))->assertOk();
        $this->get(route('users.create'))->assertOk();
        $this->get(route('settings.index'))->assertOk();
        $this->get(route('profile.index'))->assertOk();
        $this->get(route('notifications.index'))->assertOk();
    }

    public function test_customer_user_rbac_and_idor_protection(): void
    {
        $otherCustomer = Customer::create(['name' => 'PT Other ' . uniqid()]);
        $otherProject = Project::create([
            'project_number'            => 'PRJ/20261126/998',
            'project_name'              => 'Other Customer Project',
            'customer_name'             => $otherCustomer->name,
            'customer_id'               => $otherCustomer->id,
            'po_date'                   => '2026-11-26',
            'delivery_date'             => '2026-12-10',
            'total_payment_exclude_ppn' => 1000000,
            'ppn_rate'                  => 11,
            'status'                    => 'pending',
            'current_stage'             => 'received',
        ]);

        $this->actingAs($this->customerUser);

        // Allowed pages
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('projects.index'))->assertOk()->assertSee($this->project->project_name);
        $this->get(route('projects.show', $this->project))->assertOk();

        // IDOR blocked
        $this->get(route('projects.show', $otherProject))->assertRedirect(route('projects.index'));

        // Admin-only routes blocked
        $this->get(route('users.index'))->assertRedirect(route('dashboard'));
        $this->get(route('customers.index'))->assertRedirect(route('dashboard'));
        $this->get(route('settings.index'))->assertRedirect(route('dashboard'));
        $this->get(route('projects.create'))->assertRedirect(route('dashboard'));
    }

    public function test_project_creation_stage_update_pdf_and_csv_exports(): void
    {
        $this->actingAs($this->admin);

        // Create project
        $res = $this->post(route('projects.store'), [
            'project_name'  => 'Proyek Baru Laravel',
            'customer_id'   => $this->customer->id,
            'po_date'       => '2026-11-26',
            'delivery_date' => '2026-12-20',
            'current_stage' => 'received',
            'ppn_rate'      => '11',
            'items_payload' => json_encode([
                ['part_name' => 'Motor Gearbox', 'quantity' => 2, 'unit' => 'UNIT', 'unit_price' => 2500000],
            ]),
        ]);
        $res->assertRedirect();
        $created = Project::query()->where('project_name', 'Proyek Baru Laravel')->first();
        $this->assertNotNull($created);
        $this->assertEquals(5000000.0, $created->total_payment_exclude_ppn);

        // Advance stage
        $this->post(route('projects.stage', $created), ['action' => 'stage_advance'])
            ->assertRedirect(route('projects.show', $created));
        $this->assertEquals('production', $created->fresh()->current_stage);

        // PDF generation
        $pdfRes = $this->get(route('documents.generate', [$created, 'invoice']));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));

        // CSV exports
        $this->get(route('dashboard.export'))->assertOk();
        $this->get(route('projects.export'))->assertOk();
        $this->get(route('users.export'))->assertOk();
    }

    public function test_payment_upload_and_verification_flow(): void
    {
        Storage::fake('local');

        $this->actingAs($this->customerUser);

        $file = UploadedFile::fake()->image('bukti-dp.jpg', 200, 200);
        $this->post(route('payments.upload', $this->project), [
            'payment_type' => 'dp',
            'paid_at'      => '2026-11-26',
            'method'       => 'transfer',
            'proof'        => $file,
        ])->assertRedirect(route('projects.show', $this->project) . '#payments');

        $payment = Payment::query()->where('project_id', $this->project->id)->where('type', 'dp')->first();
        $this->assertNotNull($payment);
        $this->assertEquals('waiting', $payment->status);
        Storage::disk('local')->assertExists($payment->proof_path);

        // Admin verifies payment
        $this->actingAs($this->admin);
        $this->post(route('payments.verify', $payment), ['decision' => 'verify'])
            ->assertRedirect(route('projects.show', $this->project) . '#payments');

        $this->assertEquals('verified', $payment->fresh()->status);
        $this->assertNotNull($this->project->fresh()->due_date_settlement);
    }
}
