//+------------------------------------------------------------------+
//|                                     WebhookData_v2_Optimized.mq5 |
//|                                          Copyright 2026, alfanro  |
//|                                             https://ultrader.pro  |
//+------------------------------------------------------------------+
#property copyright "Copyright 2026, alfanro"
#property link      "https://ultrader.pro"
#property version   "2.10"
#property strict
#property description "Optimized Expert Advisor for Real-time Sync with Queue Support"

#include <ultrade/WebhookData_Config.mqh>
#include <ultrade/WebhookData_Utils.mqh>
#include <ultrade/WebhookData_Network.mqh>
#include <ultrade/WebhookData_DataCollector.mqh>
#include <ultrade/WebhookData_JsonBuilder.mqh>

void HandleServerResponse(string response_body);

#include <ultrade/WebhookData_InitialSync.mqh>

// Global variables
datetime g_last_full_sync = 0;
datetime g_last_tick_sync = 0;
ulong    g_last_accepted_deal_ticket = 0;

bool ResponseNeedsBootstrap(string response_body)
{
   return StringFind(response_body, "\"bootstrap_required\":true") >= 0
      || StringFind(response_body, "\"next_mode\":\"bootstrap\"") >= 0;
}

string ExtractRequestedSymbolsFromResponse(string response_body)
{
   int key_pos = StringFind(response_body, "\"request_symbol_specs\"");
   if(key_pos < 0)
      return "";

   int start_pos = StringFind(response_body, "[", key_pos);
   int end_pos = StringFind(response_body, "]", start_pos);
   if(start_pos < 0 || end_pos <= start_pos)
      return "";

   string array_text = StringSubstr(response_body, start_pos + 1, end_pos - start_pos - 1);
   StringReplace(array_text, "\"", "");
   StringReplace(array_text, "\\/", "/");
   StringReplace(array_text, " ", "");
   StringReplace(array_text, "\n", "");
   StringReplace(array_text, "\r", "");

   return array_text;
}

int CountJsonOccurrences(string text, string needle)
{
   int count = 0;
   int pos = 0;
   int needle_len = StringLen(needle);

   if(needle_len == 0)
      return 0;

   while(true)
   {
      pos = StringFind(text, needle, pos);
      if(pos < 0)
         break;

      count++;
      pos += needle_len;
   }

   return count;
}

void SendRequestedSymbolSpecs(string requested_symbols_csv)
{
   if(StringLen(requested_symbols_csv) == 0)
      return;

   Print("UltraSync: Server requested symbol specs trigger for [", requested_symbols_csv, "]. Sending all visible Market Watch specs.");

   SymbolSpecData specs[];
   int spec_count = CollectMarketWatchSymbolSpecs(specs);
   if(spec_count == 0)
   {
      Print("UltraSync: Server requested symbol specs, but no visible Market Watch specs could be collected.");
      return;
   }

   AccountData account = CollectAccountData();
   long ts_ms = GetTimestampMs();
   g_broker_sequence++;

   string json = BuildSymbolSpecsPayload(account, specs, spec_count, BuildSyncSessionId("symbol-specs"), g_broker_sequence, ts_ms);
   int json_symbol_count = CountJsonOccurrences(json, "\"symbol\":\"");
   Print("UltraSync: Final symbol_specs count = ", IntegerToString(json_symbol_count), ", JSON length = ", IntegerToString(StringLen(json)), " chars.");

   int res = SendRequest(json);
   Print("UltraSync: Symbol specs HTTP status = ", IntegerToString(res), ".");

   if(res == 200)
      Print("UltraSync: Market Watch symbol specs sent for ", IntegerToString(spec_count), " symbol(s).");
   else
      Print("UltraSync Warning: Symbol specs sync failed with HTTP ", res, ".");

   ArrayFree(specs);
}

void HandleServerResponse(string response_body)
{
   string requested_symbols = ExtractRequestedSymbolsFromResponse(response_body);
   if(StringLen(requested_symbols) > 0)
      SendRequestedSymbolSpecs(requested_symbols);
}

bool SendHelloAndShouldBootstrap()
{
   AccountData account = CollectAccountData();
   long ts_ms = GetTimestampMs();
   g_broker_sequence++;

   string response_body = "";
   string json = BuildHelloPayload(account, g_broker_sequence, ts_ms);
   int res = SendRequestWithResponse(json, response_body);

   if(res == 200)
   {
      Print("UltraSync: Hello acknowledged by Ultrader.");
      HandleServerResponse(response_body);
      return ResponseNeedsBootstrap(response_body);
   }

   Print("UltraSync Warning: Hello failed. Falling back to local bootstrap state.");
   return !GlobalVariableCheck(UltraSyncAccountKey("BootstrapComplete"));
}

//+------------------------------------------------------------------+
//| Expert initialization function                                   |
//+------------------------------------------------------------------+
int OnInit()
{
   Print("UltraSync v2: Initializing...");
   
   // Inisialisasi sequence dari waktu saat ini agar unik tiap restart
   g_broker_sequence = (long)TimeCurrent();
   
   // Kita buat default header, meskipun token kosong (user bisa isi via F7 Properties nanti)
   g_headers = "Content-Type: application/json\r\n" + "X-Webhook-Token: " + InpWebhookToken + "\r\n";
   g_last_accepted_deal_ticket = LoadLastDealTicket();
   
   bool server_requires_bootstrap = SendHelloAndShouldBootstrap();
   bool bootstrap_ok = CheckAndPerformInitialSync(server_requires_bootstrap);
   if(bootstrap_ok)
      g_last_accepted_deal_ticket = LoadLastDealTicket();
   
   // Set timer berdasarkan user input interval (fallback / backup sync)
   EventSetTimer(InpSyncInterval); 
   
   Print("UltraSync v2: Ready. Bootstrap=", (bootstrap_ok ? "ok" : "pending"), ". Live incremental sync enabled.");
   return(INIT_SUCCEEDED);
}

void OnDeinit(const int reason) { EventKillTimer(); }

//+------------------------------------------------------------------+
//| OnTick - Sync harga simbol secara real-time (Max 1x/detik)        |
//+------------------------------------------------------------------+
void OnTick()
{
   // Hanya sinkronisasi harga jika interval 1 detik terlewati (mencegah spam berlebih)
   if(TimeCurrent() - g_last_tick_sync >= 1)
   {
      SyncOnlyPrices();
      g_last_tick_sync = TimeCurrent();
   }
}

//+------------------------------------------------------------------+
//| OnTradeTransaction - Sync instan saat ada trading (Entry/Exit)   |
//+------------------------------------------------------------------+
void OnTradeTransaction(const MqlTradeTransaction& trans,
                        const MqlTradeRequest& request,
                        const MqlTradeResult& result)
{
   // Picu live incremental sync jika ada deal baru atau history deal baru
   if(trans.type == TRADE_TRANSACTION_DEAL_ADD || trans.type == TRADE_TRANSACTION_HISTORY_ADD)
   {
      Print("UltraSync: Trade event detected. Syncing live incremental state...");
      SyncData();
      g_last_full_sync = TimeCurrent();
   }
}

//+------------------------------------------------------------------+
//| OnTimer - Sinkronisasi berkala (Backup & State reconciliation)   |
//+------------------------------------------------------------------+
void OnTimer()
{
   SyncData();
   g_last_full_sync = TimeCurrent();
}

//+------------------------------------------------------------------+
//| Sync Only Prices (Sangat ringan untuk dikirim tiap detik)        |
//+------------------------------------------------------------------+
void SyncOnlyPrices()
{
   SymbolData symbols[];
   int sym_count = CollectSymbols(symbols);
   long ts_ms = GetTimestampMs();
   g_broker_sequence++;
   
   string json = "{";
   json += "\"type\":\"price\",";
   json += "\"broker_sequence\":" + IntegerToString(g_broker_sequence) + ",";
   json += "\"broker_timestamp_ms\":" + IntegerToString(ts_ms) + ",";
   json += "\"event_type\":\"price\",";
   json += "\"timestamp\":" + IntegerToString(TimeCurrent()) + ",";
   json += "\"broker_time\":" + BuildBrokerTimeJson() + ",";
   json += "\"symbols\":[";
   for(int i=0; i<sym_count; i++) {
      json += "{\"symbol\":\""+symbols[i].symbol+"\",\"bid\":"+DoubleToString(symbols[i].bid,_Digits)+",\"ask\":"+DoubleToString(symbols[i].ask,_Digits)+"}";
      if(i < sym_count-1) json += ",";
   }
   json += "]}";
   
   ArrayFree(symbols);
   SendRequest(json); 
}

//+------------------------------------------------------------------+
//| Live Incremental Sync (Account, Positions, Orders, New Deals)     |
//+------------------------------------------------------------------+
void SyncData()
{
   AccountData account = CollectAccountData();
   
   PositionData positions[];
   int pos_count = CollectPositions(positions);
   
   OrderData orders[];
   int ord_count = CollectOrders(orders);
   
   HistoryData history[];
   int hist_count = CollectHistorySinceTicket(history, g_last_accepted_deal_ticket);
   
   long ts_ms = GetTimestampMs();
   g_broker_sequence++;
   
   string json = BuildLivePayload(account, positions, pos_count, orders, ord_count, history, hist_count, g_last_accepted_deal_ticket, g_broker_sequence, ts_ms);
   
   QueueProcess();
   
   string response_body = "";
   int res = SendRequestWithResponse(json, response_body);
   
   if(res != 200)
   {
      if(_LastError != 4014)
      {
         Print("UltraSync: Sync failed, adding to queue...");
         QueueAdd(json);
      }
      else 
      {
         Print("UltraSync Error: 4014. Check URL lists in MT5 Options.");
      }
   }
   else 
   {
      ulong max_ticket = MaxHistoryDealTicket(history, hist_count);
      if(max_ticket > g_last_accepted_deal_ticket)
      {
         g_last_accepted_deal_ticket = max_ticket;
         SaveLastDealTicket(g_last_accepted_deal_ticket);
      }

      HandleServerResponse(response_body);
      Print("UltraSync: Live Sync OK at ", TimeToString(TimeCurrent()), ". New deals: ", IntegerToString(hist_count));
   }

   ArrayFree(positions);
   ArrayFree(orders);
   ArrayFree(history);
}
