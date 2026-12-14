package com.basecamp.app.ui.auth

import android.util.Patterns
import com.basecamp.app.BuildConfig
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Email
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Visibility
import androidx.compose.material.icons.filled.VisibilityOff
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.key
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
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
import com.basecamp.app.ui.theme.StatusDanger
import com.basecamp.app.ui.theme.StatusWarning
import com.basecamp.app.util.Validators

/**
 * Pendaftaran manual: email + password, lalu verifikasi OTP.
 * Akun baru tetap harus melewati CompleteProfileScreen.
 */
@Composable
fun RegisterScreen(
    loading: Boolean,
    error: String?,
    onGoogleToken: (String) -> Unit,
    onGoogleError: (String) -> Unit,
    onRegister: (
        firstName: String,
        lastName: String,
        email: String,
        password: String,
        confirmation: String,
        turnstileToken: String?,
    ) -> Unit,
    onConsumeError: () -> Unit,
    onBack: () -> Unit,
) {
    var firstName by remember { mutableStateOf("") }
    var lastName by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var confirmation by remember { mutableStateOf("") }
    var passwordVisible by remember { mutableStateOf(false) }
    var confirmationVisible by remember { mutableStateOf(false) }
    var turnstileToken by remember { mutableStateOf("") }
    var captchaKey by remember { mutableStateOf(0) }
    val captchaRequired = BuildConfig.TURNSTILE_SITE_KEY.isNotBlank()
    val snackbarHostState = remember { SnackbarHostState() }
    val emailValid = Patterns.EMAIL_ADDRESS.matcher(email.trim()).matches()
    val firstNameValid = Validators.isValidPersonName(firstName)
    val lastNameValid = lastName.isBlank() || Validators.isValidPersonName(lastName)
    val passwordValid = Validators.isStrongPassword(password)
    val confirmationMatches = confirmation.isNotBlank() && password == confirmation

    LaunchedEffect(error) {
        error?.let {
            turnstileToken = ""
            captchaKey++
            snackbarHostState.showSnackbar(it)
            onConsumeError()
        }
    }

    Scaffold(
        containerColor = OceanSurface,
        contentWindowInsets = WindowInsets(0, 0, 0, 0),
        snackbarHost = { SnackbarHost(snackbarHostState) },
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState()),
        ) {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(224.dp)
                    .background(
                        Brush.verticalGradient(
                            listOf(OceanSecondary, OceanPrimary),
                        ),
                    ),
            ) {
                OceanHeroBackdrop()
                Column(modifier = Modifier.fillMaxSize().padding(20.dp)) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        IconButton(
                            onClick = onBack,
                            enabled = !loading,
                            modifier = Modifier
                                .size(42.dp)
                                .clip(CircleShape)
                                .background(Color.White.copy(alpha = 0.14f)),
                        ) {
                            Icon(
                                imageVector = Icons.AutoMirrored.Filled.ArrowBack,
                                contentDescription = "Kembali",
                                tint = Color.White,
                            )
                        }
                        Spacer(Modifier.weight(1f))
                        AuthStepPill(text = "Langkah 1 dari 2", onDark = true)
                    }
                    Spacer(Modifier.weight(1f))
                    Text(
                        text = "Buat akunmu.",
                        color = Color.White,
                        fontSize = 30.sp,
                        lineHeight = 36.sp,
                        fontWeight = FontWeight.Bold,
                    )
                    Spacer(Modifier.height(6.dp))
                    Text(
                        text = "Satu akun untuk semua petualangan bahari & eksplorasi nusantara.",
                        color = Color.White.copy(alpha = 0.86f),
                        style = MaterialTheme.typography.bodyMedium,
                        lineHeight = 21.sp,
                    )
                    Spacer(Modifier.height(22.dp))
                }
            }

            Surface(
                modifier = Modifier.fillMaxWidth(),
                color = OceanSurfaceContainerLowest,
                shape = RoundedCornerShape(topStart = 28.dp, topEnd = 28.dp),
            ) {
                Column(modifier = Modifier.padding(24.dp)) {
                    GoogleSignInButton(
                        enabled = !loading,
                        text = "Daftar dengan Google",
                        onToken = onGoogleToken,
                        onError = onGoogleError,
                    )
                    Spacer(Modifier.height(18.dp))
                    AuthDivider()
                    Spacer(Modifier.height(18.dp))

                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(12.dp),
                    ) {
                        AuthField(
                            label = "Nama depan",
                            value = firstName,
                            onValueChange = { firstName = it },
                            placeholder = "Dimas",
                            enabled = !loading,
                            supportingText = if (firstName.isNotBlank() && !firstNameValid) {
                                "Hanya huruf, minimal 2 karakter, tanpa angka."
                            } else {
                                null
                            },
                            modifier = Modifier.weight(1f),
                        )
                        AuthField(
                            label = "Nama belakang (opsional)",
                            value = lastName,
                            onValueChange = { lastName = it },
                            placeholder = "Pratama",
                            enabled = !loading,
                            supportingText = if (lastName.isNotBlank() && !lastNameValid) {
                                "Hanya huruf, minimal 2 karakter, tanpa angka."
                            } else {
                                null
                            },
                            modifier = Modifier.weight(1f),
                        )
                    }

                    Spacer(Modifier.height(16.dp))
                    AuthField(
                        label = "Email aktif",
                        value = email,
                        onValueChange = { email = it },
                        placeholder = "nama@email.com",
                        leadingIcon = Icons.Filled.Email,
                        enabled = !loading,
                        keyboardOptions = KeyboardOptions(
                            keyboardType = KeyboardType.Email,
                            imeAction = ImeAction.Next,
                        ),
                        trailingContent = if (emailValid) {
                            {
                                Icon(
                                    imageVector = Icons.Filled.CheckCircle,
                                    contentDescription = "Format email valid",
                                    tint = OceanTertiary,
                                )
                            }
                        } else {
                            null
                        },
                    )
                    if (email.isNotBlank() && emailValid) {
                        Spacer(Modifier.height(5.dp))
                        Text(
                            text = "Format email valid",
                            style = MaterialTheme.typography.labelSmall,
                            color = OceanTertiary,
                        )
                    }

                    Spacer(Modifier.height(16.dp))
                    AuthField(
                        label = "Kata sandi",
                        value = password,
                        onValueChange = { password = it },
                        placeholder = "Min. 8 karakter, huruf besar & kecil, angka, simbol",
                        leadingIcon = Icons.Filled.Lock,
                        enabled = !loading,
                        keyboardOptions = KeyboardOptions(
                            keyboardType = KeyboardType.Password,
                            imeAction = ImeAction.Next,
                        ),
                        visualTransformation = if (passwordVisible) {
                            VisualTransformation.None
                        } else {
                            PasswordVisualTransformation()
                        },
                        trailingContent = {
                            IconButton(onClick = { passwordVisible = !passwordVisible }) {
                                Icon(
                                    imageVector = if (passwordVisible) {
                                        Icons.Filled.VisibilityOff
                                    } else {
                                        Icons.Filled.Visibility
                                    },
                                    contentDescription = if (passwordVisible) {
                                        "Sembunyikan kata sandi"
                                    } else {
                                        "Tampilkan kata sandi"
                                    },
                                    tint = OceanTextMuted,
                                )
                            }
                        },
                    )

                    Spacer(Modifier.height(9.dp))
                    PasswordStrength(password = password)

                    Spacer(Modifier.height(16.dp))
                    AuthField(
                        label = "Konfirmasi kata sandi",
                        value = confirmation,
                        onValueChange = { confirmation = it },
                        placeholder = "Ulangi kata sandi",
                        leadingIcon = Icons.Filled.Lock,
                        enabled = !loading,
                        keyboardOptions = KeyboardOptions(
                            keyboardType = KeyboardType.Password,
                            imeAction = ImeAction.Done,
                        ),
                        visualTransformation = if (confirmationVisible) {
                            VisualTransformation.None
                        } else {
                            PasswordVisualTransformation()
                        },
                        trailingContent = {
                            IconButton(
                                onClick = { confirmationVisible = !confirmationVisible },
                            ) {
                                Icon(
                                    imageVector = if (confirmationVisible) {
                                        Icons.Filled.VisibilityOff
                                    } else {
                                        Icons.Filled.Visibility
                                    },
                                    contentDescription = if (confirmationVisible) {
                                        "Sembunyikan konfirmasi kata sandi"
                                    } else {
                                        "Tampilkan konfirmasi kata sandi"
                                    },
                                    tint = OceanTextMuted,
                                )
                            }
                        },
                    )
                    if (confirmation.isNotBlank() && !confirmationMatches) {
                        Spacer(Modifier.height(5.dp))
                        Text(
                            text = "Konfirmasi kata sandi belum cocok.",
                            style = MaterialTheme.typography.labelSmall,
                            color = StatusDanger,
                        )
                    } else if (confirmationMatches) {
                        Spacer(Modifier.height(5.dp))
                        Text(
                            text = "Konfirmasi kata sandi cocok",
                            style = MaterialTheme.typography.labelSmall,
                            color = OceanTertiary,
                        )
                    }

                    Spacer(Modifier.height(18.dp))
                    AuthInfoCard(
                        icon = Icons.Filled.Lock,
                        text = "Data dikirim melalui koneksi aman dan hanya dipakai untuk akun Tripwise.",
                    )

                    if (captchaRequired) {
                        Spacer(Modifier.height(14.dp))
                        key(captchaKey) {
                            TurnstileBox(
                                siteKey = BuildConfig.TURNSTILE_SITE_KEY,
                                host = BuildConfig.TURNSTILE_HOST,
                                onToken = { turnstileToken = it },
                                onExpired = { turnstileToken = "" },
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

                    Spacer(Modifier.height(18.dp))
                    AuthPrimaryButton(
                        text = "Daftar & Kirim OTP",
                        loadingText = "Mengirim OTP...",
                        loading = loading,
                        enabled = firstNameValid &&
                            lastNameValid &&
                            emailValid &&
                            passwordValid &&
                            confirmationMatches &&
                            (!captchaRequired || turnstileToken.isNotBlank()),
                        onClick = {
                            onRegister(
                                firstName,
                                lastName,
                                email,
                                password,
                                confirmation,
                                turnstileToken.ifBlank { null },
                            )
                        },
                    )

                    Spacer(Modifier.height(10.dp))
                    Text(
                        text = "Setelah verifikasi, kamu akan melengkapi WhatsApp dan persetujuan data.",
                        style = MaterialTheme.typography.bodySmall,
                        color = OceanTextMuted,
                    )

                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.Center,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Text(
                            text = "Sudah punya akun?",
                            style = MaterialTheme.typography.bodyMedium,
                            color = OceanTextMuted,
                        )
                        TextButton(onClick = onBack, enabled = !loading) {
                            Text(
                                text = "Masuk",
                                color = OceanPrimary,
                                fontWeight = FontWeight.SemiBold,
                            )
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun PasswordStrength(password: String) {
    val policy = Validators.passwordPolicy(password)
    val checks = listOf(
        "8+ karakter" to policy.minLength,
        "Huruf besar" to policy.hasUppercase,
        "Huruf kecil" to policy.hasLowercase,
        "Angka" to policy.hasDigit,
        "Simbol" to policy.hasSymbol,
    )
    val passed = checks.count { it.second }
    val activeColor = if (policy.isValid) OceanTertiary else StatusWarning

    Column(modifier = Modifier.fillMaxWidth()) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Row(
                modifier = Modifier.weight(1f),
                horizontalArrangement = Arrangement.spacedBy(6.dp),
            ) {
                repeat(checks.size) { index ->
                    Box(
                        modifier = Modifier
                            .weight(1f)
                            .height(5.dp)
                            .clip(CircleShape)
                            .background(
                                if (index < passed) activeColor else OceanOutlineVariant,
                            ),
                    )
                }
            }
            Spacer(Modifier.width(12.dp))
            Text(
                text = when {
                    password.isEmpty() -> "Persyaratan"
                    policy.isValid -> "Kuat"
                    else -> "Belum lengkap"
                },
                style = MaterialTheme.typography.labelSmall,
                color = if (password.isEmpty()) OceanTextMuted else activeColor,
                fontWeight = FontWeight.Medium,
            )
        }
        Spacer(Modifier.height(6.dp))
        Text(
            text = checks.joinToString("  •  ") { (label, ok) ->
                if (ok) "✓ $label" else "○ $label"
            },
            style = MaterialTheme.typography.labelSmall,
            color = OceanTextMuted,
        )
    }
}