//+------------------------------------------------------------------+
//|                                           WebhookData_Utils.mqh |
//|                                          Copyright 2026, alfanro  |
//+------------------------------------------------------------------+
#ifndef WEBHOOKDATA_UTILS_MQH
#define WEBHOOKDATA_UTILS_MQH

//+------------------------------------------------------------------+
//| JSON String Escape Helper                                        |
//+------------------------------------------------------------------+
string JsonEscape(string text)
{
   StringReplace(text, "\\", "\\\\");
   StringReplace(text, "\"", "\\\"");
   StringReplace(text, "/", "\\/");
   StringReplace(text, "\x08", "\\b"); // backspace
   StringReplace(text, "\x0C", "\\f"); // form feed
   StringReplace(text, "\n", "\\n");
   StringReplace(text, "\r", "\\r");
   StringReplace(text, "\t", "\\t");
   return text;
}

//+------------------------------------------------------------------+
//| Simple Moving Average Helper                                     |
//+------------------------------------------------------------------+
double GetSMA(string sym, ENUM_TIMEFRAMES tf, int period)
{
   double close[];
   ArraySetAsSeries(close, true);
   if(CopyClose(sym, tf, 0, period, close) == period)
   {
      double sum = 0;
      for(int i=0; i<period; i++) sum += close[i];
      return sum / period;
   }
   return 0;
}

//+------------------------------------------------------------------+
//| Get total commission for a specific position                     |
//+------------------------------------------------------------------+
double GetPositionCommission(ulong pos_id)
{
   double comm = 0;
   if(HistorySelectByPosition(pos_id))
   {
      for(int i = 0; i < HistoryDealsTotal(); i++)
      {
         ulong deal_ticket = HistoryDealGetTicket(i);
         if(deal_ticket > 0)
            comm += HistoryDealGetDouble(deal_ticket, DEAL_COMMISSION);
      }
   }
   return comm;
}

//+------------------------------------------------------------------+
//| Global Sync State (Phase 1 Audit)                                |
//+------------------------------------------------------------------+
long g_broker_sequence = 0;

long GetTimestampMs()
{
   return ((long)TimeCurrent() * 1000) + (GetTickCount() % 1000);
}

string UltraSyncAccountKey(string suffix)
{
   return "UltraSync_" + suffix + "_" + IntegerToString((long)AccountInfoInteger(ACCOUNT_LOGIN));
}

ulong LoadLastDealTicket()
{
   string gv_name = UltraSyncAccountKey("LastDeal");
   if(!GlobalVariableCheck(gv_name))
      return 0;

   return (ulong)GlobalVariableGet(gv_name);
}

void SaveLastDealTicket(ulong deal_ticket)
{
   if(deal_ticket == 0)
      return;

   GlobalVariableSet(UltraSyncAccountKey("LastDeal"), (double)deal_ticket);
}

string BuildSyncSessionId(string prefix)
{
   return prefix + "-" + IntegerToString((long)AccountInfoInteger(ACCOUNT_LOGIN)) + "-" + IntegerToString((long)TimeCurrent());
}

#endif // WEBHOOKDATA_UTILS_MQH
