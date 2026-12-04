package com.sekayasa.tandhacs;

import android.Manifest;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.app.AlertDialog;
import android.app.DownloadManager;
import android.content.ActivityNotFoundException;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.content.res.ColorStateList;
import android.graphics.Bitmap;
import android.graphics.Color;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Environment;
import android.text.InputType;
import android.util.TypedValue;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.webkit.CookieManager;
import android.webkit.DownloadListener;
import android.webkit.JavascriptInterface;
import android.webkit.URLUtil;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.EditText;
import android.widget.FrameLayout;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

public class MainActivity extends Activity {

    public static final String EXTRA_OPEN_CHAT_ID = "extra_open_chat_id";
    private static final int FILE_CHOOSER_REQUEST_CODE = 1001;
    private static final int NOTIF_PERM_REQUEST_CODE = 2002;

    private WebView webView;
    private LinearLayout loadingOverlay;
    private LinearLayout offlineOverlay;
    private ValueCallback<Uri[]> filePathCallback;
    private String baseHost = "";
    private boolean pageLoadedSuccessfully = false;

    @SuppressLint({"SetJavaScriptEnabled", "JavascriptInterface"})
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        NotificationHelper.ensureChannels(this);
        requestNotificationPermissionIfNeeded();

        String activePortal = CsPrefs.getPortalUrl(this);
        updateBaseHost(activePortal);

        FrameLayout root = new FrameLayout(this);
        root.setBackgroundColor(Color.parseColor("#0D2620"));

        webView = new WebView(this);
        root.addView(webView, new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                ViewGroup.LayoutParams.MATCH_PARENT
        ));

        loadingOverlay = buildOverlay(
                "Memuat TANDHA CS...",
                "Menghubungkan HP Anda ke Inbox Live Chat Customer Service.",
                false
        );
        root.addView(loadingOverlay, new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                ViewGroup.LayoutParams.MATCH_PARENT
        ));

        offlineOverlay = buildOverlay(
                "Server Belum Terhubung",
                "Pastikan internet aktif atau atur URL server TANDHA jika sedang uji lokal.",
                true
        );
        offlineOverlay.setVisibility(View.GONE);
        root.addView(offlineOverlay, new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                ViewGroup.LayoutParams.MATCH_PARENT
        ));

        setContentView(root);
        configureWebView();

        int chatId = getIntent() != null ? getIntent().getIntExtra(EXTRA_OPEN_CHAT_ID, 0) : 0;
        if (chatId > 0 && !CsPrefs.getBaseUrl(this).isEmpty()) {
            webView.loadUrl(buildInboxChatUrl(CsPrefs.getBaseUrl(this), chatId));
        } else if (savedInstanceState != null) {
            webView.restoreState(savedInstanceState);
        } else {
            webView.loadUrl(activePortal);
        }

        CsMonitorService.startIfAllowed(this);
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        int chatId = intent != null ? intent.getIntExtra(EXTRA_OPEN_CHAT_ID, 0) : 0;
        if (chatId > 0 && webView != null) {
            String base = CsPrefs.getBaseUrl(this);
            if (!base.isEmpty()) {
                webView.loadUrl(buildInboxChatUrl(base, chatId));
            }
        }
    }

    private String buildInboxChatUrl(String baseUrl, int chatId) {
        return baseUrl.replaceAll("/+$", "") + "/dashboard?tab=cs_inbox&chat_id=" + chatId;
    }

    private void updateBaseHost(String url) {
        try {
            Uri parsed = Uri.parse(url);
            if (parsed.getHost() != null) {
                baseHost = parsed.getHost();
            }
        } catch (Exception ignored) {
        }
    }

    private void requestNotificationPermissionIfNeeded() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            if (checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED) {
                requestPermissions(new String[]{Manifest.permission.POST_NOTIFICATIONS}, NOTIF_PERM_REQUEST_CODE);
            }
        }
    }

    private LinearLayout buildOverlay(String heading, String body, boolean withActions) {
        LinearLayout container = new LinearLayout(this);
        container.setOrientation(LinearLayout.VERTICAL);
        container.setGravity(Gravity.CENTER);
        container.setBackgroundColor(Color.parseColor("#0D2620"));
        int pad = dp(32);
        container.setPadding(pad, pad, pad, pad);

        if (!withActions) {
            ProgressBar spinner = new ProgressBar(this);
            spinner.setIndeterminate(true);
            spinner.setIndeterminateTintList(ColorStateList.valueOf(Color.parseColor("#34D399")));
            LinearLayout.LayoutParams spLp = new LinearLayout.LayoutParams(
                    ViewGroup.LayoutParams.WRAP_CONTENT,
                    ViewGroup.LayoutParams.WRAP_CONTENT
            );
            spLp.bottomMargin = dp(18);
            container.addView(spinner, spLp);
        }

        TextView titleView = new TextView(this);
        titleView.setText(heading);
        titleView.setTextColor(Color.WHITE);
        titleView.setTextSize(TypedValue.COMPLEX_UNIT_SP, 18);
        titleView.setGravity(Gravity.CENTER);
        container.addView(titleView);

        TextView descView = new TextView(this);
        descView.setText(body);
        descView.setTextColor(Color.parseColor("#CBD5E1"));
        descView.setTextSize(TypedValue.COMPLEX_UNIT_SP, 13);
        descView.setGravity(Gravity.CENTER);
        LinearLayout.LayoutParams descLp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.WRAP_CONTENT,
                ViewGroup.LayoutParams.WRAP_CONTENT
        );
        descLp.topMargin = dp(8);
        container.addView(descView, descLp);

        if (withActions) {
            Button retryBtn = new Button(this);
            retryBtn.setText("Muat Ulang");
            retryBtn.setAllCaps(false);
            retryBtn.setBackgroundColor(Color.parseColor("#0D7A5F"));
            retryBtn.setTextColor(Color.WHITE);
            retryBtn.setPadding(dp(24), dp(10), dp(24), dp(10));
            LinearLayout.LayoutParams btnLp = new LinearLayout.LayoutParams(
                    ViewGroup.LayoutParams.WRAP_CONTENT,
                    ViewGroup.LayoutParams.WRAP_CONTENT
            );
            btnLp.topMargin = dp(20);
            retryBtn.setOnClickListener(v -> {
                offlineOverlay.setVisibility(View.GONE);
                loadingOverlay.setVisibility(View.VISIBLE);
                String current = webView != null ? webView.getUrl() : null;
                webView.loadUrl(current != null && !current.isEmpty() ? current : CsPrefs.getPortalUrl(this));
            });
            container.addView(retryBtn, btnLp);

            Button serverBtn = new Button(this);
            serverBtn.setText("Ubah URL Server TANDHA");
            serverBtn.setAllCaps(false);
            serverBtn.setBackgroundColor(Color.parseColor("#143B32"));
            serverBtn.setTextColor(Color.parseColor("#34D399"));
            serverBtn.setPadding(dp(20), dp(10), dp(20), dp(10));
            LinearLayout.LayoutParams srvLp = new LinearLayout.LayoutParams(
                    ViewGroup.LayoutParams.WRAP_CONTENT,
                    ViewGroup.LayoutParams.WRAP_CONTENT
            );
            srvLp.topMargin = dp(10);
            serverBtn.setOnClickListener(v -> showServerUrlDialog());
            container.addView(serverBtn, srvLp);
        }

        return container;
    }

    private void showServerUrlDialog() {
        EditText input = new EditText(this);
        input.setInputType(InputType.TYPE_TEXT_VARIATION_URI);
        input.setText(CsPrefs.getPortalUrl(this));
        input.setHint("https://domain-anda.com/login?redirect=%2Fdashboard");

        new AlertDialog.Builder(this)
                .setTitle("Alamat Server TANDHA")
                .setMessage("Masukkan URL portal login (contoh server hosting Anda atau IP WiFi lokal laptop).")
                .setView(input)
                .setPositiveButton("Simpan & Buka", (d, w) -> {
                    String next = input.getText().toString().trim();
                    if (!next.startsWith("http://") && !next.startsWith("https://")) {
                        Toast.makeText(this, "URL harus diawali https:// atau http://", Toast.LENGTH_SHORT).show();
                        return;
                    }
                    CsPrefs.setPortalUrl(this, next);
                    updateBaseHost(next);
                    offlineOverlay.setVisibility(View.GONE);
                    loadingOverlay.setVisibility(View.VISIBLE);
                    webView.loadUrl(next);
                })
                .setNegativeButton("Batal", null)
                .show();
    }

    @SuppressLint({"SetJavaScriptEnabled", "JavascriptInterface"})
    private void configureWebView() {
        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setDatabaseEnabled(true);
        settings.setAllowFileAccess(true);
        settings.setAllowContentAccess(true);
        settings.setLoadWithOverviewMode(true);
        settings.setUseWideViewPort(true);
        settings.setSupportZoom(false);
        settings.setBuiltInZoomControls(false);
        settings.setCacheMode(WebSettings.LOAD_DEFAULT);
        settings.setUserAgentString(settings.getUserAgentString() + " TandhaCsAPK/1.0");

        CookieManager cookieManager = CookieManager.getInstance();
        cookieManager.setAcceptCookie(true);
        cookieManager.setAcceptThirdPartyCookies(webView, true);

        webView.addJavascriptInterface(new TandhaCsBridge(), "TandhaCsBridge");

        webView.setWebViewClient(new WebViewClient() {
            @Override
            public void onPageStarted(WebView view, String url, Bitmap favicon) {
                super.onPageStarted(view, url, favicon);
                pageLoadedSuccessfully = false;
                offlineOverlay.setVisibility(View.GONE);
            }

            @Override
            public void onPageFinished(WebView view, String url) {
                super.onPageFinished(view, url);
                pageLoadedSuccessfully = true;
                loadingOverlay.setVisibility(View.GONE);
                CookieManager.getInstance().flush();
            }

            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                Uri uri = request.getUrl();
                String scheme = uri.getScheme() == null ? "" : uri.getScheme().toLowerCase();
                String host = uri.getHost() == null ? "" : uri.getHost();
                if (("https".equals(scheme) || "http".equals(scheme)) && !baseHost.isEmpty() && host.equalsIgnoreCase(baseHost)) {
                    return false;
                }
                openExternalUri(uri);
                return true;
            }

            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                super.onReceivedError(view, request, error);
                if (request.isForMainFrame() && !pageLoadedSuccessfully) {
                    loadingOverlay.setVisibility(View.GONE);
                    offlineOverlay.setVisibility(View.VISIBLE);
                }
            }
        });

        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onProgressChanged(WebView view, int newProgress) {
                super.onProgressChanged(view, newProgress);
                if (newProgress >= 85) {
                    loadingOverlay.setVisibility(View.GONE);
                }
            }

            @Override
            public boolean onShowFileChooser(
                    WebView webView,
                    ValueCallback<Uri[]> filePathCallback,
                    FileChooserParams fileChooserParams
            ) {
                if (MainActivity.this.filePathCallback != null) {
                    MainActivity.this.filePathCallback.onReceiveValue(null);
                }
                MainActivity.this.filePathCallback = filePathCallback;
                try {
                    startActivityForResult(fileChooserParams.createIntent(), FILE_CHOOSER_REQUEST_CODE);
                    return true;
                } catch (ActivityNotFoundException e) {
                    MainActivity.this.filePathCallback = null;
                    return false;
                }
            }
        });

        webView.setDownloadListener(new DownloadListener() {
            @Override
            public void onDownloadStart(String url, String userAgent, String contentDisposition, String mimetype, long contentLength) {
                try {
                    DownloadManager.Request req = new DownloadManager.Request(Uri.parse(url));
                    req.setMimeType(mimetype);
                    String filename = URLUtil.guessFileName(url, contentDisposition, mimetype);
                    String cookies = CookieManager.getInstance().getCookie(url);
                    if (cookies != null) req.addRequestHeader("Cookie", cookies);
                    req.addRequestHeader("User-Agent", userAgent);
                    req.setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED);
                    req.setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, filename);
                    DownloadManager dm = (DownloadManager) getSystemService(Context.DOWNLOAD_SERVICE);
                    if (dm != null) dm.enqueue(req);
                } catch (Exception e) {
                    openExternalUri(Uri.parse(url));
                }
            }
        });
    }

    private void openExternalUri(Uri uri) {
        try {
            startActivity(new Intent(Intent.ACTION_VIEW, uri));
        } catch (Exception ignored) {
        }
    }

    @SuppressWarnings("deprecation")
    @Override
    public void onBackPressed() {
        if (webView != null && webView.canGoBack()) {
            webView.goBack();
            return;
        }
        moveTaskToBack(true);
    }

    @Override
    protected void onActivityResult(int requestCode, int resultCode, Intent data) {
        super.onActivityResult(requestCode, resultCode, data);
        if (requestCode == FILE_CHOOSER_REQUEST_CODE && filePathCallback != null) {
            Uri[] results = WebChromeClient.FileChooserParams.parseResult(resultCode, data);
            filePathCallback.onReceiveValue(results);
            filePathCallback = null;
        }
    }

    @Override
    protected void onPause() {
        super.onPause();
        CookieManager.getInstance().flush();
    }

    @Override
    protected void onSaveInstanceState(Bundle outState) {
        super.onSaveInstanceState(outState);
        if (webView != null) webView.saveState(outState);
    }

    private int dp(int value) {
        return Math.round(TypedValue.applyDimension(
                TypedValue.COMPLEX_UNIT_DIP,
                value,
                getResources().getDisplayMetrics()
        ));
    }

    private class TandhaCsBridge {
        @JavascriptInterface
        public void syncAuthSession(String baseUrl, String bearerToken, String role, String userName) {
            CsPrefs.saveAuthSession(MainActivity.this, baseUrl, bearerToken, role, userName);
            updateBaseHost(baseUrl);
            runOnUiThread(() -> {
                if (CsPrefs.isMonitoringAllowed(MainActivity.this)) {
                    CsMonitorService.startIfAllowed(MainActivity.this);
                } else {
                    CsMonitorService.stopMonitor(MainActivity.this);
                }
            });
        }

        @JavascriptInterface
        public void clearAuthSession() {
            CsPrefs.clearAuthSession(MainActivity.this);
            runOnUiThread(() -> CsMonitorService.stopMonitor(MainActivity.this));
        }

        @JavascriptInterface
        public void notifyIncoming(String title, String body, int chatId) {
            NotificationHelper.showIncomingChatNotification(MainActivity.this, title, body, chatId);
        }

        @JavascriptInterface
        public void openServerSettings() {
            runOnUiThread(() -> showServerUrlDialog());
        }
    }
}
