//+------------------------------------------------------------------+
//|                                          WebhookData_Network.mqh |
//|                                          Copyright 2026, alfanro  |
//+------------------------------------------------------------------+
#ifndef WEBHOOKDATA_NETWORK_MQH
#define WEBHOOKDATA_NETWORK_MQH

#include "WebhookData_Config.mqh"

//+------------------------------------------------------------------+
//| Function to send WebRequest                                      |
//+------------------------------------------------------------------+
int SendRequestWithResponse(string json_payload, string &response_body)
{
   char data[];
   char result[];
   string result_headers;
   
   // Convert string to char array
   int str_len = StringToCharArray(json_payload, data, 0, WHOLE_ARRAY, CP_UTF8);
   if(str_len > 0) ArrayResize(data, str_len - 1);
   
   int res = WebRequest("POST", InpWebhookUrl, g_headers, 5000, data, result, result_headers);
   response_body = "";
   if(ArraySize(result) > 0)
      response_body = CharArrayToString(result, 0, WHOLE_ARRAY, CP_UTF8);
   
   if(res == -1)
   {
      Print("UltraSync Error: WebRequest failed. Error code = ", _LastError);
   }
   else if(res != 200)
   {
      Print("UltraSync Error: Webhook returned status code ", res);
   }
   
   return res;
}

int SendRequest(string json_payload)
{
   string ignored_response = "";
   return SendRequestWithResponse(json_payload, ignored_response);
}

//+------------------------------------------------------------------+
//| Add payload to queue file                                        |
//+------------------------------------------------------------------+
void QueueAdd(string payload)
{
   // Ganti newline dalam payload agar satu payload = satu baris
   StringReplace(payload, "\n", " ");
   StringReplace(payload, "\r", " ");
   
   string lines[];
   int count = 0;
   
   // Baca queue yang ada
   int handle = FileOpen(QUEUE_FILENAME, FILE_READ|FILE_TXT|FILE_ANSI);
   if(handle != INVALID_HANDLE)
   {
      while(!FileIsEnding(handle))
      {
         string line = FileReadString(handle);
         if(StringLen(line) > 0)
         {
            ArrayResize(lines, count + 1);
            lines[count] = line;
            count++;
         }
      }
      FileClose(handle);
   }
   
   // Jika queue penuh, hapus item tertua (paling atas)
   int start_idx = 0;
   if(count >= MAX_QUEUE_SIZE)
   {
      start_idx = count - MAX_QUEUE_SIZE + 1;
   }
   
   // Tulis kembali dengan item baru
   handle = FileOpen(QUEUE_FILENAME, FILE_WRITE|FILE_TXT|FILE_ANSI);
   if(handle != INVALID_HANDLE)
   {
      for(int i = start_idx; i < count; i++)
      {
         FileWriteString(handle, lines[i] + "\n");
      }
      FileWriteString(handle, payload + "\n");
      FileClose(handle);
   }
}

//+------------------------------------------------------------------+
//| Process items in queue                                           |
//+------------------------------------------------------------------+
void QueueProcess()
{
   string lines[];
   int count = 0;
   
   // Baca semua isi queue
   int handle = FileOpen(QUEUE_FILENAME, FILE_READ|FILE_TXT|FILE_ANSI);
   if(handle == INVALID_HANDLE) return;
   
   while(!FileIsEnding(handle))
   {
      string line = FileReadString(handle);
      if(StringLen(line) > 0)
      {
         ArrayResize(lines, count + 1);
         lines[count] = line;
         count++;
      }
   }
   FileClose(handle);
   
   if(count == 0) return;
   
   Print("UltraSync: Memproses ", count, " item dalam queue...");
   
   int success_count = 0;
   for(int i = 0; i < count; i++)
   {
      int res = SendRequest(lines[i]);
      if(res == 200)
      {
         success_count++;
      }
      else 
      {
         // Jika satu gagal, hentikan pemrosesan queue agar tidak overload
         Print("UltraSync: Queue process paused. Webhook masih bermasalah.");
         break;
      }
   }
   
   // Tulis sisa queue yang belum terkirim
   handle = FileOpen(QUEUE_FILENAME, FILE_WRITE|FILE_TXT|FILE_ANSI);
   if(handle != INVALID_HANDLE)
   {
      for(int i = success_count; i < count; i++)
      {
         FileWriteString(handle, lines[i] + "\n");
      }
      FileClose(handle);
   }
   
   if(success_count > 0)
      Print("UltraSync: Berhasil mengirim ", success_count, " item dari queue.");
}

#endif // WEBHOOKDATA_NETWORK_MQH
