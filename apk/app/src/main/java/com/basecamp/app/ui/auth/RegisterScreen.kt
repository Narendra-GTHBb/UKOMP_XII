package com.basecamp.app.ui.auth

import android.util.Patterns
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

/**
 * Pendaftaran manual: email + password, lalu verifikasi OTP.
 * Akun baru tetap harus melewati CompleteProfileScreen.
 */
@Composable
fun RegisterScreen(
    loading: Boolean,
    error: String?,
    onRegister: (
        firstName: String,
        lastName: String,
        email: String,
        password: String,
        confirmation: String,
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
    val snackbarHostState = remember { SnackbarHostState() }
    val emailValid = Patterns.EMAIL_ADDRESS.matcher(email.trim()).matches()
    val confirmationMatches = confirmation.isNotBlank() && password == confirmation

    LaunchedEffect(error) {
        error?.let {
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
                            modifier = Modifier.weight(1f),
                        )
                        AuthField(
                            label = "Nama belakang (opsional)",
                            value = lastName,
                            onValueChange = { lastName = it },
                            placeholder = "Pratama",
                            enabled = !loading,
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
                        placeholder = "Minimal 8 karakter",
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

                    Spacer(Modifier.height(18.dp))
                    AuthPrimaryButton(
                        text = "Daftar & Kirim OTP",
                        loadingText = "Mengirim OTP...",
                        loading = loading,
                        enabled = firstName.isNotBlank() &&
                            emailValid &&
                            password.length >= 8 &&
                            confirmationMatches,
                        onClick = {
                            onRegister(firstName, lastName, email, password, confirmation)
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
    val hasLetter = password.any { it.isLetter() }
    val hasDigit = password.any { it.isDigit() }
    val score = when {
        password.isEmpty() -> 0
        password.length < 8 -> 1
        password.length >= 10 && hasLetter && hasDigit -> 3
        else -> 2
    }
    val label = when (score) {
        0 -> "Minimal 8 karakter"
        1 -> "Lemah"
        2 -> "Cukup"
        else -> "Kuat"
    }
    val activeColor = when (score) {
        1 -> StatusDanger
        2 -> StatusWarning
        else -> OceanTertiary
    }

    Row(
        modifier = Modifier.fillMaxWidth(),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Row(
            modifier = Modifier.weight(1f),
            horizontalArrangement = Arrangement.spacedBy(6.dp),
        ) {
            repeat(3) { index ->
                Box(
                    modifier = Modifier
                        .weight(1f)
                        .height(5.dp)
                        .clip(CircleShape)
                        .background(
                            if (index < score) activeColor else OceanOutlineVariant,
                        ),
                )
            }
        }
        Spacer(Modifier.width(12.dp))
        Text(
            text = label,
            style = MaterialTheme.typography.labelSmall,
            color = if (score == 0) OceanTextMuted else activeColor,
            fontWeight = FontWeight.Medium,
        )
    }
}