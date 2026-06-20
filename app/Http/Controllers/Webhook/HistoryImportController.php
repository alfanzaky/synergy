<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Services\MetaTrader\HistoryImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * HistoryImportController
 *
 * Thin HTTP adapter untuk endpoint import massal history trading dari MT5.
 * Dipanggil oleh HistoryImport.mq5 (script satu kali jalan).
 *
 * Semua business logic ada di HistoryImportService.
 *
 * Perbedaan dengan MetaTraderWebhookController:
 *   - Hanya memproses array `history` (tanpa positions/symbols/account sync)
 *   - Lebih permisif: menerima semua entry direction dan memproses secara batch
 *   - Dirancang untuk throughput tinggi (ribuan deal)
 *   - Idempotent: deal yang sama tidak akan pernah dobel
 */
class HistoryImportController extends Controller
{
    public function __construct(
        private readonly HistoryImportService $importService
    ) {}

    /**
     * Handle import batch dari HistoryImport.mq5
     */
    public function handle(Request $request): JsonResponse
    {
        $token = $request->header('X-Webhook-Token') ?? $request->get('webhook_token');

        if (! $token) {
            return response()->json(['error' => 'No token provided'], 401);
        }

        $portfolio = Portfolio::where('webhook_token', $token)->first();

        if (! $portfolio) {
            Log::warning('HistoryImportController: Invalid token', ['token' => $token]);

            return response()->json(['error' => 'Invalid token'], 401);
        }

        // Update last sync time
        $portfolio->update(['last_sync_at' => now()]);

        $data = $request->all();
        $history = $data['history'] ?? [];
        $batchNum = (int) ($data['batch_num'] ?? 1);
        $totalBatches = (int) ($data['total_batches'] ?? 1);

        if (empty($history) || ! is_array($history)) {
            return response()->json([
                'success' => true,
                'imported' => 0,
                'skipped' => 0,
                'message' => 'No history deals in payload',
            ]);
        }

        try {
            [$imported, $skipped] = $this->importService->import(
                $portfolio,
                $history,
                $batchNum,
                $totalBatches
            );

            return response()->json([
                'success' => true,
                'batch' => "{$batchNum}/{$totalBatches}",
                'deals_in_batch' => count($history),
                'imported' => $imported,
                'skipped' => $skipped,
            ]);

        } catch (\OverflowException $e) {
            return response()->json(['error' => $e->getMessage()], 422);

        } catch (\Exception $e) {
            Log::error('HistoryImportController: Import error', [
                'portfolio_id' => $portfolio->id,
                'batch' => $batchNum,
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
            ]);

            return response()->json(['error' => 'Import gagal: '.$e->getMessage()], 500);
        }
    }
}
