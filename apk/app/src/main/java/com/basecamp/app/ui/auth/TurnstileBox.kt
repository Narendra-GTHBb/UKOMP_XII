package com.basecamp.app.ui.auth

import android.annotation.SuppressLint
import android.os.Handler
import android.os.Looper
import android.util.Log
import android.webkit.ConsoleMessage
import android.webkit.JavascriptInterface
import android.webkit.WebChromeClient
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.Modifier
import androidx.compose.ui.viewinterop.AndroidView
import androidx.compose.ui.unit.dp

/**
 * Widget Cloudflare Turnstile untuk APK.
 * Turnstile berjalan di WebView karena tidak punya SDK native Android.
 */
@SuppressLint("SetJavaScriptEnabled")
@Composable
fun TurnstileBox(
    siteKey: String,
    host: String,
    onToken: (String) -> Unit,
    onExpired: () -> Unit,
    modifier: Modifier = Modifier,
) {
    if (siteKey.isBlank()) return

    Log.d("Turnstile", "compose host=$host key=${siteKey.take(10)}")

    val handler = remember { Handler(Looper.getMainLooper()) }

    AndroidView(
        modifier = modifier
            .fillMaxWidth()
            .height(82.dp),
        factory = { context ->
            WebView(context).apply {
                settings.javaScriptEnabled = true
                settings.domStorageEnabled = true
                settings.loadWithOverviewMode = true
                settings.useWideViewPort = true
                settings.allowFileAccess = true
                settings.allowContentAccess = true
                // WebView menambahkan "; wv" yang sering dikenali sebagai bot.
                settings.userAgentString = settings.userAgentString.replace("; wv", "")
                setBackgroundColor(android.graphics.Color.TRANSPARENT)

                webViewClient = object : WebViewClient() {
                    override fun onPageFinished(view: WebView?, url: String?) {
                        Log.d("Turnstile", "page finished: $url")
                    }

                    override fun onReceivedError(
                        view: WebView?,
                        request: android.webkit.WebResourceRequest?,
                        error: android.webkit.WebResourceError?,
                    ) {
                        Log.e(
                            "Turnstile",
                            "web error: ${request?.url} ${error?.description}",
                        )
                    }
                }
                webChromeClient = object : WebChromeClient() {
                    override fun onConsoleMessage(message: ConsoleMessage): Boolean {
                        Log.d(
                            "Turnstile",
                            "console: ${message.message()} (${message.sourceId()}:${message.lineNumber()})",
                        )
                        return true
                    }
                }

                addJavascriptInterface(
                    object {
                        @JavascriptInterface
                        fun onToken(token: String) {
                            handler.post { onToken(token) }
                        }

                        @JavascriptInterface
                        fun onExpired() {
                            handler.post { onExpired() }
                        }
                    },
                    "AndroidTurnstile",
                )

                val html = """
                    <!doctype html>
                    <html>
                    <head>
                      <meta name="viewport" content="width=device-width, initial-scale=1">
                      <style>
                        html, body { margin: 0; padding: 0; background: transparent; }
                        #turnstile { display: flex; justify-content: center; }
                      </style>
                      <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>
                    </head>
                    <body>
                      <div id="turnstile"></div>
                      <script>
                        function renderTurnstile() {
                          if (!window.turnstile || typeof window.turnstile.render !== 'function') {
                            setTimeout(renderTurnstile, 150);
                            return;
                          }
                          turnstile.render('#turnstile', {
                            sitekey: '$siteKey',
                            theme: 'light',
                            callback: function(token) { AndroidTurnstile.onToken(token); },
                            'expired-callback': function() { AndroidTurnstile.onExpired(); },
                            'error-callback': function() { AndroidTurnstile.onExpired(); }
                          });
                        }
                        renderTurnstile();
                      </script>
                    </body>
                    </html>
                """.trimIndent()

                loadDataWithBaseURL(
                    "https://${host.ifBlank { "tripwise.local" }}",
                    html,
                    "text/html",
                    "UTF-8",
                    null,
                )
            }
        },
        onRelease = { webView -> webView.destroy() },
    )
}
