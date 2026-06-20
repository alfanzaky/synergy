//+------------------------------------------------------------------+
//|                                       WebhookData_JsonBuilder.mqh |
//|                                          Copyright 2026, alfanro  |
//+------------------------------------------------------------------+
#ifndef WEBHOOKDATA_JSONBUILDER_MQH
#define WEBHOOKDATA_JSONBUILDER_MQH

#include "WebhookData_Config.mqh"
#include "WebhookData_DataCollector.mqh"
#include "WebhookData_Utils.mqh"

//+------------------------------------------------------------------+
//| Build positions JSON array                                       |
//+------------------------------------------------------------------+
string BuildPositionsJson(const PositionData &positions[], int count)
{
   if(count == 0) return "";
   
   string json = "";
   string item;
   
   for(int i = 0; i < count; i++)
   {
      if(i > 0) json += ",";
      
      StringConcatenate(item, "{",
         "\"ticket\":", IntegerToString(positions[i].ticket), ",",
         "\"symbol\":\"", JsonEscape(positions[i].symbol), "\",",
         "\"type\":\"", positions[i].type, "\",",
         "\"volume\":", DoubleToString(positions[i].volume, 2), ",",
         "\"price_open\":", DoubleToString(positions[i].price_open, 5), ",",
         "\"price_current\":", DoubleToString(positions[i].price_current, 5), ",",
         "\"sl\":", DoubleToString(positions[i].sl, 5), ",",
         "\"tp\":", DoubleToString(positions[i].tp, 5), ",",
         "\"commission\":", DoubleToString(positions[i].commission, 2), ",",
         "\"swap\":", DoubleToString(positions[i].swap, 2), ",",
         "\"profit\":", DoubleToString(positions[i].profit, 2), ",",
         "\"time_open\":", IntegerToString(positions[i].time_open),
         "}");
      
      json += item;
   }
   return json;
}

//+------------------------------------------------------------------+
//| Build orders JSON array                                          |
//+------------------------------------------------------------------+
string BuildOrdersJson(const OrderData &orders[], int count)
{
   if(count == 0) return "";
   
   string json = "";
   string item;
   
   for(int i = 0; i < count; i++)
   {
      if(i > 0) json += ",";
      
      StringConcatenate(item, "{",
         "\"ticket\":", IntegerToString(orders[i].ticket), ",",
         "\"symbol\":\"", JsonEscape(orders[i].symbol), "\",",
         "\"type\":\"", orders[i].type, "\",",
         "\"volume\":", DoubleToString(orders[i].volume, 2), ",",
         "\"price_order\":", DoubleToString(orders[i].price_order, 5), ",",
         "\"price_current\":", DoubleToString(orders[i].price_current, 5), ",",
         "\"tp\":", DoubleToString(orders[i].tp, 5), ",",
         "\"sl\":", DoubleToString(orders[i].sl, 5), ",",
         "\"time_setup\":", IntegerToString(orders[i].time_setup),
         "}");
      
      json += item;
   }
   return json;
}

//+------------------------------------------------------------------+
//| Build symbols JSON array                                         |
//+------------------------------------------------------------------+
string BuildSymbolsJson(const SymbolData &symbols[], int count)
{
   if(count == 0) return "";
   
   string json = "";
   string item;
   
   for(int i = 0; i < count; i++)
   {
      if(i > 0) json += ",";
      
      StringConcatenate(item, "{",
         "\"symbol\":\"", JsonEscape(symbols[i].symbol), "\",",
         "\"bid\":", DoubleToString(symbols[i].bid, 5), ",",
         "\"ask\":", DoubleToString(symbols[i].ask, 5), ",",
         "\"spread\":", IntegerToString(symbols[i].spread), ",",
         "\"high_d1\":", DoubleToString(symbols[i].high_d1, 5), ",",
         "\"low_d1\":", DoubleToString(symbols[i].low_d1, 5), ",",
         "\"high_h1\":", DoubleToString(symbols[i].high_h1, 5), ",",
         "\"low_h1\":", DoubleToString(symbols[i].low_h1, 5), ",",
         "\"day_volume\":", IntegerToString(symbols[i].day_volume), ",",
         "\"sma_20\":", DoubleToString(symbols[i].sma_20, 5), ",",
         "\"last\":", DoubleToString(symbols[i].last, 5),
         "}");
      
      json += item;
   }
   return json;
}

//+------------------------------------------------------------------+
//| Build broker symbol specs JSON array                            |
//+------------------------------------------------------------------+
string BuildSymbolSpecsJson(const SymbolSpecData &specs[], int count)
{
   if(count == 0) return "";

   string json = "";
   string item;

   for(int i = 0; i < count; i++)
   {
      if(i > 0) json += ",";

      StringConcatenate(item, "{",
         "\"symbol\":\"", JsonEscape(specs[i].symbol), "\",",
         "\"digits\":", IntegerToString(specs[i].digits), ",",
         "\"point\":", DoubleToString(specs[i].point, 10), ",",
         "\"contract_size\":", DoubleToString(specs[i].contract_size, 4), ",",
         "\"tick_size\":", DoubleToString(specs[i].tick_size, 10), ",",
         "\"tick_value\":", DoubleToString(specs[i].tick_value, 8), ",",
         "\"volume_min\":", DoubleToString(specs[i].volume_min, 4), ",",
         "\"volume_max\":", DoubleToString(specs[i].volume_max, 4), ",",
         "\"volume_step\":", DoubleToString(specs[i].volume_step, 4), ",",
         "\"profit_currency\":\"", JsonEscape(specs[i].profit_currency), "\",",
         "\"margin_currency\":\"", JsonEscape(specs[i].margin_currency), "\",",
         "\"base_currency\":\"", JsonEscape(specs[i].base_currency), "\",",
         "\"trade_calc_mode\":", IntegerToString(specs[i].trade_calc_mode),
         "}");

      json += item;
   }
   return json;
}

//+------------------------------------------------------------------+
//| Build history JSON array                                         |
//+------------------------------------------------------------------+
string BuildHistoryJson(const HistoryData &history[], int count)
{
   if(count == 0) return "";
   
   string json = "";
   string item;
   
   for(int i = 0; i < count; i++)
   {
      if(i > 0) json += ",";
      
      StringConcatenate(item, "{",
         "\"ticket\":", IntegerToString(history[i].ticket), ",",
         "\"position_id\":", IntegerToString(history[i].position_id), ",",
         "\"symbol\":\"", JsonEscape(history[i].symbol), "\",",
         "\"type\":\"", history[i].type, "\",",
         "\"entry\":\"", history[i].entry, "\",",
         "\"volume\":", DoubleToString(history[i].volume, 2), ",",
         "\"price\":", DoubleToString(history[i].price, 5), ",",
         "\"profit\":", DoubleToString(history[i].profit, 2), ",",
         "\"swap\":", DoubleToString(history[i].swap, 2), ",",
         "\"commission\":", DoubleToString(history[i].commission, 2), ",",
         "\"time\":", IntegerToString(history[i].time), ",",
         "\"comment\":\"", JsonEscape(history[i].comment), "\"",
         "}");
      
      json += item;
   }
   return json;
}

//+------------------------------------------------------------------+
//| Build account JSON object                                        |
//+------------------------------------------------------------------+
string BuildAccountJson(const AccountData &account)
{
   string result;
   StringConcatenate(result, "{",
      "\"login\":", IntegerToString(account.login), ",",
      "\"server\":\"", JsonEscape(account.server), "\",",
      "\"balance\":", DoubleToString(account.balance, 2), ",",
      "\"credit\":", DoubleToString(account.credit, 2), ",",
      "\"equity\":", DoubleToString(account.equity, 2), ",",
      "\"profit\":", DoubleToString(account.profit, 2), ",",
      "\"margin\":", DoubleToString(account.margin, 2), ",",
      "\"free_margin\":", DoubleToString(account.free_margin, 2), ",",
      "\"margin_level\":", DoubleToString(account.margin_level, 2), ",",
      "\"margin_call\":", DoubleToString(account.margin_call, 2), ",",
      "\"stop_out\":", DoubleToString(account.stop_out, 2), ",",
      "\"currency\":\"", JsonEscape(account.currency), "\"",
      "}");
   return result;
}

string BuildBrokerTimeJson()
{
   datetime server_time = TimeTradeServer();
   datetime gmt_time = TimeGMT();
   int offset_seconds = (int)(server_time - gmt_time);
   int offset_minutes = (int)MathRound((double)offset_seconds / 60.0);
   double offset_hours = (double)offset_seconds / 3600.0;

   string result;
   StringConcatenate(result, "{",
      "\"server_time\":", IntegerToString((long)server_time), ",",
      "\"gmt_time\":", IntegerToString((long)gmt_time), ",",
      "\"server_offset_seconds\":", IntegerToString(offset_seconds), ",",
      "\"server_offset_minutes\":", IntegerToString(offset_minutes), ",",
      "\"server_offset_hours\":", DoubleToString(offset_hours, 2),
      "}");
   return result;
}

//+------------------------------------------------------------------+
//| Build complete JSON payload                                      |
//+------------------------------------------------------------------+
string BuildJsonPayload(
   const AccountData &account,
   const PositionData &positions[],
   int pos_count,
   const OrderData &orders[],
   int ord_count,
   const SymbolData &symbols[],
   int sym_count,
   const HistoryData &history[],
   int hist_count,
   long sequence,
   long timestamp_ms,
   string event_type)
{
   string json;
   StringConcatenate(json, "{",
      "\"type\":\"" + event_type + "\",",
      "\"event_type\":\"" + event_type + "\",",
      "\"broker_sequence\":", IntegerToString(sequence), ",",
      "\"broker_timestamp_ms\":", IntegerToString(timestamp_ms), ",",
      "\"timestamp\":", IntegerToString(TimeCurrent()), ",",
      "\"broker_time\":", BuildBrokerTimeJson(), ",",
      "\"account_login\":\"", IntegerToString(account.login), "\",",
      "\"server\":\"", JsonEscape(account.server), "\",",
      "\"account\":", BuildAccountJson(account), ",",
      "\"positions\":[", BuildPositionsJson(positions, pos_count), "],",
      "\"orders\":[", BuildOrdersJson(orders, ord_count), "],",
      "\"symbols\":[", BuildSymbolsJson(symbols, sym_count), "],",
      "\"history\":[", BuildHistoryJson(history, hist_count), "]",
      "}");
   return json;
}

string BuildHelloPayload(const AccountData &account, long sequence, long timestamp_ms)
{
   string json;
   StringConcatenate(json, "{",
      "\"type\":\"hello\",",
      "\"event_type\":\"hello\",",
      "\"broker_sequence\":", IntegerToString(sequence), ",",
      "\"broker_timestamp_ms\":", IntegerToString(timestamp_ms), ",",
      "\"timestamp\":", IntegerToString(TimeCurrent()), ",",
      "\"broker_time\":", BuildBrokerTimeJson(), ",",
      "\"account_login\":\"", IntegerToString(account.login), "\",",
      "\"server\":\"", JsonEscape(account.server), "\",",
      "\"account\":", BuildAccountJson(account),
      "}");
   return json;
}

string BuildBootstrapPayload(
   const AccountData &account,
   const PositionData &positions[],
   int pos_count,
   const OrderData &orders[],
   int ord_count,
   const HistoryData &history[],
   int hist_count,
   string session_id,
   int batch_number,
   int total_batches,
   bool is_last,
   long sequence,
   long timestamp_ms,
   int from_index,
   int to_index)
{
   string json;
   StringConcatenate(json, "{",
      "\"type\":\"bootstrap_history_batch\",",
      "\"event_type\":\"bootstrap_history_batch\",",
      "\"session_id\":\"", JsonEscape(session_id), "\",",
      "\"account_login\":\"", IntegerToString(account.login), "\",",
      "\"server\":\"", JsonEscape(account.server), "\",",
      "\"batch_number\":", IntegerToString(batch_number), ",",
      "\"total_batches\":", IntegerToString(total_batches), ",",
      "\"is_last\":", (is_last ? "true" : "false"), ",",
      "\"cursor\":\"", IntegerToString((long)MaxHistoryDealTicket(history, hist_count)), "\",",
      "\"deal_range\":{\"from\":", IntegerToString(from_index), ",\"to\":", IntegerToString(to_index), "},",
      "\"broker_sequence\":", IntegerToString(sequence), ",",
      "\"broker_timestamp_ms\":", IntegerToString(timestamp_ms), ",",
      "\"timestamp\":", IntegerToString(TimeCurrent()), ",",
      "\"broker_time\":", BuildBrokerTimeJson(), ",",
      "\"account\":", BuildAccountJson(account), ",",
      "\"positions\":[", BuildPositionsJson(positions, pos_count), "],",
      "\"orders\":[", BuildOrdersJson(orders, ord_count), "],",
      "\"history\":[", BuildHistoryJson(history, hist_count), "]",
      "}");
   return json;
}

string BuildLivePayload(
   const AccountData &account,
   const PositionData &positions[],
   int pos_count,
   const OrderData &orders[],
   int ord_count,
   const HistoryData &history[],
   int hist_count,
   ulong last_deal_ticket,
   long sequence,
   long timestamp_ms)
{
   string json;
   StringConcatenate(json, "{",
      "\"type\":\"live_sync\",",
      "\"event_type\":\"live_sync\",",
      "\"account_login\":\"", IntegerToString(account.login), "\",",
      "\"server\":\"", JsonEscape(account.server), "\",",
      "\"last_accepted_deal_ticket\":\"", IntegerToString((long)last_deal_ticket), "\",",
      "\"broker_sequence\":", IntegerToString(sequence), ",",
      "\"broker_timestamp_ms\":", IntegerToString(timestamp_ms), ",",
      "\"timestamp\":", IntegerToString(TimeCurrent()), ",",
      "\"broker_time\":", BuildBrokerTimeJson(), ",",
      "\"account\":", BuildAccountJson(account), ",",
      "\"positions\":[", BuildPositionsJson(positions, pos_count), "],",
      "\"orders\":[", BuildOrdersJson(orders, ord_count), "],",
      "\"history\":[", BuildHistoryJson(history, hist_count), "]",
      "}");
   return json;
}

string BuildSymbolSpecsPayload(
   const AccountData &account,
   const SymbolSpecData &specs[],
   int spec_count,
   string session_id,
   long sequence,
   long timestamp_ms)
{
   string json;
   StringConcatenate(json, "{",
      "\"type\":\"symbol_specs\",",
      "\"event_type\":\"symbol_specs\",",
      "\"session_id\":\"", JsonEscape(session_id), "\",",
      "\"account_login\":\"", IntegerToString(account.login), "\",",
      "\"server\":\"", JsonEscape(account.server), "\",",
      "\"broker_sequence\":", IntegerToString(sequence), ",",
      "\"broker_timestamp_ms\":", IntegerToString(timestamp_ms), ",",
      "\"timestamp\":", IntegerToString(TimeCurrent()), ",",
      "\"broker_time\":", BuildBrokerTimeJson(), ",",
      "\"account\":", BuildAccountJson(account), ",",
      "\"symbol_specs\":[", BuildSymbolSpecsJson(specs, spec_count), "]",
      "}");
   return json;
}

#endif // WEBHOOKDATA_JSONBUILDER_MQH
