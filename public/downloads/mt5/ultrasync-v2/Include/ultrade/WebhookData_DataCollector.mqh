//+------------------------------------------------------------------+
//|                                    WebhookData_DataCollector.mqh |
//|                                          Copyright 2026, alfanro  |
//+------------------------------------------------------------------+
#ifndef WEBHOOKDATA_DATACOLLECTOR_MQH
#define WEBHOOKDATA_DATACOLLECTOR_MQH

#include "WebhookData_Config.mqh"
#include "WebhookData_Utils.mqh"

//--- Data structure for account info
struct AccountData
{
   long     login;
   string   server;
   double   balance;
   double   credit;
   double   equity;
   double   profit;
   double   margin;
   double   free_margin;
   double   margin_level;
   double   margin_call;
   double   stop_out;
   string   currency;
};

//--- Data structure for position
struct PositionData
{
   ulong    ticket;
   string   symbol;
   string   type;
   double   volume;
   double   price_open;
   double   price_current;
   double   sl;
   double   tp;
   double   commission;
   double   swap;
   double   profit;
   long     time_open;
};

//--- Data structure for pending order
struct OrderData
{
   ulong    ticket;
   string   symbol;
   string   type;
   double   volume;
   double   price_order;
   double   price_current;
   double   tp;
   double   sl;
   long     time_setup;
};

//--- Data structure for symbol prices
struct SymbolData
{
   string   symbol;
   double   bid;
   double   ask;
   long     spread;
   double   high_d1;
   double   low_d1;
   double   high_h1;
   double   low_h1;
   long     day_volume;
   double   sma_20;
   double   last;
};

//--- Data structure for history deal
struct HistoryData
{
   ulong    ticket;
   long     position_id;
   string   symbol;
   string   type;
   string   entry;   // New field for DEAL_ENTRY
   double   volume;
   double   price;
   double   profit;
   double   swap;
   double   commission;
   long     time;
   string   comment;
};

//--- Data structure for broker symbol specs
struct SymbolSpecData
{
   string   symbol;
   int      digits;
   double   point;
   double   contract_size;
   double   tick_size;
   double   tick_value;
   double   volume_min;
   double   volume_max;
   double   volume_step;
   string   profit_currency;
   string   margin_currency;
   string   base_currency;
   long     trade_calc_mode;
};

//--- Cache variables for performance
AccountData    g_cached_account;
datetime       g_last_account_update = 0;

//+------------------------------------------------------------------+
//| Collect account information                                      |
//+------------------------------------------------------------------+
AccountData CollectAccountData()
{
   // Return cached data if available and recent (< 1 second old)
   if(InpCacheAccount && g_last_account_update > 0 && 
      TimeCurrent() - g_last_account_update < 1)
   {
      return g_cached_account;
   }
   
   AccountData data;
   data.login = AccountInfoInteger(ACCOUNT_LOGIN);
   data.server = AccountInfoString(ACCOUNT_SERVER);
   data.balance = AccountInfoDouble(ACCOUNT_BALANCE);
   data.credit  = AccountInfoDouble(ACCOUNT_CREDIT);
   data.equity  = AccountInfoDouble(ACCOUNT_EQUITY);
   data.profit  = AccountInfoDouble(ACCOUNT_PROFIT);
   data.margin  = AccountInfoDouble(ACCOUNT_MARGIN);
   data.free_margin = AccountInfoDouble(ACCOUNT_MARGIN_FREE);
   data.margin_level = AccountInfoDouble(ACCOUNT_MARGIN_LEVEL);
   data.margin_call = AccountInfoDouble(ACCOUNT_MARGIN_SO_CALL);
   data.stop_out = AccountInfoDouble(ACCOUNT_MARGIN_SO_SO);
   data.currency = AccountInfoString(ACCOUNT_CURRENCY);
   
   // Cache the result
   g_cached_account = data;
   g_last_account_update = TimeCurrent();
   
   return data;
}

//+------------------------------------------------------------------+
//| Collect open positions                                           |
//+------------------------------------------------------------------+
int CollectPositions(PositionData &positions[])
{
   int total = PositionsTotal();
   ArrayResize(positions, total); // Pre-allocate max possible
   
   int pos_count = 0;
   
   for(int i = 0; i < total; i++)
   {
      ulong ticket = PositionGetTicket(i);
      if(PositionSelectByTicket(ticket))
      {
         PositionData pos;
         pos.ticket = ticket;
         pos.symbol = PositionGetString(POSITION_SYMBOL);
         long type = PositionGetInteger(POSITION_TYPE);
         pos.type = (type == POSITION_TYPE_BUY) ? "buy" : "sell";
         pos.volume = PositionGetDouble(POSITION_VOLUME);
         pos.price_open = PositionGetDouble(POSITION_PRICE_OPEN);
         pos.price_current = PositionGetDouble(POSITION_PRICE_CURRENT);
         pos.sl = PositionGetDouble(POSITION_SL);
         pos.tp = PositionGetDouble(POSITION_TP);
         pos.commission = GetPositionCommission(ticket);
         pos.swap = PositionGetDouble(POSITION_SWAP);
         pos.profit = PositionGetDouble(POSITION_PROFIT);
         pos.time_open = PositionGetInteger(POSITION_TIME);
         positions[pos_count] = pos;
         pos_count++;
      }
   }
   
   ArrayResize(positions, pos_count); // Trim to actual size
   return pos_count;
}

//+------------------------------------------------------------------+
//| Collect pending orders                                           |
//+------------------------------------------------------------------+
int CollectOrders(OrderData &orders[])
{
   int total = OrdersTotal();
   ArrayResize(orders, total); // Pre-allocate max possible
   
   int ord_count = 0;
   
   for(int i = 0; i < total; i++)
   {
      ulong ticket = OrderGetTicket(i);
      if(ticket > 0)
      {
         OrderData ord;
         ord.ticket = ticket;
         ord.symbol = OrderGetString(ORDER_SYMBOL);
         long type = OrderGetInteger(ORDER_TYPE);
         
         if(type == ORDER_TYPE_BUY_LIMIT) ord.type = "buy_limit";
         else if(type == ORDER_TYPE_SELL_LIMIT) ord.type = "sell_limit";
         else if(type == ORDER_TYPE_BUY_STOP) ord.type = "buy_stop";
         else if(type == ORDER_TYPE_SELL_STOP) ord.type = "sell_stop";
         else if(type == ORDER_TYPE_BUY_STOP_LIMIT) ord.type = "buy_stop_limit";
         else if(type == ORDER_TYPE_SELL_STOP_LIMIT) ord.type = "sell_stop_limit";
         else if(type == ORDER_TYPE_BUY) ord.type = "buy_market";
         else if(type == ORDER_TYPE_SELL) ord.type = "sell_market";
         else ord.type = "unknown";
         
         ord.volume = OrderGetDouble(ORDER_VOLUME_INITIAL);
         ord.price_order = OrderGetDouble(ORDER_PRICE_OPEN);
         ord.price_current = OrderGetDouble(ORDER_PRICE_CURRENT);
         ord.tp = OrderGetDouble(ORDER_TP);
         ord.sl = OrderGetDouble(ORDER_SL);
         ord.time_setup = OrderGetInteger(ORDER_TIME_SETUP);
         orders[ord_count] = ord;
         ord_count++;
      }
   }
   
   ArrayResize(orders, ord_count); // Trim to actual size
   return ord_count;
}

//+------------------------------------------------------------------+
//| Collect symbols prices                                           |
//+------------------------------------------------------------------+
int CollectSymbols(SymbolData &symbols[])
{
   int sym_count = 0;
   int failed_count = 0;
   string collected_symbols = "";
   
   if(!InpIncludeSymbols) return 0;
   
   // Determine which symbols to include
   string symbol_list[];
   if(StringLen(InpSymbolsList) == 0)
   {
      // Get all symbols from MarketWatch
      int total = SymbolsTotal(false); // false = only MarketWatch symbols
      // Apply max symbols limit if set
      if(InpMaxSymbols > 0 && total > InpMaxSymbols)
         total = InpMaxSymbols;
      ArrayResize(symbol_list, total);
      for(int i = 0; i < total; i++)
         symbol_list[i] = SymbolName(i, false);
   }
   else
   {
      // Split input string by commas
      string temp = InpSymbolsList;
      StringReplace(temp, " ", ""); // remove spaces
      int count = StringSplit(temp, ',', symbol_list);
      if(count == -1) count = 0;
      // Apply max symbols limit if set
      if(InpMaxSymbols > 0 && count > InpMaxSymbols)
         count = InpMaxSymbols;
      ArrayResize(symbol_list, count);
   }
   
   int total_symbols = ArraySize(symbol_list);
   ArrayResize(symbols, total_symbols); // Pre-allocate
   
   for(int s = 0; s < total_symbols; s++)
   {
      string sym = symbol_list[s];
      MqlTick tick;
      if(!SymbolInfoTick(sym, tick))
      {
         failed_count++;
         continue;
      }
      
      SymbolData sd;
      sd.symbol = sym;
      sd.bid = tick.bid;
      sd.ask = tick.ask;
      sd.spread = SymbolInfoInteger(sym, SYMBOL_SPREAD);
      sd.high_d1 = iHigh(sym, PERIOD_D1, 0);
      sd.low_d1 = iLow(sym, PERIOD_D1, 0);
      sd.high_h1 = iHigh(sym, PERIOD_H1, 0);
      sd.low_h1 = iLow(sym, PERIOD_H1, 0);
      sd.day_volume = iVolume(sym, PERIOD_D1, 0);
      sd.sma_20 = InpSkipSMA ? 0 : GetSMA(sym, PERIOD_D1, 20);
      sd.last = tick.last;
      symbols[sym_count] = sd;
      sym_count++;
      
      // Append to collected symbols list
      if(StringLen(collected_symbols) > 0)
         collected_symbols += ", ";
      collected_symbols += sym;
   }
   
   ArrayResize(symbols, sym_count); // Trim to actual size
   
   // Log summary with collected symbols list
   if(failed_count > 0)
      Print("UltraSync: Skipped ", IntegerToString(failed_count), " inactive/unavailable symbols. Collected [", collected_symbols, "]");
   else if(sym_count > 0)
      Print("UltraSync: Collected [", collected_symbols, "]");
   
   return sym_count;
}

//+------------------------------------------------------------------+
//| Collect broker symbol specs for requested symbols                |
//+------------------------------------------------------------------+
int CollectMarketWatchSymbolSpecs(SymbolSpecData &specs[])
{
   int total = SymbolsTotal(true);
   Print("UltraSync: Market Watch visible symbol count = ", IntegerToString(total));

   if(total <= 0)
      return 0;

   ArrayResize(specs, total);

   int spec_count = 0;
   int skipped_count = 0;

   for(int i = 0; i < total; i++)
   {
      string sym = SymbolName(i, true);
      if(StringLen(sym) == 0)
      {
         skipped_count++;
         Print("UltraSync: Skipped Market Watch symbol at index ", IntegerToString(i), " because SymbolName returned empty.");
         continue;
      }

      if(!SymbolSelect(sym, true))
      {
         skipped_count++;
         Print("UltraSync: Skipped Market Watch symbol ", sym, " because SymbolSelect failed. Error: ", IntegerToString(GetLastError()));
         continue;
      }

      SymbolSpecData spec;
      spec.symbol = sym;
      spec.digits = (int)SymbolInfoInteger(sym, SYMBOL_DIGITS);
      spec.point = SymbolInfoDouble(sym, SYMBOL_POINT);
      spec.contract_size = SymbolInfoDouble(sym, SYMBOL_TRADE_CONTRACT_SIZE);
      spec.tick_size = SymbolInfoDouble(sym, SYMBOL_TRADE_TICK_SIZE);
      spec.tick_value = SymbolInfoDouble(sym, SYMBOL_TRADE_TICK_VALUE);
      spec.volume_min = SymbolInfoDouble(sym, SYMBOL_VOLUME_MIN);
      spec.volume_max = SymbolInfoDouble(sym, SYMBOL_VOLUME_MAX);
      spec.volume_step = SymbolInfoDouble(sym, SYMBOL_VOLUME_STEP);
      spec.profit_currency = SymbolInfoString(sym, SYMBOL_CURRENCY_PROFIT);
      spec.margin_currency = SymbolInfoString(sym, SYMBOL_CURRENCY_MARGIN);
      spec.base_currency = SymbolInfoString(sym, SYMBOL_CURRENCY_BASE);
      spec.trade_calc_mode = SymbolInfoInteger(sym, SYMBOL_TRADE_CALC_MODE);

      specs[spec_count] = spec;
      spec_count++;
   }

   ArrayResize(specs, spec_count);

   Print("UltraSync: Market Watch symbol specs added = ", IntegerToString(spec_count), ", skipped = ", IntegerToString(skipped_count), ".");

   return spec_count;
}

int CollectSymbolSpecs(string requested_symbols_csv, SymbolSpecData &specs[])
{
   string temp = requested_symbols_csv;
   StringReplace(temp, " ", "");

   if(StringLen(temp) == 0)
      return 0;

   string symbol_list[];
   int requested_count = StringSplit(temp, ',', symbol_list);
   if(requested_count <= 0)
      return 0;

   ArrayResize(specs, requested_count);

   int spec_count = 0;
   for(int i = 0; i < requested_count; i++)
   {
      string sym = symbol_list[i];
      if(StringLen(sym) == 0)
         continue;

      if(!SymbolSelect(sym, true))
      {
         Print("UltraSync: Unable to select requested symbol spec: ", sym);
         continue;
      }

      SymbolSpecData spec;
      spec.symbol = sym;
      spec.digits = (int)SymbolInfoInteger(sym, SYMBOL_DIGITS);
      spec.point = SymbolInfoDouble(sym, SYMBOL_POINT);
      spec.contract_size = SymbolInfoDouble(sym, SYMBOL_TRADE_CONTRACT_SIZE);
      spec.tick_size = SymbolInfoDouble(sym, SYMBOL_TRADE_TICK_SIZE);
      spec.tick_value = SymbolInfoDouble(sym, SYMBOL_TRADE_TICK_VALUE);
      spec.volume_min = SymbolInfoDouble(sym, SYMBOL_VOLUME_MIN);
      spec.volume_max = SymbolInfoDouble(sym, SYMBOL_VOLUME_MAX);
      spec.volume_step = SymbolInfoDouble(sym, SYMBOL_VOLUME_STEP);
      spec.profit_currency = SymbolInfoString(sym, SYMBOL_CURRENCY_PROFIT);
      spec.margin_currency = SymbolInfoString(sym, SYMBOL_CURRENCY_MARGIN);
      spec.base_currency = SymbolInfoString(sym, SYMBOL_CURRENCY_BASE);
      spec.trade_calc_mode = SymbolInfoInteger(sym, SYMBOL_TRADE_CALC_MODE);

      specs[spec_count] = spec;
      spec_count++;
   }

   ArrayResize(specs, spec_count);
   return spec_count;
}

//+------------------------------------------------------------------+
//| Resolve deal entry type to string                                |
//+------------------------------------------------------------------+
string ResolveEntryType(long entry_raw)
{
   if(entry_raw == DEAL_ENTRY_IN) return "in";
   if(entry_raw == DEAL_ENTRY_OUT) return "out";
   if(entry_raw == DEAL_ENTRY_INOUT) return "inout";
   if(entry_raw == DEAL_ENTRY_OUT_BY) return "out_by";
   return "";
}

//+------------------------------------------------------------------+
//| Collect history deals (range-based, no cap)                      |
//+------------------------------------------------------------------+
int CollectHistory(HistoryData &history[], int history_days = -1)
{
   int hist_count = 0;
   
   if(!InpIncludeHistory) return 0;
   
   int days = (history_days > 0) ? history_days : InpHistoryDays;
   datetime from_time = TimeCurrent() - days * 86400;
   datetime to_time = TimeCurrent();
   
   if(HistorySelect(from_time, to_time))
   {
      int total_deals = HistoryDealsTotal();
      ArrayResize(history, total_deals);
      
      for(int i = 0; i < total_deals; i++)
      {
         ulong deal_ticket = HistoryDealGetTicket(i);
         if(deal_ticket == 0) continue;
         
         HistoryData hd;
         hd.ticket = deal_ticket;
         hd.position_id = HistoryDealGetInteger(deal_ticket, DEAL_POSITION_ID);
         hd.symbol = HistoryDealGetString(deal_ticket, DEAL_SYMBOL);
         long type_raw = HistoryDealGetInteger(deal_ticket, DEAL_TYPE);
         
         if(type_raw == DEAL_TYPE_BUY) hd.type = "buy";
         else if(type_raw == DEAL_TYPE_SELL) hd.type = "sell";
         else if(type_raw == DEAL_TYPE_BALANCE) hd.type = "balance";
         else if(type_raw == DEAL_TYPE_CREDIT) hd.type = "credit";
         else if(type_raw == DEAL_TYPE_CHARGE) hd.type = "charge";
         else if(type_raw == DEAL_TYPE_COMMISSION) hd.type = "commission";
         else hd.type = "unknown";
         
         hd.entry = ResolveEntryType(HistoryDealGetInteger(deal_ticket, DEAL_ENTRY));
         
         hd.volume = HistoryDealGetDouble(deal_ticket, DEAL_VOLUME);
         hd.price = HistoryDealGetDouble(deal_ticket, DEAL_PRICE);
         hd.profit = HistoryDealGetDouble(deal_ticket, DEAL_PROFIT);
         hd.swap = HistoryDealGetDouble(deal_ticket, DEAL_SWAP);
         hd.commission = HistoryDealGetDouble(deal_ticket, DEAL_COMMISSION);
         hd.time = HistoryDealGetInteger(deal_ticket, DEAL_TIME);
         hd.comment = HistoryDealGetString(deal_ticket, DEAL_COMMENT);
         history[hist_count] = hd;
         hist_count++;
      }
      
      ArrayResize(history, hist_count);
   }
   else
   {
      Print("UltraSync: HistorySelect failed. Error: ", GetLastError());
   }
   
   return hist_count;
}

//+------------------------------------------------------------------+
//| Collect recent history deals after a known broker deal ticket    |
//+------------------------------------------------------------------+
int CollectHistorySinceTicket(HistoryData &history[], ulong last_ticket, int history_days = -1)
{
   int hist_count = 0;

   if(!InpIncludeHistory) return 0;

   int days = (history_days > 0) ? history_days : InpHistoryDays;
   datetime from_time = TimeCurrent() - days * 86400;
   datetime to_time = TimeCurrent();

   if(HistorySelect(from_time, to_time))
   {
      int total_deals = HistoryDealsTotal();
      ArrayResize(history, total_deals);

      for(int i = 0; i < total_deals; i++)
      {
         ulong deal_ticket = HistoryDealGetTicket(i);
         if(deal_ticket == 0 || deal_ticket <= last_ticket) continue;

         HistoryData hd;
         hd.ticket = deal_ticket;
         hd.position_id = HistoryDealGetInteger(deal_ticket, DEAL_POSITION_ID);
         hd.symbol = HistoryDealGetString(deal_ticket, DEAL_SYMBOL);
         long type_raw = HistoryDealGetInteger(deal_ticket, DEAL_TYPE);

         if(type_raw == DEAL_TYPE_BUY) hd.type = "buy";
         else if(type_raw == DEAL_TYPE_SELL) hd.type = "sell";
         else if(type_raw == DEAL_TYPE_BALANCE) hd.type = "balance";
         else if(type_raw == DEAL_TYPE_CREDIT) hd.type = "credit";
         else if(type_raw == DEAL_TYPE_CHARGE) hd.type = "charge";
         else if(type_raw == DEAL_TYPE_COMMISSION) hd.type = "commission";
         else hd.type = "unknown";

         hd.entry = ResolveEntryType(HistoryDealGetInteger(deal_ticket, DEAL_ENTRY));
         hd.volume = HistoryDealGetDouble(deal_ticket, DEAL_VOLUME);
         hd.price = HistoryDealGetDouble(deal_ticket, DEAL_PRICE);
         hd.profit = HistoryDealGetDouble(deal_ticket, DEAL_PROFIT);
         hd.swap = HistoryDealGetDouble(deal_ticket, DEAL_SWAP);
         hd.commission = HistoryDealGetDouble(deal_ticket, DEAL_COMMISSION);
         hd.time = HistoryDealGetInteger(deal_ticket, DEAL_TIME);
         hd.comment = HistoryDealGetString(deal_ticket, DEAL_COMMENT);
         history[hist_count] = hd;
         hist_count++;
      }

      ArrayResize(history, hist_count);
   }
   else
   {
      Print("UltraSync: HistorySelect incremental failed. Error: ", GetLastError());
   }

   return hist_count;
}

ulong MaxHistoryDealTicket(const HistoryData &history[], int count)
{
   ulong max_ticket = 0;
   for(int i = 0; i < count; i++)
   {
      if(history[i].ticket > max_ticket)
         max_ticket = history[i].ticket;
   }

   return max_ticket;
}

//+------------------------------------------------------------------+
//| Collect specific batch of history by index range                 |
//+------------------------------------------------------------------+
int CollectHistoryBatch(HistoryData &history[], int from_idx, int to_idx)
{
   int hist_count = 0;
   int batch_size = to_idx - from_idx;
   ArrayResize(history, batch_size);
   
   for(int i = from_idx; i < to_idx; i++)
   {
      ulong deal_ticket = HistoryDealGetTicket(i);
      if(deal_ticket == 0) continue;
      
      HistoryData hd;
      hd.ticket = deal_ticket;
      hd.position_id = HistoryDealGetInteger(deal_ticket, DEAL_POSITION_ID);
      hd.symbol = HistoryDealGetString(deal_ticket, DEAL_SYMBOL);
      long type_raw = HistoryDealGetInteger(deal_ticket, DEAL_TYPE);
      
      if(type_raw == DEAL_TYPE_BUY) hd.type = "buy";
      else if(type_raw == DEAL_TYPE_SELL) hd.type = "sell";
      else if(type_raw == DEAL_TYPE_BALANCE) hd.type = "balance";
      else if(type_raw == DEAL_TYPE_CREDIT) hd.type = "credit";
      else if(type_raw == DEAL_TYPE_CHARGE) hd.type = "charge";
      else if(type_raw == DEAL_TYPE_COMMISSION) hd.type = "commission";
      else hd.type = "unknown";
      
      hd.entry = ResolveEntryType(HistoryDealGetInteger(deal_ticket, DEAL_ENTRY));
      hd.volume = HistoryDealGetDouble(deal_ticket, DEAL_VOLUME);
      hd.price = HistoryDealGetDouble(deal_ticket, DEAL_PRICE);
      hd.profit = HistoryDealGetDouble(deal_ticket, DEAL_PROFIT);
      hd.swap = HistoryDealGetDouble(deal_ticket, DEAL_SWAP);
      hd.commission = HistoryDealGetDouble(deal_ticket, DEAL_COMMISSION);
      hd.time = HistoryDealGetInteger(deal_ticket, DEAL_TIME);
      hd.comment = HistoryDealGetString(deal_ticket, DEAL_COMMENT);
      history[hist_count] = hd;
      hist_count++;
   }
   
   ArrayResize(history, hist_count);
   return hist_count;
}

#endif // WEBHOOKDATA_DATACOLLECTOR_MQH
