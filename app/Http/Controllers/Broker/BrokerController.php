<?php

namespace App\Http\Controllers\Broker;

use App\Http\Controllers\Controller;
use App\Jobs\SyncBrokerTradesJob;
use App\Models\Portfolio;
use App\Services\MetaApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * BrokerController
 *
 * @deprecated Use the MT5 webhook pipeline (MetaTraderWebhookController + SyncMT5DataJob).
 *   This controller is kept for backward compatibility and is disabled by default.
 *   Set ENABLE_LEGACY_METAAPI=true in .env to re-enable during migration.
 */
class BrokerController extends Controller
{
    protected $metaApi;

    public function __construct(MetaApiService $metaApi)
    {
        $this->metaApi = $metaApi;

        // Legacy MetaApi path is disabled by default.
        // All MT5 synchronization should go through the webhook pipeline.
        abort_unless(
            (bool) config('app.enable_legacy_metaapi', false),
            404,
            'MetaApi sync path is disabled. Use the MT5 webhook pipeline instead.'
        );
    }

    /**
     * Connect an MT5 account
     */
    public function connectMT5(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'login' => 'required|string',
            'password' => 'required|string',
            'server' => 'required|string',
        ]);

        // Integrate with MetaApi
        $result = $this->metaApi->connectAccount([
            'name' => $request->name,
            'login' => $request->login,
            'password' => $request->password,
            'server' => $request->server,
            'platform' => 'mt5',
        ]);

        if (! $result['success']) {
            return back()->with('error', $result['message']);
        }

        // Create or update portfolio
        $portfolio = Portfolio::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'meta_api_account_id' => $result['account_id'],
            ],
            [
                'name' => $request->name,
                'connection_type' => 'broker',
                'broker_platform' => 'mt5',
                'broker_server' => $request->server,
                'connection_status' => 'connected',
                'currency' => 'USD', // Default
            ]
        );

        // Trigger immediate sync
        // Dispatch tanpa argument — job resolve MetaApiService via IoC
        SyncBrokerTradesJob::dispatch();

        return back()->with('success', 'Akun MT5 berhasil dihubungkan! Sinkronisasi sedang berjalan.');
    }

    /**
     * Sync manually
     *
     * @deprecated Gunakan webhook MT5 pipeline.
     */
    public function sync()
    {
        SyncBrokerTradesJob::dispatch();

        return back()->with('success', 'Sinkronisasi dimulai.');
    }
}
