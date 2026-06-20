//+------------------------------------------------------------------+
//|                                          WebhookData_Config.mqh |
//|                                          Copyright 2026, alfanro  |
//+------------------------------------------------------------------+
#ifndef WEBHOOKDATA_CONFIG_MQH
#define WEBHOOKDATA_CONFIG_MQH

//--- Input parameters
input string   InpWebhookUrl   = "http://127.0.0.1:8000/webhook/mt5"; // Webhook URL
input string   InpWebhookToken = "";                                  // Webhook Token
input int      InpSyncInterval = 3;                                    // Sync Interval (Seconds)


//--- Additional data options
input bool     InpIncludeSymbols = true;                             // Include symbols prices
input bool     InpIncludeHistory = true;                             // Include trade history
input int      InpHistoryDays = 7;                                   // History range (days for routine sync)
input string   InpSymbolsList = "";                                  // Specific symbols (comma separated, empty = all MarketWatch)
input bool     InpForceBootstrapSync = false;                        // Force account bootstrap on EA start

//--- Performance optimization options
input int      InpMaxSymbols = 50;                                   // Max symbols to track (0 = unlimited)
input int      InpBootstrapBatchSize = 200;                          // Deals per account bootstrap batch
input bool     InpSkipSMA = false;                                 // Skip SMA calculation (faster sync)
input bool     InpCacheAccount = true;                             // Cache account info between syncs

//--- Global variables
string   g_headers = "";
int      g_timer_id = 0;

//--- Queue constants
#define MAX_QUEUE_SIZE 50
#define QUEUE_FILENAME "ultrasync_queue.txt"

#endif // WEBHOOKDATA_CONFIG_MQH
