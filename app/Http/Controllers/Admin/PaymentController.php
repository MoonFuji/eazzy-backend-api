<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\PaymentResource;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Payment::query()
            ->with(['user:id,full_name,email', 'offer:id,name,level,offer_type'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('offer_id')) {
            $query->where('offer_id', $request->integer('offer_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('provider')) {
            $query->where('provider', $request->string('provider'));
        }

        if ($request->filled('from_date')) {
            $query->where('created_at', '>=', Carbon::parse($request->string('from_date'))->startOfDay());
        }

        if ($request->filled('to_date')) {
            $query->where('created_at', '<=', Carbon::parse($request->string('to_date'))->endOfDay());
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(fn($q) => $q
                    ->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('user', fn($uq) => $uq
                            ->where('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                    )
            );
        }

        if ($request->filled('min_amount')) {
            $query->where('amount_cents', '>=', $request->integer('min_amount') * 100);
        }

        if ($request->filled('max_amount')) {
            $query->where('amount_cents', '<=', $request->integer('max_amount') * 100);
        }

        $payments = $query->paginate($request->integer('per_page', 15))->withQueryString();

        return PaymentResource::collection($payments);
    }

    public function show(Payment $payment): PaymentResource
    {
        $payment->load(['user', 'offer.modules']);

        return new PaymentResource($payment);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id'      => 'required|integer|exists:users,id',
            'offer_id'     => 'required|integer|exists:offers,id',
            'amount_cents' => 'required|integer|min:0',
            'provider'     => 'required|string|max:50',
            'reference'    => 'nullable|string|max:255',
            'status'       => 'required|string|max:50',
            'paid_at'      => 'nullable|date',
            'meta'         => 'nullable|array',
        ]);

        $payment = Payment::create($validated);
        $payment->load(['user', 'offer']);

        return response()->json(['payment' => new PaymentResource($payment)], Response::HTTP_CREATED);
    }

    public function update(Request $request, Payment $payment): JsonResponse
    {
        $validated = $request->validate([
            'status'  => 'string|max:50',
            'paid_at' => 'nullable|date',
            'meta'    => 'nullable|array',
        ]);

        $payment->update($validated);
        $payment->load(['user', 'offer']);

        return response()->json(['payment' => new PaymentResource($payment->fresh())]);
    }

    public function destroy(Payment $payment): JsonResponse
    {
        $payment->delete();

        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    public function userPayments(User $user): AnonymousResourceCollection
    {
        $payments = $user->hasMany(Payment::class)
            ->with('offer')
            ->orderBy('created_at', 'desc')
            ->get();

        return PaymentResource::collection($payments);
    }

    public function stats(Request $request): JsonResponse
    {
        $fromDate = $request->filled('from_date')
            ? Carbon::parse($request->string('from_date'))->startOfDay()
            : now()->startOfMonth();

        $toDate = $request->filled('to_date')
            ? Carbon::parse($request->string('to_date'))->endOfDay()
            : now()->endOfDay();

        $stats = [
            'total_revenue_cents' => Payment::where('status', 'paid')
                ->whereBetween('created_at', [$fromDate, $toDate])
                ->sum('amount_cents'),
            'total_payments'      => Payment::whereBetween('created_at', [$fromDate, $toDate])->count(),
            'paid_payments'       => Payment::where('status', 'paid')
                ->whereBetween('created_at', [$fromDate, $toDate])
                ->count(),
            'pending_payments'    => Payment::where('status', 'pending')
                ->whereBetween('created_at', [$fromDate, $toDate])
                ->count(),
            'failed_payments'     => Payment::where('status', 'failed')
                ->whereBetween('created_at', [$fromDate, $toDate])
                ->count(),
            'by_provider'         => Payment::where('status', 'paid')
                ->whereBetween('created_at', [$fromDate, $toDate])
                ->selectRaw('provider, COUNT(*) as count, SUM(amount_cents) as total_cents')
                ->groupBy('provider')
                ->get(),
            'period'              => [
                'from' => $fromDate->toDateString(),
                'to'   => $toDate->toDateString(),
            ],
        ];

        return response()->json($stats);
    }
}
