package com.sekayasa.tandhacs;

import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.content.Context;
import android.content.Intent;
import android.graphics.Color;
import android.media.AudioAttributes;
import android.media.RingtoneManager;
import android.net.Uri;
import android.os.Build;

public final class NotificationHelper {

    public static final String CHANNEL_MONITOR_ID = "tandha_cs_monitor";
    public static final String CHANNEL_ALERT_ID = "tandha_cs_alerts";
    public static final int MONITOR_NOTIF_ID = 1001;

    private NotificationHelper() {
    }

    public static void ensureChannels(Context context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return;
        NotificationManager nm = (NotificationManager) context.getSystemService(Context.NOTIFICATION_SERVICE);
        if (nm == null) return;

        NotificationChannel monitorChannel = new NotificationChannel(
                CHANNEL_MONITOR_ID,
                "Status Pemantau Live Chat TANDHA CS",
                NotificationManager.IMPORTANCE_LOW
        );
        monitorChannel.setDescription("Menjaga konektivitas notifikasi chat pelanggan TANDHA CS tetap aktif.");
        monitorChannel.setShowBadge(false);
        monitorChannel.enableVibration(false);
        monitorChannel.setSound(null, null);
        nm.createNotificationChannel(monitorChannel);

        NotificationChannel alertChannel = new NotificationChannel(
                CHANNEL_ALERT_ID,
                "Chat Masuk Customer Service TANDHA",
                NotificationManager.IMPORTANCE_HIGH
        );
        alertChannel.setDescription("Notifikasi suara dan pop-up saat ada chat baru dari pelanggan TANDHA.");
        alertChannel.enableLights(true);
        alertChannel.setLightColor(Color.parseColor("#34D399"));
        alertChannel.enableVibration(true);
        alertChannel.setVibrationPattern(new long[]{0, 260, 140, 260});
        Uri soundUri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION);
        AudioAttributes attrs = new AudioAttributes.Builder()
                .setUsage(AudioAttributes.USAGE_NOTIFICATION)
                .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                .build();
        alertChannel.setSound(soundUri, attrs);
        nm.createNotificationChannel(alertChannel);
    }

    public static Notification buildMonitorNotification(Context context, String statusLine) {
        ensureChannels(context);
        PendingIntent pi = buildOpenInboxIntent(context, 0);

        Notification.Builder builder = new Notification.Builder(context, CHANNEL_MONITOR_ID)
                .setContentTitle("TANDHA CS Aktif")
                .setContentText(statusLine)
                .setSmallIcon(R.mipmap.ic_launcher)
                .setOngoing(true)
                .setOnlyAlertOnce(true)
                .setContentIntent(pi);

        return builder.build();
    }

    public static void showIncomingChatNotification(Context context, String title, String body, int chatId) {
        ensureChannels(context);
        NotificationManager nm = (NotificationManager) context.getSystemService(Context.NOTIFICATION_SERVICE);
        if (nm == null) return;

        PendingIntent pi = buildOpenInboxIntent(context, chatId);

        Notification notif = new Notification.Builder(context, CHANNEL_ALERT_ID)
                .setContentTitle(title)
                .setContentText(body)
                .setStyle(new Notification.BigTextStyle().bigText(body))
                .setSmallIcon(R.mipmap.ic_launcher)
                .setColor(Color.parseColor("#0D7A5F"))
                .setAutoCancel(true)
                .setCategory(Notification.CATEGORY_MESSAGE)
                .setContentIntent(pi)
                .build();

        int notifId = chatId > 0 ? (2000 + (chatId % 500)) : 2001;
        nm.notify(notifId, notif);
    }

    private static PendingIntent buildOpenInboxIntent(Context context, int chatId) {
        Intent intent = new Intent(context, MainActivity.class);
        intent.setFlags(Intent.FLAG_ACTIVITY_SINGLE_TOP | Intent.FLAG_ACTIVITY_CLEAR_TOP);
        if (chatId > 0) {
            intent.putExtra(MainActivity.EXTRA_OPEN_CHAT_ID, chatId);
        }
        int flags = PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE;
        return PendingIntent.getActivity(context, chatId > 0 ? chatId : 9001, intent, flags);
    }
}
