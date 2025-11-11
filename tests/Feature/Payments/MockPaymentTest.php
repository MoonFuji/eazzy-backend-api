<?php
namespace Tests\Feature\Payments;

use App\Http\Middleware\EnsureDeviceSessionIsValid;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MockPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            EnsureDeviceSessionIsValid::class,
        ]);
    }

    public function test_mock_payment_enrolls_user_modules(): void
    {
        $this->seed();

        $student = User::where('role', User::ROLE_STUDENT)->first();
        $this->actingAs($student, 'sanctum');

        $offer = Offer::with('modules')->first();
        $this->assertNotNull($offer, 'Seed should create offers');
        $moduleCount = $offer->modules->count();
        $this->assertGreaterThan(0, $moduleCount, 'Offer should have attached modules');

        $payload = [
            'offer_id' => $offer->id,
        ];

        $response = $this->postJson('/api/payments/mock-success', $payload);
        $response->assertStatus(200);

        $response->assertJsonStructure([
            'message',
            'payment' => [
                'id', 'reference', 'status', 'provider', 'amount_cents', 'paid_at',
            ],
            'offer'   => ['id', 'name', 'level', 'type'],
            'enrolled_module_ids',
        ]);

        $enrolledIds = $response->json('enrolled_module_ids');
        $this->assertCount($moduleCount, $enrolledIds);
        $this->assertEqualsCanonicalizing($offer->modules->pluck('id')->all(), $enrolledIds);
    }
}
