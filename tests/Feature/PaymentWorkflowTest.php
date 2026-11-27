<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_submits_payment_then_only_manager_verifies_it(): void
    {
        Storage::fake('local');
        $bill = Bill::factory()->create();
        PaymentMethod::factory()->create();
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $other = User::factory()->create();
        $owner = $bill->student;

        $this->actingAs($other)->get(route('bills.show', $bill))->assertNotFound();
        $this->actingAs($owner)->get(route('bills.show', $bill))->assertOk()->assertSee($bill->reference);
        $this->get(route('bills.qr', $bill))->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('<svg', false);
        $submission = [
            'method' => 'gcash', 'transaction_reference' => 'TEST-REFERENCE-001', 'payment_date' => now()->toDateString(),
            'proof' => UploadedFile::fake()->create('fake.pdf', 10, 'application/pdf'),
        ];
        $this->post(route('bills.payments.submit', $bill), $submission)->assertSessionHasNoErrors();

        $payment = Payment::sole();
        $this->assertSame(Payment::REVIEW, $payment->status);
        $this->actingAs($other)->get(route('payments.proof', $payment))->assertNotFound();
        $this->actingAs($owner)->get(route('payments.proof', $payment))->assertOk();

        $route = route('manage.payments.review', $payment);
        $this->patch($route, ['status' => Payment::VERIFIED])->assertForbidden();
        $this->actingAs($manager)->patch($route, ['status' => Payment::VERIFIED])->assertSessionHasNoErrors();
        $this->assertSame('Verified', $bill->refresh()->status());
        $this->assertSame($manager->id, $payment->refresh()->reviewed_by);
        $this->assertSame(2, $owner->unreadNotifications()->count());

        $notification = $owner->notifications()->latest()->firstOrFail();
        $this->actingAs($other)->post(route('notifications.open', $notification->id))->assertNotFound();
        $this->actingAs($owner)->post(route('notifications.open', $notification->id))->assertRedirect(route('bills.show', $bill));
        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_cashier_payment_settles_one_bill_once(): void
    {
        $bill = Bill::factory()->create();
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $payload = ['transaction_reference' => 'TEST-CASHIER-001', 'payment_date' => now()->toDateString()];
        $route = route('manage.bills.cashier', $bill);

        $this->actingAs($manager)->post($route, $payload)->assertSessionHasNoErrors();
        $this->post($route, $payload)->assertSessionHasErrors('transaction_reference');
        $this->assertDatabaseCount('payments', 1);
        $this->assertSame('Verified', $bill->refresh()->status());
    }

    public function test_manager_publishes_an_announcement_and_students_can_read_it(): void
    {
        $student = User::factory()->create();
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $data = ['title' => 'Fictional dormitory advisory', 'body' => 'Sample announcement body.'];

        $this->actingAs($student)->post(route('manage.announcements.publish'), $data)->assertForbidden();
        $this->actingAs($manager)->post(route('manage.announcements.publish'), $data)->assertSessionHasNoErrors();
        $this->actingAs($student)->get(route('announcements.index'))->assertOk()->assertSee($data['body']);
        $this->assertSame(1, $student->unreadNotifications()->count());
    }
}
