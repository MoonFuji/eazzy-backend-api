<?php
namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Offer;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    /**
     * Dev-only endpoint to mimic a successful payment and enroll the user.
     */
    public function mockSuccess(Request $request): JsonResponse
    {
        $data = $request->validate([
            'offer_id'  => ['required', 'integer', 'exists:offers,id'],
            'provider'  => ['sometimes', 'string', 'max:50'],
            'reference' => ['sometimes', 'string', 'max:100'],
            'meta'      => ['sometimes', 'array'],
        ]);

        $user  = $request->user();
        $offer = Offer::with('modules')->findOrFail($data['offer_id']);
        $now   = now();
        $prov  = $data['provider'] ?? 'mock';
        $ref   = $data['reference'] ?? ('MOCK-' . $now->format('YmdHis') . '-' . Str::upper(Str::random(6)));

        $payment           = null;
        $enrolledModuleIds = [];

        DB::transaction(function () use ($user, $offer, $prov, $ref, $now, $data, &$payment, &$enrolledModuleIds): void {
            $payment = Payment::create([
                'user_id'      => $user->id,
                'offer_id'     => $offer->id,
                'amount_cents' => $offer->price_cents ?? 0,
                'provider'     => $prov,
                'reference'    => $ref,
                'status'       => 'succeeded',
                'paid_at'      => $now,
                'meta'         => $data['meta'] ?? null,
            ]);

            foreach ($offer->modules as $module) {
                $enrollment = Enrollment::query()->firstOrCreate(
                    [
                        'user_id'   => $user->id,
                        'module_id' => $module->id,
                    ],
                    [
                        'status'      => 'active',
                        'enrolled_at' => $now,
                    ]
                );

                $enrolledModuleIds[] = $enrollment->module_id;
            }
        });

        return response()->json([
            'message'             => 'Payment mocked as succeeded. Access granted.',
            'payment'             => [
                'id'           => $payment->id,
                'reference'    => $payment->reference,
                'status'       => $payment->status,
                'provider'     => $payment->provider,
                'amount_cents' => $payment->amount_cents,
                'paid_at'      => optional($payment->paid_at)->toISOString(),
            ],
            'offer'               => [
                'id'    => $offer->id,
                'name'  => $offer->name,
                'level' => $offer->level,
                'type'  => $offer->offer_type,
            ],
            'enrolled_module_ids' => $enrolledModuleIds,
        ]);
    }
}
