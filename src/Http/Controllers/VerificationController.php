<?php

namespace Whilesmart\Verifications\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Whilesmart\OwnerAccess\Concerns\AuthorizesOwnerController;
use Whilesmart\Verifications\Enums\VerificationStatus;
use Whilesmart\Verifications\Events\VerificationApproved;
use Whilesmart\Verifications\Events\VerificationRejected;
use Whilesmart\Verifications\Events\VerificationSubmitted;
use Whilesmart\Verifications\Http\Requests\StoreVerificationRequest;
use Whilesmart\Verifications\Http\Requests\UpdateVerificationRequest;
use Whilesmart\Verifications\Http\Resources\VerificationResource;
use Whilesmart\Verifications\Models\Verification;

class VerificationController extends Controller
{
    use AuthorizesOwnerController;

    public function index(Request $request): JsonResponse
    {
        $model = $this->model();
        $query = $this->scopeAccessibleOwners($model::query(), $request->user());

        if ($request->filled('owner_type') && $request->filled('owner_id')) {
            $query->where('owner_type', $request->input('owner_type'))
                ->where('owner_id', $request->input('owner_id'));
        }

        if ($request->filled('verifiable_type') && $request->filled('verifiable_id')) {
            $query->where('verifiable_type', $request->input('verifiable_type'))
                ->where('verifiable_id', $request->input('verifiable_id'));
        }

        if ($request->filled('purpose')) {
            $query->where('purpose', $request->input('purpose'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('q')) {
            $term = '%'.strtolower($request->input('q')).'%';
            $query->whereRaw('lower(reference) like ?', [$term]);
        }

        $verifications = $query->latest()->paginate((int) $request->input('per_page', 25));

        return response()->json([
            'success' => true,
            'data' => VerificationResource::collection($verifications)->response()->getData(true),
        ]);
    }

    public function store(StoreVerificationRequest $request): JsonResponse
    {
        $model = $this->model();
        $verification = $model::create($request->validated());

        VerificationSubmitted::dispatch($verification);

        return response()->json([
            'success' => true,
            'data' => new VerificationResource($verification),
        ], 201);
    }

    public function show(Request $request, $verification): JsonResponse
    {
        $this->authorizeAccessTo($verification, $request->user());

        return response()->json([
            'success' => true,
            'data' => new VerificationResource($verification),
        ]);
    }

    public function update(UpdateVerificationRequest $request, $verification): JsonResponse
    {
        $this->authorizeAccessTo($verification, $request->user());
        $verification->update($request->validated());

        return response()->json([
            'success' => true,
            'data' => new VerificationResource($verification->fresh()),
        ]);
    }

    public function destroy(Request $request, $verification): JsonResponse
    {
        $this->authorizeAccessTo($verification, $request->user());
        $verification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Verification deleted.',
        ]);
    }

    public function approve(Request $request, $verification): JsonResponse
    {
        return $this->transition($request, $verification, VerificationStatus::Approved, VerificationApproved::class);
    }

    public function reject(Request $request, $verification): JsonResponse
    {
        return $this->transition($request, $verification, VerificationStatus::Rejected, VerificationRejected::class);
    }

    public function reset(Request $request, $verification): JsonResponse
    {
        return $this->transition($request, $verification, VerificationStatus::Pending, null);
    }

    private function transition(Request $request, $verification, VerificationStatus $status, ?string $event): JsonResponse
    {
        $this->authorizeAccessTo($verification, $request->user());

        $validated = $request->validate([
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $verification->transitionTo(
            $status,
            $request->user()?->getAuthIdentifier(),
            $validated['reference'] ?? null,
            $validated['notes'] ?? null,
        );

        if ($event) {
            $event::dispatch($verification);
        }

        return response()->json([
            'success' => true,
            'data' => new VerificationResource($verification->fresh()),
        ]);
    }

    private function model(): string
    {
        return config('verifications.model', Verification::class);
    }
}
