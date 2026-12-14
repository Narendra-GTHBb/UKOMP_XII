package com.basecamp.app.ui.auth

import android.util.Patterns
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.VerifiedUser
import androidx.compose.material.icons.filled.Visibility
import androidx.compose.material.icons.filled.VisibilityOff
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSurface
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary

/**
 * Alur lupa password 3 langkah:
 * 1) email, 2) OTP, 3) password baru + konfirmasi.
 */
@Composable
fun ForgotPasswordScreen(
    step: Int,
    email: String,
    notice: String?,
    loading: Boolean,
    error: String?,
    onBack: () -> Unit,
    onClose: () -> Unit,
    onSubmitEmail: (String) -> Unit,
    onVerifyOtp: (String) -> Unit,
    onResendOtp: () -> Unit,
    onSubmitPassword: (String, String) -> Unit,
) {
    var emailInput by remember { mutableStateOf(email) }
    var otpCode by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var confirmation by remember { mutableStateOf("") }
    var passwordVisible by remember { mutableStateOf(false) }
    var confirmationVisible by remember { mutableStateOf(false) }

    LaunchedEffect(email) {
        if (email.isNotBlank()) emailInput = email
    }
    LaunchedEffect(step) {
        otpCode = ""
        password = ""
        confirmation = ""
        passwordVisible = false
        confirmationVisible = false
    }

    val emailValid = Patterns.EMAIL_ADDRESS.matcher(emailInput.trim()).matches()

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(OceanSurface)
            .verticalScroll(rememberScrollState()),
    ) {
        Row(
            modifier = Modifier.fillMaxWidth().padding(horizontal = 12.dp, vertical = 10.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            IconButton(onClick = onBack, enabled = !loading) {
                Icon(
                    imageVector = Icons.AutoMirrored.Filled.ArrowBack,
                    contentDescription = "Kembali",
                    tint = OceanTextPrimary,
                )
            }
            TripwiseMark(size = 36.dp)
            Spacer(Modifier.width(10.dp))
            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = "TRIPWISE",
                    style = MaterialTheme.typography.labelSmall,
                    fontWeight = FontWeight.Bold,
                    color = OceanTextMuted,
                )
                Text(
                    text = "Lupa Password",
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.SemiBold,
                    color = OceanTextPrimary,
                )
            }
            IconButton(onClick = onClose, enabled = !loading) {
                Icon(
                    imageVector = Icons.Filled.Close,
                    contentDescription = "Tutup",
                    tint = OceanTextMuted,
                )
            }
        }

        Column(modifier = Modifier.padding(horizontal = 24.dp, vertical = 8.dp)) {
            AuthStepPill(text = "LANGKAH ${step.coerceIn(1, 3)} DARI 3")
            Spacer(Modifier.height(16.dp))

            when (step) {
                1 -> {
                    Text(
                        text = "Lupa password?",
                        style = MaterialTheme.typography.headlineSmall,
                        fontWeight = FontWeight.Bold,
                        color = OceanTextPrimary,
                    )
                    Spacer(Modifier.height(8.dp))
                    Text(
                        text = "Masukkan email akun. Kami akan mengirim kode OTP 6 digit untuk membuat password baru.",
                        style = MaterialTheme.typography.bodyMedium,
                        color = OceanTextMuted,
                    )
                    Spacer(Modifier.height(20.dp))
                    AuthField(
                        label = "Alamat Email",
                        value = emailInput,
                        onValueChange = { emailInput = it },
                        placeholder = "nama@email.com",
                        enabled = !loading,
                        keyboardOptions = KeyboardOptions(
                            keyboardType = KeyboardType.Email,
                            imeAction = ImeAction.Done,
                        ),
                    )
                    Spacer(Modifier.height(14.dp))
                    AuthInfoCard(
                        icon = Icons.Filled.VerifiedUser,
                        text = "Kode OTP berlaku 10 menit dan hanya bisa dipakai satu kali.",
                    )
                    Spacer(Modifier.height(18.dp))
                    AuthPrimaryButton(
                        text = "Kirim Kode OTP",
                        loadingText = "Mengirim OTP...",
                        loading = loading,
                        enabled = emailValid,
                        onClick = { onSubmitEmail(emailInput) },
                    )
                    Spacer(Modifier.height(10.dp))
                    TextButton(
                        onClick = onClose,
                        enabled = !loading,
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Text("Kembali ke halaman masuk", color = OceanPrimary)
                    }
                }

                2 -> {
                    Text(
                        text = "Masukkan kode OTP",
                        style = MaterialTheme.typography.headlineSmall,
                        fontWeight = FontWeight.Bold,
                        color = OceanTextPrimary,
                    )
                    Spacer(Modifier.height(8.dp))
                    Text(
                        text = "Kode dikirim ke ${email.ifBlank { "email Anda" }}. Cek kotak masuk atau folder spam.",
                        style = MaterialTheme.typography.bodyMedium,
                        color = OceanTextMuted,
                    )
                    Spacer(Modifier.height(20.dp))
                    AuthField(
                        label = "Kode OTP",
                        value = otpCode,
                        onValueChange = { value ->
                            otpCode = value.filter(Char::isDigit).take(6)
                        },
                        placeholder = "6 digit angka",
                        enabled = !loading,
                        keyboardOptions = KeyboardOptions(
                            keyboardType = KeyboardType.NumberPassword,
                            imeAction = ImeAction.Done,
                        ),
                    )
                    if (!notice.isNullOrBlank()) {
                        Spacer(Modifier.height(12.dp))
                        AuthInfoCard(icon = Icons.Filled.VerifiedUser, text = notice)
                    }
                    Spacer(Modifier.height(18.dp))
                    AuthPrimaryButton(
                        text = "Verifikasi Kode",
                        loadingText = "Memverifikasi...",
                        loading = loading,
                        enabled = otpCode.length == 6,
                        onClick = { onVerifyOtp(otpCode) },
                    )
                    Spacer(Modifier.height(4.dp))
                    TextButton(
                        onClick = onResendOtp,
                        enabled = !loading,
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Text("Kirim ulang kode OTP", color = OceanPrimary)
                    }
                }

                else -> {
                    Text(
                        text = "Buat password baru",
                        style = MaterialTheme.typography.headlineSmall,
                        fontWeight = FontWeight.Bold,
                        color = OceanTextPrimary,
                    )
                    Spacer(Modifier.height(8.dp))
                    Text(
                        text = "Password minimal 8 karakter, memuat huruf besar, huruf kecil, angka, dan simbol.",
                        style = MaterialTheme.typography.bodyMedium,
                        color = OceanTextMuted,
                    )
                    Spacer(Modifier.height(20.dp))
                    AuthField(
                        label = "Password Baru",
                        value = password,
                        onValueChange = { password = it },
                        placeholder = "Buat password baru",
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
                                        "Sembunyikan password"
                                    } else {
                                        "Tampilkan password"
                                    },
                                    tint = OceanTextMuted,
                                )
                            }
                        },
                    )
                    Spacer(Modifier.height(12.dp))
                    AuthField(
                        label = "Konfirmasi Password Baru",
                        value = confirmation,
                        onValueChange = { confirmation = it },
                        placeholder = "Ulangi password baru",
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
                            IconButton(onClick = { confirmationVisible = !confirmationVisible }) {
                                Icon(
                                    imageVector = if (confirmationVisible) {
                                        Icons.Filled.VisibilityOff
                                    } else {
                                        Icons.Filled.Visibility
                                    },
                                    contentDescription = if (confirmationVisible) {
                                        "Sembunyikan password"
                                    } else {
                                        "Tampilkan password"
                                    },
                                    tint = OceanTextMuted,
                                )
                            }
                        },
                    )
                    Spacer(Modifier.height(18.dp))
                    AuthPrimaryButton(
                        text = "Simpan Password & Masuk",
                        loadingText = "Menyimpan password...",
                        loading = loading,
                        enabled = password.isNotBlank() && confirmation.isNotBlank(),
                        onClick = { onSubmitPassword(password, confirmation) },
                    )
                }
            }

            if (!error.isNullOrBlank()) {
                Spacer(Modifier.height(12.dp))
                Text(
                    text = error,
                    color = MaterialTheme.colorScheme.error,
                    style = MaterialTheme.typography.bodySmall,
                )
            }

            Spacer(Modifier.height(24.dp))
        }
    }
}
