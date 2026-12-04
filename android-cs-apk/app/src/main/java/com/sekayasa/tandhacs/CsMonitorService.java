package com.sekayasa.tandhacs;

import android.app.Notification;
import android.app.NotificationManager;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.content.pm.ServiceInfo;
import android.os.Build;
import android.os.IBinder;

import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;

public class CsMonitorService extends Service {

    private ScheduledExecutorService scheduler;

    public static void startIfAllowed(Context context) {
        if (!CsPrefs.isMonitoringAllowed(context)) return;
        Intent intent = new Intent(context, CsMonitorService.class);
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            context.startForegroundService(intent);
        } else {
            context.startService(intent);
        }
    }

    public static void stopMonitor(Context context) {
        context.stopService(new Intent(context, CsMonitorService.class));
    }

    @Override
    public void onCreate() {
        super.onCreate();
        Notification initial = NotificationHelper.buildMonitorNotification(
                this,
                "Memantau antrean chat masuk secara real-time..."
        );
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            startForeground(
                    NotificationHelper.MONITOR_NOTIF_ID,
                    initial,
                    ServiceInfo.FOREGROUND_SERVICE_TYPE_DATA_SYNC
            );
        } else {
            startForeground(NotificationHelper.MONITOR_NOTIF_ID, initial);
        }

        scheduler = Executors.newSingleThreadScheduledExecutor();
        scheduler.scheduleWithFixedDelay(this::pollNotificationsSafe, 2, 10, TimeUnit.SECONDS);
    }

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        if (!CsPrefs.isMonitoringAllowed(this)) {
            stopSelf();
            return START_NOT_STICKY;
        }
        return START_STICKY;
    }

    @Override
    public void onDestroy() {
        if (scheduler != null) {
            scheduler.shutdownNow();
            scheduler = null;
        }
        super.onDestroy();
    }

    @Override
    public IBinder onBind(Intent intent) {
        return null;
    }

    private void pollNotificationsSafe() {
        if (!CsPrefs.isMonitoringAllowed(this)) {
            stopSelf();
            return;
        }

        HttpURLConnection conn = null;
        try {
            String endpoint = CsPrefs.getBaseUrl(this) + "/api/cs/notifications/summary";
            URL url = new URL(endpoint);
            conn = (HttpURLConnection) url.openConnection();
            conn.setRequestMethod("GET");
            conn.setConnectTimeout(7000);
            conn.setReadTimeout(7000);
            conn.setRequestProperty("Accept", "application/json");
            conn.setRequestProperty("Authorization", "Bearer " + CsPrefs.getBearerToken(this));

            int status = conn.getResponseCode();
            if (status == 401 || status == 403) {
                CsPrefs.clearAuthSession(this);
                stopSelf();
                return;
            }
            if (status < 200 || status >= 300) {
                return;
            }

            StringBuilder sb = new StringBuilder();
            try (BufferedReader reader = new BufferedReader(
                    new InputStreamReader(conn.getInputStream(), StandardCharsets.UTF_8)
            )) {
                String line;
                while ((line = reader.readLine()) != null) {
                    sb.append(line);
                }
            }

            JSONObject root = new JSONObject(sb.toString());
            JSONObject data = root.optJSONObject("data");
            if (data == null) return;

            int waitingCount = data.optInt("waiting_count", 0);
            int openCount = data.optInt("open_count", 0);
            int totalUnread = data.optInt("total_unread", 0);
            JSONObject latest = data.optJSONObject("latest_visitor_message");

            String monitorText = waitingCount > 0
                    ? waitingCount + " chat menunggu balasan CS (" + totalUnread + " belum dibaca)"
                    : (openCount > 0 ? openCount + " sesi chat sedang aktif" : "Semua chat pelanggan terjawab");

            NotificationManager nm = (NotificationManager) getSystemService(Context.NOTIFICATION_SERVICE);
            if (nm != null) {
                nm.notify(
                        NotificationHelper.MONITOR_NOTIF_ID,
                        NotificationHelper.buildMonitorNotification(this, monitorText)
                );
            }

            if (latest != null) {
                long msgId = latest.optLong("message_id", 0L);
                int chatId = latest.optInt("chat_id", 0);
                String visitor = latest.optString("visitor_name", "Pengunjung TANDHA");
                String preview = latest.optString("message", "Pesan baru masuk di Customer Service");
                long prevMsgId = CsPrefs.getLastNotifiedMessageId(this);

                if (msgId > 0 && msgId > prevMsgId) {
                    CsPrefs.setLastNotifiedMessageId(this, msgId);
                    if (prevMsgId > 0 || totalUnread > 0 || waitingCount > 0) {
                        String title = waitingCount > 0
                                ? "Chat Baru: " + visitor + " (" + waitingCount + " antrean)"
                                : "Balasan Pelanggan: " + visitor;
                        NotificationHelper.showIncomingChatNotification(this, title, preview, chatId);
                    }
                }
            }
            CsPrefs.setLastWaitingCount(this, waitingCount);
        } catch (Exception ignored) {
        } finally {
            if (conn != null) {
                conn.disconnect();
            }
        }
    }
}
