package com.basecamp.app.ui.auth

import android.util.Patterns
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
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
import androidx.compose.foundation.text.BasicTextField
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Cancel
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.Email
import androidx.compose.material.icons.filled.VerifiedUser
import androidx.compose.material.icons.filled.Visibility
import androidx.compose.material.icons.filled.VisibilityOff
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.key
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.credentials.CredentialManager
import androidx.credentials.CustomCredential
import androidx.credentials.GetCredentialRequest
import androidx.credentials.exceptions.GetCredentialCancellationException
import androidx.credentials.exceptions.GetCredentialException
import androidx.credentials.exceptions.NoCredentialException
import com.basecamp.app.BuildConfig
import com.basecamp.app.ui.theme.OceanOutlineVariant
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSecondary
import com.basecamp.app.ui.theme.OceanSurface
import com.basecamp.app.ui.theme.OceanSurfaceContainer
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanSurfaceContainerLowest
import com.basecamp.app.ui.theme.OceanTertiary
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary
import com.google.android.libraries.identity.googleid.GetGoogleIdOption
import com.google.android.libraries.identity.googleid.GoogleIdTokenCredential
import com.google.android.libraries.identity.googleid.GoogleIdTokenParsingException
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

@Composable
fun LoginOtpScreen(
    loading: Boolean,
    error: String?,
    otpSent: Boolean,
    manualRegistration: Boolean,
    emailSubmitted: String,
    otpNotice: String?,
    onRequestOtp: (String, String, String?) -> Unit,
    onVerifyOtp: (String) -> Unit,
    onResendOtp: () -> Unit,
    onGoogleToken: (String) -> Unit,
    onGoogleError: (String) -> Unit,
    onRegister: () -> Unit,
    onForgotPassword: () -> Unit,
    onChangeEmail: () -> Unit,
    onBack: () -> Unit = {},
) {
    val context = LocalContext.current
    val coroutineScope = rememberCoroutineScope()
    var googleLoading by remember { mutableStateOf(false) }
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var passwordVisible by remember { mutableStateOf(false) }
    var turnstileToken by remember { mutableStateOf("") }
    var captchaKey by remember { mutableStateOf(0) }
    val emailValid = Patterns.EMAIL_ADDRESS.matcher(email.trim()).matches()
    val captchaRequired = BuildConfig.TURNSTILE_SITE_KEY.isNotBlank()

    LaunchedEffect(error) {
        if (!error.isNullOrBlank()) {
            turnstileToken = ""
            captchaKey++
        }
    }

    val startGoogleSignIn: () -> Unit = {
        if (BuildConfig.GOOGLE_WEB_CLIENT_ID.isBlank()) {
            onGoogleError(
                "Login Google belum dikonfigurasi. Isi google.webClientId di apk/local.properties.",
            )
        } else {
            googleLoading = true
            coroutineScope.launch {
                try {
                    val googleOption = GetGoogleIdOption.Builder()
                        .setServerClientId(BuildConfig.GOOGLE_WEB_CLIENT_ID)
                        .setFilterByAuthorizedAccounts(false)
                        .setAutoSelectEnabled(false)
                        .build()
                    val request = GetCredentialRequest.Builder()
                        .addCredentialOption(googleOption)
                        .build()
                    val result = CredentialManager.create(context).getCredential(
                        context = context,
                        request = request,
                    )
                    val credential = result.credential
                    if (
                        credential is CustomCredential &&
                        credential.type == GoogleIdTokenCredential.TYPE_GOOGLE_ID_TOKEN_CREDENTIAL
                    ) {
                        val idToken = GoogleIdTokenCredential
                            .createFrom(credential.data)
                            .idToken
                        onGoogleToken(idToken)
                    } else {
                        onGoogleError("Google tidak mengembalikan kredensial yang valid.")
                    }
                } catch (_: GetCredentialCancellationException) {
                    // Pengguna menutup pemilih akun; jangan tampilkan error.
                } catch (_: NoCredentialException) {
                    onGoogleError(
                        "Tidak ada akun Google yang bisa dipilih di perangkat ini. " +
                            "Tambahkan akun Google di pengaturan HP, atau masuk dengan email dan OTP.",
                    )
                } catch (exception: GoogleIdTokenParsingException) {
                    onGoogleError("Token Google tidak dapat dibaca. Coba lagi.")
                } catch (_: GetCredentialException) {
                    onGoogleError(
                        "Tidak dapat masuk dengan Google. Pastikan akun Google sudah ditambahkan " +
                            "di HP, lalu coba lagi atau gunakan email dan OTP.",
                    )
                } finally {
                    googleLoading = false
                }
            }
        }
    }

    if (!otpSent) {
        LoginWelcomeContent(
            email = email,
            emailValid = emailValid,
            onEmailChange = { email = it },
            password = password,
            passwordVisible = passwordVisible,
            onPasswordChange = { password = it },
            onTogglePassword = { passwordVisible = !passwordVisible },
            turnstileSiteKey = BuildConfig.TURNSTILE_SITE_KEY,
            turnstileToken = turnstileToken,
            captchaKey = captchaKey,
            onTurnstileToken = { turnstileToken = it },
            onTurnstileExpired = {
                turnstileToken = ""
                captchaKey++
            },
            captchaRequired = captchaRequired,
            loading = loading,
            googleLoading = googleLoading,
            error = error,
            onRequestOtp = { onRequestOtp(email, password, turnstileToken.ifBlank { null }) },
            onGoogleClick = startGoogleSignIn,
            onRegister = onRegister,
            onForgotPassword = onForgotPassword,
            onClose = onBack,
        )
    } else {
        OtpContent(
            loading = loading,
            error = error,
            email = emailSubmitted,
            otpNotice = otpNotice,
            manualRegistration = manualRegistration,
            onVerifyOtp = onVerifyOtp,
            onResendOtp = onResendOtp,
            onChangeEmail = onChangeEmail,
            onBack = onBack,
        )
    }
}

@Composable
private fun LoginWelcomeContent(
    email: String,
    emailValid: Boolean,
    onEmailChange: (String) -> Unit,
    password: String,
    passwordVisible: Boolean,
    onPasswordChange: (String) -> Unit,
    onTogglePassword: () -> Unit,
    turnstileSiteKey: String,
    turnstileToken: String,
    captchaKey: Int,
    onTurnstileToken: (String) -> Unit,
    onTurnstileExpired: () -> Unit,
    captchaRequired: Boolean,
    loading: Boolean,
    googleLoading: Boolean,
    error: String?,
    onRequestOtp: () -> Unit,
    onGoogleClick: () -> Unit,
    onRegister: () -> Unit,
    onForgotPassword: () -> Unit,
    onClose: () -> Unit,
) {
    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(OceanSurface)
            .verticalScroll(rememberScrollState()),
    ) {
        Box(
            modifier = Modifier
                .fillMaxWidth()
                .height(330.dp)
                .background(
                    Brush.verticalGradient(
                        listOf(Color(0xFF0F1B2A), OceanSecondary, OceanPrimary),
                    ),
                ),
        ) {
            OceanHeroBackdrop()

            Column(
                modifier = Modifier.fillMaxSize().padding(24.dp),
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    TripwiseMark(onDark = true, size = 42.dp)
                    Spacer(Modifier.width(11.dp))
                    Text(
                        text = "TRIPWISE",
                        color = Color.White,
                        fontWeight = FontWeight.Bold,
                        fontSize = 16.sp,
                        letterSpacing = 2.sp,
                    )
                    Spacer(Modifier.weight(1f))
                    IconButton(
                        onClick = onClose,
                        modifier = Modifier
                            .size(40.dp)
                            .clip(CircleShape)
                            .background(Color.White.copy(alpha = 0.12f)),
                    ) {
                        Icon(
                            imageVector = Icons.Filled.Close,
                            contentDescription = "Tutup",
                            tint = Color.White,
                        )
                    }
                }

                Spacer(Modifier.weight(1f))

                AuthStepPill(text = "Eksplorasi Bahari Nusantara", onDark = true)
                Spacer(Modifier.height(13.dp))
                Text(
                    text = "Selamat Datang",
                    color = Color.White,
                    fontWeight = FontWeight.Bold,
                    fontSize = 34.sp,
                    lineHeight = 40.sp,
                )
                Spacer(Modifier.height(8.dp))
                Text(
                    text = "Open trip pilihan, teman baru, dan cerita yang tinggal kamu jalani.",
                    color = Color.White.copy(alpha = 0.86f),
                    style = MaterialTheme.typography.bodyLarge,
                    lineHeight = 23.sp,
                )
                Spacer(Modifier.height(26.dp))
            }
        }

        Surface(
            modifier = Modifier.fillMaxWidth(),
            color = OceanSurfaceContainerLowest,
            shape = RoundedCornerShape(topStart = 28.dp, topEnd = 28.dp),
        ) {
            Column(modifier = Modifier.padding(24.dp)) {
                Text(
                    text = "Masuk atau daftar",
                    style = MaterialTheme.typography.headlineSmall,
                    fontWeight = FontWeight.Bold,
                    color = OceanTextPrimary,
                )
                Spacer(Modifier.height(6.dp))
                Text(
                    text = "Masukkan email dan password akun, lalu verifikasi kode OTP.",
                    style = MaterialTheme.typography.bodyMedium,
                    color = OceanTextMuted,
                )

                Spacer(Modifier.height(20.dp))
                AuthField(
                    label = "Alamat Email",
                    value = email,
                    onValueChange = onEmailChange,
                    placeholder = "nama@email.com",
                    leadingIcon = Icons.Filled.Email,
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.Email,
                        imeAction = ImeAction.Done,
                    ),
                    supportingText = if (email.isNotBlank() && !emailValid) {
                        "Format email belum valid."
                    } else {
                        null
                    },
                    trailingContent = if (email.isNotEmpty()) {
                        {
                            IconButton(onClick = { onEmailChange("") }) {
                                Icon(
                                    imageVector = Icons.Filled.Cancel,
                                    contentDescription = "Hapus input",
                                    tint = OceanTextMuted,
                                )
                            }
                        }
                    } else {
                        null
                    },
                )

                Spacer(Modifier.height(14.dp))
                AuthField(
                    label = "Password",
                    value = password,
                    onValueChange = onPasswordChange,
                    placeholder = "Masukkan password akun",
                    enabled = !loading,
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.Password,
                        imeAction = ImeAction.Done,
                    ),
                    visualTransformation = if (passwordVisible) {
                        VisualTransformation.None
                    } else {
                        PasswordVisualTransformation()
                    },
                    trailingContent = {
                        IconButton(onClick = onTogglePassword) {
                            Icon(
                                imageVector = if (passwordVisible) {
                                    Icons.Filled.VisibilityOff
                                } else {
                                    Icons.Filled.Visibility
                                },
                                contentDescription = if (passwordVisible) {
                                    "Sembunyikan password"
                                } else {
                                    "Tampilkan password"
                                },
                                tint = OceanTextMuted,
                            )
                        }
                    },
                )

                TextButton(
                    onClick = onForgotPassword,
                    enabled = !loading,
                    modifier = Modifier.align(Alignment.End),
                ) {
                    Text(
                        text = "Lupa password?",
                        color = OceanPrimary,
                        fontWeight = FontWeight.SemiBold,
                    )
                }

                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(
                        imageVector = Icons.Filled.VerifiedUser,
                        contentDescription = null,
                        tint = OceanSecondary,
                        modifier = Modifier.size(16.dp),
                    )
                    Spacer(Modifier.width(6.dp))
                    Text(
                        text = "Dua langkah: password + OTP email.",
                        style = MaterialTheme.typography.labelMedium,
                        color = OceanTextMuted,
                    )
                }

                if (captchaRequired) {
                    Spacer(Modifier.height(12.dp))
                    key(captchaKey) {
                        TurnstileBox(
                            siteKey = turnstileSiteKey,
                            host = BuildConfig.TURNSTILE_HOST,
                            onToken = onTurnstileToken,
                            onExpired = onTurnstileExpired,
                        )
                    }
                    if (turnstileToken.isBlank()) {
                        Text(
                            text = "Selesaikan verifikasi keamanan di atas.",
                            style = MaterialTheme.typography.labelSmall,
                            color = OceanTextMuted,
                        )
                    }
                }

                if (!error.isNullOrBlank()) {
                    Spacer(Modifier.height(10.dp))
                    Text(
                        text = error,
                        color = MaterialTheme.colorScheme.error,
                        style = MaterialTheme.typography.bodySmall,
                    )
                }

                Spacer(Modifier.height(18.dp))
                AuthPrimaryButton(
                    text = "Masuk & Kirim OTP",
                    loadingText = "Memeriksa password...",
                    loading = loading,
                    enabled = emailValid && password.isNotBlank() &&
                        (!captchaRequired || turnstileToken.isNotBlank()),
                    onClick = onRequestOtp,
                )

                Spacer(Modifier.height(20.dp))
                AuthDivider()
                Spacer(Modifier.height(16.dp))

                AuthGoogleButton(
                    loading = googleLoading,
                    enabled = !loading,
                    onClick = onGoogleClick,
                )

                Spacer(Modifier.height(8.dp))
                Text(
                    text = "Hanya akun Google yang sudah ditambahkan di HP ini yang muncul di pemilih akun.",
                    modifier = Modifier.fillMaxWidth(),
                    style = MaterialTheme.typography.bodySmall,
                    color = OceanTextMuted,
                    textAlign = TextAlign.Center,
                )

                Spacer(Modifier.height(10.dp))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.Center,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Text(
                        text = "Belum punya akun?",
                        style = MaterialTheme.typography.bodyMedium,
                        color = OceanTextMuted,
                    )
                    TextButton(onClick = onRegister, enabled = !loading) {
                        Text(
                            text = "Daftar akun baru",
                            color = OceanPrimary,
                            fontWeight = FontWeight.SemiBold,
                        )
                    }
                }

                Text(
                    text = "Dengan masuk, Anda menyetujui Ketentuan Layanan & Kebijakan Privasi Tripwise.",
                    style = MaterialTheme.typography.labelSmall,
                    color = OceanTextMuted,
                    textAlign = TextAlign.Center,
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 8.dp),
                )
            }
        }
    }
}

@Composable
private fun OtpContent(
    loading: Boolean,
    error: String?,
    email: String,
    otpNotice: String?,
    manualRegistration: Boolean,
    onVerifyOtp: (String) -> Unit,
    onResendOtp: () -> Unit,
    onChangeEmail: () -> Unit,
    onBack: () -> Unit,
) {
    var otpCode by remember { mutableStateOf("") }
    var resendCooldown by remember { mutableStateOf(0) }

    LaunchedEffect(resendCooldown) {
        if (resendCooldown > 0) {
            delay(1000)
            resendCooldown -= 1
        }
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(OceanSurface)
            .verticalScroll(rememberScrollState()),
    ) {
        Row(
            modifier = Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            IconButton(onClick = onBack) {
                Icon(
                    imageVector = Icons.AutoMirrored.Filled.ArrowBack,
                    contentDescription = "Kembali",
                    tint = OceanTextPrimary,
                )
            }
            Spacer(Modifier.width(4.dp))
            TripwiseMark(size = 36.dp)
            Spacer(Modifier.width(10.dp))
            Column {
                Text(
                    text = "TRIPWISE",
                    style = MaterialTheme.typography.labelSmall,
                    fontWeight = FontWeight.Bold,
                    color = OceanTextMuted,
                    letterSpacing = 1.4.sp,
                )
                Text(
                    text = "Verifikasi OTP",
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.SemiBold,
                    color = OceanTextPrimary,
                )
            }
        }

        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 24.dp)
                .padding(top = 16.dp, bottom = 32.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            Box(
                modifier = Modifier
                    .size(76.dp)
                    .clip(RoundedCornerShape(24.dp))
                    .background(OceanSurfaceContainer),
                contentAlignment = Alignment.Center,
            ) {
                Icon(
                    imageVector = Icons.Filled.Email,
                    contentDescription = null,
                    tint = OceanPrimary,
                    modifier = Modifier.size(34.dp),
                )
            }

            Spacer(Modifier.height(20.dp))
            Text(
                text = "Cek emailmu.",
                style = MaterialTheme.typography.headlineMedium,
                fontWeight = FontWeight.Bold,
                color = OceanTextPrimary,
                textAlign = TextAlign.Center,
            )
            Spacer(Modifier.height(8.dp))
            Text(
                text = "Kami mengirim 6 digit kode verifikasi ke",
                style = MaterialTheme.typography.bodyMedium,
                color = OceanTextMuted,
                textAlign = TextAlign.Center,
            )
            Spacer(Modifier.height(12.dp))

            Row(
                modifier = Modifier
                    .clip(CircleShape)
                    .background(OceanSurfaceContainerLow)
                    .clickable(onClick = onChangeEmail)
                    .padding(horizontal = 14.dp, vertical = 10.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Icon(
                    imageVector = Icons.Filled.Email,
                    contentDescription = null,
                    tint = OceanSecondary,
                    modifier = Modifier.size(17.dp),
                )
                Spacer(Modifier.width(7.dp))
                Text(
                    text = email,
                    style = MaterialTheme.typography.bodyMedium,
                    color = OceanTextPrimary,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis,
                    modifier = Modifier.weight(1f, fill = false),
                )
                Spacer(Modifier.width(6.dp))
                Icon(
                    imageVector = Icons.Filled.Edit,
                    contentDescription = "Ganti email",
                    tint = OceanPrimary,
                    modifier = Modifier.size(15.dp),
                )
            }

            Spacer(Modifier.height(24.dp))
            BasicTextField(
                value = otpCode,
                onValueChange = { value ->
                    otpCode = value.filter { char -> char.isDigit() }.take(6)
                },
                enabled = !loading,
                keyboardOptions = KeyboardOptions(
                    keyboardType = KeyboardType.NumberPassword,
                    imeAction = ImeAction.Done,
                ),
                keyboardActions = KeyboardActions(
                    onDone = {
                        if (otpCode.length == 6 && !loading) {
                            onVerifyOtp(otpCode)
                        }
                    },
                ),
                modifier = Modifier.fillMaxWidth(),
                decorationBox = {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        repeat(6) { index ->
                            val char = otpCode.getOrNull(index)?.toString() ?: ""
                            val isFocused = otpCode.length == index
                            val shape = RoundedCornerShape(12.dp)
                            Box(
                                modifier = Modifier
                                    .weight(1f)
                                    .height(56.dp)
                                    .clip(shape)
                                    .background(
                                        if (isFocused) OceanSurfaceContainerLowest else OceanSurfaceContainerLow,
                                    )
                                    .border(
                                        width = if (isFocused) 2.dp else 1.dp,
                                        color = if (isFocused) OceanPrimary else OceanSurfaceContainer,
                                        shape = shape,
                                    ),
                                contentAlignment = Alignment.Center,
                            ) {
                                Text(
                                    text = char,
                                    fontSize = 22.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = OceanTextPrimary,
                                )
                            }
                        }
                    }
                },
            )

            Spacer(Modifier.height(12.dp))
            if (!error.isNullOrBlank()) {
                Text(
                    text = error,
                    color = MaterialTheme.colorScheme.error,
                    style = MaterialTheme.typography.bodySmall,
                    textAlign = TextAlign.Center,
                    modifier = Modifier.fillMaxWidth(),
                )
                Spacer(Modifier.height(12.dp))
            }

            AuthInfoCard(
                icon = Icons.Filled.VerifiedUser,
                text = "Kode verifikasi berlaku selama 10 menit. Cek folder spam atau promosi jika belum masuk.",
            )

            Spacer(Modifier.height(18.dp))
            AuthPrimaryButton(
                text = if (manualRegistration) "Verifikasi & Daftar" else "Verifikasi Akun",
                loadingText = "Memverifikasi...",
                loading = loading,
                enabled = otpCode.length == 6,
                onClick = { onVerifyOtp(otpCode) },
            )

            Spacer(Modifier.height(8.dp))
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.Center,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                TextButton(
                    onClick = {
                        onResendOtp()
                        resendCooldown = 15
                    },
                    enabled = !loading && resendCooldown == 0,
                ) {
                    Text(
                        text = if (resendCooldown > 0) {
                            "Kirim ulang (${resendCooldown}s)"
                        } else {
                            "Kirim ulang kode"
                        },
                        color = if (loading || resendCooldown > 0) {
                            OceanTextMuted
                        } else {
                            OceanPrimary
                        },
                        fontWeight = FontWeight.SemiBold,
                    )
                }
                Text(
                    text = "·",
                    color = OceanOutlineVariant,
                )
                TextButton(onClick = onChangeEmail, enabled = !loading) {
                    Text(
                        text = "Ganti email",
                        color = OceanPrimary,
                        fontWeight = FontWeight.SemiBold,
                    )
                }
            }

            if (!otpNotice.isNullOrBlank()) {
                Spacer(Modifier.height(6.dp))
                Text(
                    text = otpNotice,
                    style = MaterialTheme.typography.bodySmall,
                    color = OceanTertiary,
                    textAlign = TextAlign.Center,
                    modifier = Modifier.fillMaxWidth(),
                )
            }

            if (manualRegistration) {
                Text(
                    text = "Setelah OTP terverifikasi, kamu akan melengkapi profil.",
                    style = MaterialTheme.typography.labelMedium,
                    color = OceanTextMuted,
                    textAlign = TextAlign.Center,
                    modifier = Modifier.padding(top = 2.dp),
                )
            }
        }
    }
}