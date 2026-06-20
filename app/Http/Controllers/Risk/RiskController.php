<?php

namespace App\Http\Controllers\Risk;

use App\Http\Controllers\Controller;
use App\Http\Requests\Risk\CalculatePositionSizeRequest;
use App\Http\Requests\Risk\StoreRiskProfileRequest;
use App\Http\Requests\Risk\UpdateRiskProfileRequest;
use App\Models\Portfolio;
use App\Models\RiskCalculation;
use App\Models\RiskProfile;
use App\Services\Risk\RiskPositionSizeService;
use App\Services\Risk\RiskProfileResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiskController extends Controller
{
    public function __construct(
        private readonly RiskPositionSizeService $riskService,
        private readonly RiskProfileResolver $profileResolver,
    ) {}

    /**
     * Get or create the active risk profile.
     */
    public function activeProfile(Request $request): JsonResponse
    {
        $request->validate([
            'portfolio_id' => 'required|integer|exists:portfolios,id',
        ]);

        $user = $request->user();
        $portfolio = Portfolio::where('id', $request->portfolio_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $profile = $this->profileResolver->resolveActiveProfile($user, $portfolio);

        return response()->json($profile);
    }

    /**
     * Update the active risk profile.
     */
    public function updateActiveProfile(UpdateRiskProfileRequest $request): JsonResponse
    {
        $request->validate([
            'portfolio_id' => 'required|integer|exists:portfolios,id',
        ]);

        $user = $request->user();
        $portfolio = Portfolio::where('id', $request->portfolio_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $profile = $this->profileResolver->resolveActiveProfile($user, $portfolio);

        $this->authorize('update', $profile);

        $profile->update($request->validated());

        return response()->json($profile->fresh());
    }

    /**
     * List the authenticated user's risk profiles.
     * Optionally filter by portfolio_id.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', RiskProfile::class);

        $query = RiskProfile::where('user_id', $request->user()->id)
            ->orderByDesc('is_active')
            ->orderByDesc('created_at');

        if ($request->filled('portfolio_id')) {
            $query->where('portfolio_id', $request->integer('portfolio_id'));
        }

        return response()->json($query->get());
    }

    /**
     * Create a new risk profile.
     */
    public function store(StoreRiskProfileRequest $request): JsonResponse
    {
        $profile = RiskProfile::create([
            'user_id' => $request->user()->id,
            ...$request->validated(),
        ]);

        return response()->json($profile, 201);
    }

    /**
     * Show a single risk profile.
     */
    public function show(Request $request, RiskProfile $riskProfile): JsonResponse
    {
        $this->authorize('view', $riskProfile);

        return response()->json($riskProfile);
    }

    /**
     * Update a risk profile.
     */
    public function update(UpdateRiskProfileRequest $request, RiskProfile $riskProfile): JsonResponse
    {
        $this->authorize('update', $riskProfile);

        $riskProfile->update($request->validated());

        return response()->json($riskProfile->fresh());
    }

    /**
     * Delete a risk profile.
     */
    public function destroy(Request $request, RiskProfile $riskProfile): JsonResponse
    {
        $this->authorize('delete', $riskProfile);

        $riskProfile->delete();

        return response()->json(null, 204);
    }

    /**
     * Calculate position size for a given input.
     * Optionally persists the calculation when `persist` is true.
     */
    public function calculate(CalculatePositionSizeRequest $request): JsonResponse
    {
        $user      = $request->user();
        $portfolio = Portfolio::where('id', $request->validated('portfolio_id'))
            ->where('user_id', $user->id)
            ->firstOrFail();

        $result = $this->riskService->calculate($user, $portfolio, $request->validated());

        // Optionally persist the calculation for history/audit
        if ($request->boolean('persist', false)) {
            RiskCalculation::create([
                'user_id'      => $user->id,
                'portfolio_id' => $portfolio->id,
                ...$result->toArray(),
            ]);
        }

        return response()->json($result->toArray());
    }
}
