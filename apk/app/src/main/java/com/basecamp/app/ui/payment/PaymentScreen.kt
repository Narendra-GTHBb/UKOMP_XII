package com.basecamp.app.ui.payment

import android.annotation.SuppressLint
import android.app.Dialog
import android.os.Message
import android.view.ViewGroup
import android.webkit.JavascriptInterface
import android.webkit.WebChromeClient
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.AccountBalance
import androidx.compose.material.icons.filled.CreditCard
import androidx.compose.material.icons.filled.Explore
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.QrCode2
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.Security
import androidx.compose.material.icons.filled.Smartphone
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.viewinterop.AndroidView
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.compose.LifecycleEventEffect
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import com.basecamp.app.BuildConfig
import com.basecamp.app.ui.components.ErrorBox
import com.basecamp.app.ui.components.Fmt
import com.basecamp.app.ui.components.LoadingBox
import com.basecamp.app.ui.components.PaymentCountdown
import com.basecamp.app.ui.components.rememberRemainingSeconds
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSecondary
import com.basecamp.app.ui.theme.OceanSurfaceContainer
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanSurfaceContainerLowest
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary
import com.basecamp.app.viewmodel.RegistrationViewModel
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

private data class PaymentMethod(
    val value: String,
    val title: String,
    val subtitle: String,
    val note: String,
    val icon: ImageVector,
)

private val paymentMethods = listOf(
    PaymentMethod("qris", "QRIS", "GoPay, OVO, BCA, Livin, ShopeePay", "Konfirmasi otomatis instan", Icons.Filled.QrCode2),
    PaymentMethod("va_bca", "BCA Virtual Account", "Transfer via m-BCA, KlikBCA, ATM", "Bebas biaya transfer", Icons.Filled.AccountBalance),
    PaymentMethod("va_bni", "BNI Virtual Account", "Transfer via BNI Mobile Banking, ATM", "Dicek otomatis 24 jam", Icons.Filled.AccountBalance),
    PaymentMethod("gopay", "GoPay & E-Wallet", "GoPay, ShopeePay, DANA", "Langsung diarahkan ke aplikasi", Icons.Filled.Smartphone),
    PaymentMethod("credit_card", "Kartu Kredit / Debit Online", "Visa, Mastercard, JCB, Amex", "3D Secure terverifikasi", Icons.Filled.CreditCard),
)

@OptIn(ExperimentalMaterial3Api::class)
@SuppressLint("SetJavaScriptEnabled")
@Composable
fun PaymentScreen(
    registrationId: Int,
    onBack: () -> Unit,
    onPaid: () -> Unit,
) {
    val viewModel: RegistrationViewModel = viewModel()
    val paymentState by viewModel.payment.collectAsStateWithLifecycle()
    val detailState by viewModel.detail.collectAsStateWithLifecycle()
    var paymentResult by remember { mutableStateOf<String?>(null) }
    var polling by remember { mutableStateOf(false) }
    var checkMessage by remember { mutableStateOf<String?>(null) }
    var selectedMethod by remember { mutableStateOf("qris") }
    val scope = rememberCoroutineScope()

    LaunchedEffect(registrationId) { viewModel.loadDetail(registrationId) }

    LaunchedEffect(paymentResult) {
        if (paymentResult == "success" || paymentResult == "pending" || paymentResult == "close") {
            polling = true
            checkMessage = null

            // QRIS/GoPay kadang baru settle setelah pengguna kembali dari
            // aplikasi e-wallet, jadi polling dibuat lebih panjang.
            val attempts = if (paymentResult == "close") 5 else 60

            repeat(attempts) {
                delay(3000)
                if (viewModel.syncPaymentStatus(registrationId) == "terdaftar") {
                    onPaid()
                    return@LaunchedEffect
                }
            }

            polling = false
            checkMessage = "Pembayaran belum terkonfirmasi. Tekan Cek Status Pembayaran untuk memeriksa ulang."
        }
    }

    // Saat pengguna kembali dari aplikasi GoPay/e-wallet, cek status otomatis.
    LifecycleEventEffect(Lifecycle.Event.ON_RESUME) {
        if (paymentState.snapData != null) {
            scope.launch {
                if (viewModel.syncPaymentStatus(registrationId) == "terdaftar") {
                    onPaid()
                }
            }
        }
    }

    val registration = detailState.registration
    val tripTitle = registration?.tripPackage?.title ?: "Paket Open Trip"
    val amount = registration?.amount ?: 0.0
    val remainingSeconds = rememberRemainingSeconds(registration?.expiresAt)
    val paymentExpired = registration?.status == "menunggu_bayar" &&
        !registration?.expiresAt.isNullOrBlank() && remainingSeconds <= 0

    fun syncPaymentStatus() {
        if (polling) return

        scope.launch {
            polling = true
            checkMessage = null

            val status = viewModel.syncPaymentStatus(registrationId)

            polling = false

            if (status == "terdaftar") {
                onPaid()
            } else {
                checkMessage = "Pembayaran belum terkonfirmasi. Jika sudah membayar, coba lagi beberapa saat."
            }
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Pembayaran", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Kembali")
                    }
                },
                actions = {
                    if (paymentState.snapData != null) {
                        IconButton(
                            onClick = { syncPaymentStatus() },
                        ) {
                            if (polling) {
                                CircularProgressIndicator(modifier = Modifier.size(20.dp), strokeWidth = 2.dp)
                            } else {
                                Icon(Icons.Filled.Refresh, contentDescription = "Cek status pembayaran")
                            }
                        }
                    }
                },
            )
        },
        bottomBar = {
            if (paymentState.snapData == null) {
                Surface(color = OceanSurfaceContainerLowest, shadowElevation = 10.dp) {
                    Button(
                        onClick = { viewModel.requestSnapToken(registrationId, selectedMethod) },
                        enabled = !paymentState.loading && !paymentExpired,
                        shape = RoundedCornerShape(12.dp),
                        colors = ButtonDefaults.buttonColors(containerColor = OceanPrimary),
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 10.dp).height(52.dp),
                    ) {
                        Icon(Icons.Filled.Lock, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(8.dp))
                        Text(
                            when {
                                paymentExpired -> "Waktu Pembayaran Habis"
                                paymentState.loading -> "Memproses..."
                                else -> "Bayar ${Fmt.currency(amount)}"
                            },
                            fontWeight = FontWeight.Bold,
                        )
                    }
                }
            }
        },
    ) { padding ->
        Box(modifier = Modifier.fillMaxSize().padding(padding)) {
            when {
                paymentState.loading && paymentState.snapData == null -> LoadingBox()

                paymentState.error != null && paymentState.snapData == null -> ErrorBox(
                    message = paymentState.error.orEmpty(),
                    onRetry = { viewModel.requestSnapToken(registrationId, selectedMethod) },
                )

                paymentState.snapData == null -> Column(
                    modifier = Modifier
                        .fillMaxSize()
                        .verticalScroll(rememberScrollState())
                        .padding(horizontal = 16.dp)
                        .padding(top = 8.dp, bottom = 20.dp),
                ) {
                    PaymentCountdown(
                        expiresAt = registration?.expiresAt,
                        status = registration?.status ?: "menunggu_bayar",
                        onExpired = { viewModel.loadDetail(registrationId) },
                    )
                    Spacer(Modifier.height(10.dp))

                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Langkah 2 dari 2", style = MaterialTheme.typography.labelMedium, color = OceanSecondary, fontWeight = FontWeight.Bold)
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Filled.Security, contentDescription = null, tint = Color(0xFF00685D), modifier = Modifier.size(14.dp))
                            Spacer(Modifier.width(4.dp))
                            Text("Transaksi Aman", style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                        }
                    }
                    Spacer(Modifier.height(8.dp))
                    Box(modifier = Modifier.fillMaxWidth().height(7.dp).clip(RoundedCornerShape(50)).background(OceanSurfaceContainer)) {
                        Box(modifier = Modifier.fillMaxWidth().height(7.dp).clip(RoundedCornerShape(50)).background(OceanPrimary))
                    }
                    Spacer(Modifier.height(10.dp))
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("✓ Detail Pemesan", style = MaterialTheme.typography.labelMedium, color = OceanTextMuted)
                        Text("2  Pembayaran", style = MaterialTheme.typography.labelMedium, color = OceanPrimary, fontWeight = FontWeight.Bold)
                    }

                    Spacer(Modifier.height(16.dp))
                    Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                        Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("Kode Reservasi", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
                                Text(registration?.registrationCode ?: "Memuat...", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                            }
                            Row(modifier = Modifier.fillMaxWidth().background(OceanSurfaceContainerLowest, RoundedCornerShape(8.dp)).padding(10.dp), verticalAlignment = Alignment.CenterVertically) {
                                Icon(Icons.Filled.Explore, contentDescription = null, tint = OceanSecondary, modifier = Modifier.size(20.dp))
                                Spacer(Modifier.width(8.dp))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(tripTitle, style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.SemiBold, color = OceanTextPrimary)
                                    Text("Paket Open Trip • 1 Peserta", style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                                }
                            }
                            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                Text("Total Tagihan", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
                                Text(Fmt.currency(amount), style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.Bold, color = OceanPrimary)
                            }
                        }
                    }

                    Spacer(Modifier.height(18.dp))
                    Text("Pilih Metode Pembayaran", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                    Spacer(Modifier.height(10.dp))

                    paymentMethods.forEach { method ->
                        val selected = selectedMethod == method.value
                        Surface(
                            onClick = { selectedMethod = method.value },
                            shape = RoundedCornerShape(12.dp),
                            color = if (selected) OceanSurfaceContainerLowest else OceanSurfaceContainerLowest,
                            shadowElevation = if (selected) 2.dp else 1.dp,
                            modifier = Modifier.fillMaxWidth().padding(bottom = 8.dp),
                        ) {
                            Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                                Box(modifier = Modifier.size(48.dp).clip(RoundedCornerShape(10.dp)).background(OceanSurfaceContainerLow), contentAlignment = Alignment.Center) {
                                    Icon(method.icon, contentDescription = null, tint = if (method.value.contains("va")) OceanSecondary else OceanPrimary, modifier = Modifier.size(24.dp))
                                }
                                Spacer(Modifier.width(12.dp))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(method.title, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                                    Text(method.subtitle, style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
                                    Text(method.note, style = MaterialTheme.typography.labelSmall, color = if (selected) OceanSecondary else OceanTextMuted)
                                }
                                Box(modifier = Modifier.size(20.dp).clip(CircleShape).background(if (selected) OceanPrimary else OceanSurfaceContainer), contentAlignment = Alignment.Center) {
                                    if (selected) Box(modifier = Modifier.size(8.dp).clip(CircleShape).background(Color.White))
                                }
                            }
                        }
                    }

                    Spacer(Modifier.height(4.dp))
                    Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                        Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.Top) {
                            Icon(Icons.Filled.Security, contentDescription = null, tint = OceanSecondary, modifier = Modifier.size(20.dp))
                            Spacer(Modifier.width(8.dp))
                            Text("Pembayaran diproses aman oleh Midtrans Indonesia dengan enkripsi.", style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                        }
                    }
                }

                else -> Column(modifier = Modifier.fillMaxSize()) {
                    SnapWebView(
                        snapToken = paymentState.snapData?.snapToken.orEmpty(),
                        clientKey = BuildConfig.MIDTRANS_CLIENT_KEY,
                        onResult = { paymentResult = it },
                        modifier = Modifier.weight(1f),
                    )

                    Surface(color = OceanSurfaceContainerLowest, shadowElevation = 8.dp) {
                        Column(modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 10.dp)) {
                            checkMessage?.let { message ->
                                Text(
                                    message,
                                    style = MaterialTheme.typography.labelSmall,
                                    color = OceanTextMuted,
                                )
                                Spacer(Modifier.height(6.dp))
                            }

                            Button(
                                onClick = { syncPaymentStatus() },
                                enabled = !polling,
                                shape = RoundedCornerShape(12.dp),
                                colors = ButtonDefaults.buttonColors(containerColor = OceanPrimary),
                                modifier = Modifier.fillMaxWidth().height(48.dp),
                            ) {
                                if (polling) {
                                    CircularProgressIndicator(
                                        modifier = Modifier.size(18.dp),
                                        strokeWidth = 2.dp,
                                        color = Color.White,
                                    )
                                } else {
                                    Icon(Icons.Filled.Refresh, contentDescription = null, modifier = Modifier.size(18.dp))
                                }
                                Spacer(Modifier.width(8.dp))
                                Text(
                                    if (polling) "Memeriksa pembayaran..." else "Cek Status Pembayaran",
                                    fontWeight = FontWeight.Bold,
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun SnapWebView(
    snapToken: String,
    clientKey: String,
    onResult: (String) -> Unit,
    modifier: Modifier = Modifier,
) {
    val html = remember(snapToken, clientKey) {
        """
        <!DOCTYPE html>
        <html>
        <head>
          <meta name="viewport" content="width=device-width, initial-scale=1.0">
          <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="$clientKey"></script>
          <style>
            html, body { margin: 0; padding: 0; background: #F8F9FF; color: #19324D; }
            body { font-family: sans-serif; }
            #status { padding: 16px; text-align: center; font-size: 14px; }
            #snap-container { width: 100%; min-height: 100vh; }
          </style>
        </head>
        <body>
          <p id="status">Membuka pembayaran Midtrans Snap...</p>
          <div id="snap-container"></div>
          <script>
            function notify(value){ if(window.Android) Android.onResult(value); }
            function showError(message){
              var status = document.getElementById('status');
              status.style.display = 'block';
              status.innerText = message;
              notify('error');
            }
            if (typeof snap === 'undefined') {
              showError('Gagal memuat Midtrans Snap. Periksa koneksi internet.');
            } else {
              try {
                document.getElementById('status').style.display = 'none';
                snap.embed('$snapToken', {
                  embedId: 'snap-container',
                  onSuccess: function(r){ notify('success'); },
                  onPending: function(r){ notify('pending'); },
                  onError: function(r){ notify('error'); },
                  onClose: function(){ notify('close'); }
                });
              } catch (e) {
                showError('Gagal membuka halaman pembayaran Midtrans.');
              }
            }
          </script>
        </body>
        </html>
        """.trimIndent()
    }

    AndroidView(
        modifier = modifier,
        factory = { context ->
            val webView = WebView(context)
            webView.apply {
                settings.javaScriptEnabled = true
                settings.domStorageEnabled = true
                // Diperlukan Snap (beberapa metode bayar membuka jendela baru),
                // tetapi akses ke berkas lokal tetap dimatikan.
                settings.javaScriptCanOpenWindowsAutomatically = true
                settings.setSupportMultipleWindows(true)
                settings.allowFileAccess = false
                settings.allowContentAccess = false
                @Suppress("DEPRECATION")
                settings.allowFileAccessFromFileURLs = false
                @Suppress("DEPRECATION")
                settings.allowUniversalAccessFromFileURLs = false
                settings.setGeolocationEnabled(false)
                webViewClient = WebViewClient()
                webChromeClient = object : WebChromeClient() {
                    override fun onCreateWindow(
                        view: WebView?,
                        isDialog: Boolean,
                        isUserGesture: Boolean,
                        resultMsg: Message?,
                    ): Boolean {
                        val transport = resultMsg?.obj as? WebView.WebViewTransport ?: return false
                        val popup = WebView(context).apply {
                            settings.javaScriptEnabled = true
                            settings.domStorageEnabled = true
                            settings.javaScriptCanOpenWindowsAutomatically = true
                            settings.allowFileAccess = false
                            settings.allowContentAccess = false
                            settings.setGeolocationEnabled(false)
                            webViewClient = WebViewClient()
                        }
                        val dialog = Dialog(context, android.R.style.Theme_DeviceDefault_Light_NoActionBar).apply {
                            setContentView(
                                popup,
                                ViewGroup.LayoutParams(
                                    ViewGroup.LayoutParams.MATCH_PARENT,
                                    ViewGroup.LayoutParams.MATCH_PARENT,
                                ),
                            )
                            setOnDismissListener { popup.destroy() }
                        }
                        popup.webChromeClient = object : WebChromeClient() {
                            override fun onCloseWindow(window: WebView) {
                                dialog.dismiss()
                            }
                        }
                        transport.webView = popup
                        resultMsg.sendToTarget()
                        dialog.show()
                        dialog.window?.setLayout(
                            ViewGroup.LayoutParams.MATCH_PARENT,
                            ViewGroup.LayoutParams.MATCH_PARENT,
                        )
                        return true
                    }
                }
                // Jembatan JS hanya menerima hasil dari halaman Midtrans. Status
                // pembayaran tetap diverifikasi ulang ke server, jadi jembatan ini
                // tidak bisa dipakai untuk memalsukan pelunasan.
                addJavascriptInterface(
                    object {
                        @JavascriptInterface
                        fun onResult(value: String) {
                            val host = webView.url
                                ?.let { runCatching { android.net.Uri.parse(it).host }.getOrNull() }
                            if (host != "app.sandbox.midtrans.com" && host != "app.midtrans.com") {
                                return
                            }
                            onResult(value)
                        }
                    },
                    "Android",
                )
                loadDataWithBaseURL("https://app.sandbox.midtrans.com", html, "text/html", "UTF-8", null)
            }
        },
    )
}
