package com.sekayasa.tandhacs;

import android.content.Context;
import android.content.SharedPreferences;

public final class CsPrefs {

    private static final String PREF_NAME = "tandha_cs_prefs";
    private static final String KEY_PORTAL_URL = "portal_url";
    private static final String KEY_BASE_URL = "base_url";
    private static final String KEY_BEARER_TOKEN = "bearer_token";
    private static final String KEY_USER_ROLE = "user_role";
    private static final String KEY_USER_NAME = "user_name";
    private static final String KEY_LAST_MESSAGE_ID = "last_message_id";
    private static final String KEY_LAST_WAITING_COUNT = "last_waiting_count";

    private CsPrefs() {
    }

    private static SharedPreferences prefs(Context context) {
        return context.getApplicationContext().getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE);
    }

    public static String getPortalUrl(Context context) {
        String saved = prefs(context).getString(KEY_PORTAL_URL, "");
        if (saved != null && !saved.trim().isEmpty()) {
            return saved.trim();
        }
        return BuildConfig.PORTAL_URL;
    }

    public static void setPortalUrl(Context context, String url) {
        String cleaned = url == null ? "" : url.trim();
        prefs(context).edit().putString(KEY_PORTAL_URL, cleaned).apply();
    }

    public static void saveAuthSession(Context context, String baseUrl, String token, String role, String userName) {
        prefs(context).edit()
                .putString(KEY_BASE_URL, baseUrl == null ? "" : baseUrl.trim().replaceAll("/+$", ""))
                .putString(KEY_BEARER_TOKEN, token == null ? "" : token.trim())
                .putString(KEY_USER_ROLE, role == null ? "" : role.trim())
                .putString(KEY_USER_NAME, userName == null ? "" : userName.trim())
                .apply();
    }

    public static void clearAuthSession(Context context) {
        prefs(context).edit()
                .remove(KEY_BEARER_TOKEN)
                .remove(KEY_USER_ROLE)
                .remove(KEY_USER_NAME)
                .remove(KEY_LAST_MESSAGE_ID)
                .remove(KEY_LAST_WAITING_COUNT)
                .apply();
    }

    public static String getBaseUrl(Context context) {
        return prefs(context).getString(KEY_BASE_URL, "");
    }

    public static String getBearerToken(Context context) {
        return prefs(context).getString(KEY_BEARER_TOKEN, "");
    }

    public static String getUserRole(Context context) {
        return prefs(context).getString(KEY_USER_ROLE, "");
    }

    public static String getUserName(Context context) {
        return prefs(context).getString(KEY_USER_NAME, "Tim CS TANDHA");
    }

    public static boolean isMonitoringAllowed(Context context) {
        String base = getBaseUrl(context);
        String token = getBearerToken(context);
        String role = getUserRole(context);
        return !base.isEmpty()
                && !token.isEmpty()
                && ("customer_service".equals(role) || "superadmin".equals(role));
    }

    public static long getLastNotifiedMessageId(Context context) {
        return prefs(context).getLong(KEY_LAST_MESSAGE_ID, 0L);
    }

    public static void setLastNotifiedMessageId(Context context, long msgId) {
        prefs(context).edit().putLong(KEY_LAST_MESSAGE_ID, msgId).apply();
    }

    public static int getLastWaitingCount(Context context) {
        return prefs(context).getInt(KEY_LAST_WAITING_COUNT, 0);
    }

    public static void setLastWaitingCount(Context context, int count) {
        prefs(context).edit().putInt(KEY_LAST_WAITING_COUNT, count).apply();
    }
}
