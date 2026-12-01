<?php

namespace Tests\Feature;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExceptionTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->operator()->create();
        $this->shipment = Shipment::factory()->create(['created_by' => $this->operator->id]);
    }

    public function test_operator_can_report_an_exception_that_starts_as_open(): void
    {
        $response = $this->actingAs($this->operator)->post(route('exceptions.store'), [
            'shipment_id' => $this->shipment->id,
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'detected_at' => now()->format('Y-m-d H:i:s'),
            'description' => 'Customs requested additional commercial invoices.',
        ]);

        $exception = ShipmentException::query()->firstOrFail();

        $response->assertRedirect(route('shipments.show', $this->shipment));
        $this->assertSame(ExceptionStatus::OPEN, $exception->status);
        $this->assertSame(ExceptionSeverity::HIGH, $exception->severity);
        $this->assertSame($this->operator->id, $exception->reported_by);
        $this->assertDatabaseHas('notifications', ['shipment_id' => $this->shipment->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'exception.opened']);
    }

    public function test_exception_follows_open_investigating_resolved(): void
    {
        $exception = ShipmentException::factory()->create([
            'shipment_id' => $this->shipment->id,
            'status' => ExceptionStatus::OPEN,
            'reported_by' => $this->operator->id,
        ]);

        $this->actingAs($this->operator)
            ->patch(route('exceptions.update', $exception), ['status' => 'INVESTIGATING'])
            ->assertRedirect();

        $this->assertSame(ExceptionStatus::INVESTIGATING, $exception->fresh()->status);

        $this->actingAs($this->operator)
            ->patch(route('exceptions.update', $exception), [
                'status' => 'RESOLVED',
                'resolution_notes' => 'Customs cleared the cargo after receiving the invoices.',
            ])
            ->assertRedirect();

        $exception->refresh();
        $this->assertSame(ExceptionStatus::RESOLVED, $exception->status);
        $this->assertNotNull($exception->resolved_at);
        $this->assertSame($this->operator->id, $exception->resolved_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'exception.updated']);
    }

    public function test_resolving_requires_resolution_notes(): void
    {
        $exception = ShipmentException::factory()->create([
            'shipment_id' => $this->shipment->id,
            'status' => ExceptionStatus::INVESTIGATING,
            'reported_by' => $this->operator->id,
        ]);

        $response = $this->actingAs($this->operator)
            ->from(route('exceptions.index'))
            ->patch(route('exceptions.update', $exception), ['status' => 'RESOLVED']);

        $response->assertSessionHasErrors(['resolution_notes' => 'Resolution notes are required when resolving an exception.']);
        $this->assertSame(ExceptionStatus::INVESTIGATING, $exception->fresh()->status);
    }

    public function test_resolved_is_terminal(): void
    {
        $exception = ShipmentException::factory()->create([
            'shipment_id' => $this->shipment->id,
            'status' => ExceptionStatus::RESOLVED,
            'reported_by' => $this->operator->id,
            'resolved_at' => now(),
            'resolved_by' => $this->operator->id,
            'resolution_notes' => 'Already handled.',
        ]);

        $response = $this->actingAs($this->operator)
            ->from(route('exceptions.index'))
            ->patch(route('exceptions.update', $exception), ['status' => 'OPEN']);

        $response->assertSessionHasErrors('status');
        $this->assertSame(ExceptionStatus::RESOLVED, $exception->fresh()->status);
    }

    public function test_customers_cannot_manage_exceptions(): void
    {
        $exception = ShipmentException::factory()->create([
            'shipment_id' => $this->shipment->id,
            'status' => ExceptionStatus::OPEN,
        ]);
        $customer = User::query()->findOrFail($this->shipment->customer_id);

        $this->actingAs($customer)
            ->patch(route('exceptions.update', $exception), ['status' => 'INVESTIGATING'])
            ->assertForbidden();
    }

    public function test_api_can_open_and_resolve_an_exception(): void
    {
        $admin = User::factory()->admin()->create();

        $open = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/shipments/{$this->shipment->id}/exceptions", [
                'type' => 'WEATHER_DELAY',
                'severity' => 'MEDIUM',
                'detected_at' => now()->format('Y-m-d H:i:s'),
                'description' => 'Typhoon warning delays the vessel by 36 hours.',
            ]);

        $open->assertCreated()->assertJsonPath('data.status', 'OPEN');
        $exceptionId = $open->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/exceptions/{$exceptionId}", [
                'status' => 'RESOLVED',
                'resolution_notes' => 'Rerouted through an alternative corridor.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'RESOLVED');
    }
}
