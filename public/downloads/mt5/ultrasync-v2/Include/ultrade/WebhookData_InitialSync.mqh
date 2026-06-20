//+------------------------------------------------------------------+
//|                                       WebhookData_InitialSync.mqh |
//|                                          Copyright 2026, alfanro  |
//+------------------------------------------------------------------+
#ifndef WEBHOOKDATA_INITIALSYNC_MQH
#define WEBHOOKDATA_INITIALSYNC_MQH

#include "WebhookData_Config.mqh"
#include "WebhookData_DataCollector.mqh"
#include "WebhookData_JsonBuilder.mqh"
#include "WebhookData_Network.mqh"

//+------------------------------------------------------------------+
//| Check if initial sync is needed and perform it in batches        |
//+------------------------------------------------------------------+
bool CheckAndPerformInitialSync(bool server_requires_bootstrap = false)
{
   string gv_name = UltraSyncAccountKey("BootstrapComplete");
   
   // Server plan wins. Local state only skips when backend does not need bootstrap.
   if(!server_requires_bootstrap && !InpForceBootstrapSync && GlobalVariableCheck(gv_name))
   {
      Print("UltraSync: Account bootstrap already completed for this account.");
      return true;
   }
   
   // Ambil SEMUA history dari awal akun (epoch = 0)
   Print("UltraSync: === ACCOUNT BOOTSTRAP STARTED === Mengambil seluruh riwayat akun...");
   datetime epoch_start = 0;
   datetime now = TimeCurrent();
   
   if(!HistorySelect(epoch_start, now))
   {
      Print("UltraSync Error: HistorySelect for account bootstrap failed. Error: ", GetLastError());
      return false;
   }
   
   int total_deals = HistoryDealsTotal();
   Print("UltraSync: Total deals ditemukan: ", IntegerToString(total_deals));
   int batch_size = InpBootstrapBatchSize > 0 ? InpBootstrapBatchSize : 200;
   int total_batches = total_deals > 0 ? (int)MathCeil((double)total_deals / (double)batch_size) : 1;
   string session_id = BuildSyncSessionId("bootstrap");
   
   // --- Kumpulkan info akun & posisi terbuka (hanya sekali) ---
   AccountData account = CollectAccountData();
   PositionData positions[];
   int pos_count = CollectPositions(positions);
   OrderData orders[];
   int ord_count = CollectOrders(orders);
   
   int batch_num = 0;
   int total_sent = 0;
   bool all_success = true;
   ulong max_sent_ticket = 0;
   
   // --- Kirim semua deal dalam batch ---
   for(int from_idx = 0; from_idx < total_deals || (total_deals == 0 && from_idx == 0); from_idx += batch_size)
   {
      int to_idx = from_idx + batch_size;
      if(to_idx > total_deals) to_idx = total_deals;
      
      batch_num++;
      bool is_last = batch_num >= total_batches;
      Print("UltraSync: Mengirim bootstrap batch ", batch_num, "/", total_batches, " (deal ", from_idx, " - ", to_idx - 1, " dari ", total_deals, ")...");
      
      // Kumpulkan batch deals
      HistoryData history[];
      int hist_count = CollectHistoryBatch(history, from_idx, to_idx);
      
      // Posisi/order hanya dikirim di batch pertama dan terakhir.
      PositionData empty_positions[];
      OrderData empty_orders[];
      
      long ts_ms = GetTimestampMs();
      g_broker_sequence++;
      
      string json;
      if(batch_num == 1 || is_last)
         json = BuildBootstrapPayload(account, positions, pos_count, orders, ord_count, history, hist_count, session_id, batch_num, total_batches, is_last, g_broker_sequence, ts_ms, from_idx, to_idx);
      else
         json = BuildBootstrapPayload(account, empty_positions, 0, empty_orders, 0, history, hist_count, session_id, batch_num, total_batches, is_last, g_broker_sequence, ts_ms, from_idx, to_idx);
      
      string response_body = "";
      int res = SendRequestWithResponse(json, response_body);
      
      if(res == 200)
      {
         HandleServerResponse(response_body);
         total_sent += hist_count;
         ulong batch_max_ticket = MaxHistoryDealTicket(history, hist_count);
         if(batch_max_ticket > max_sent_ticket)
            max_sent_ticket = batch_max_ticket;
         Print("UltraSync: Bootstrap batch ", batch_num, " berhasil (", hist_count, " deals).");
      }
      else
      {
         Print("UltraSync Error: Bootstrap batch ", batch_num, " GAGAL (HTTP ", res, "). Menghentikan bootstrap agar batch tidak hilang.");
         all_success = false;
         break;
      }
      
      ArrayFree(history);
      
      // Jeda kecil antar batch agar server tidak terbebani
      Sleep(500);

      if(total_deals == 0)
         break;
   }
   
   ArrayFree(positions);
   ArrayFree(orders);
   
   if(all_success)
   {
      Print("UltraSync: === ACCOUNT BOOTSTRAP SELESAI === Total ", IntegerToString(total_sent), " deals berhasil dikirim dalam ", batch_num, " batch.");
      GlobalVariableSet(gv_name, 1.0);
      SaveLastDealTicket(max_sent_ticket);
      return true;
   }

   Print("UltraSync Warning: Account bootstrap belum selesai. Akan dicoba lagi saat EA di-restart atau ForceBootstrapSync aktif.");
   return false;
}

#endif // WEBHOOKDATA_INITIALSYNC_MQH
