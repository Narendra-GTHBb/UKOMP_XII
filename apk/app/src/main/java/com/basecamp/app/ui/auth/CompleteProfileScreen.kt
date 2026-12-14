package com.basecamp.app.ui.auth

import androidx.compose.foundation.background
import androidx.compose.foundation.border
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
import androidx.compose.foundation.selection.toggleable
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Email
import androidx.compose.material.icons.filled.Phone
import androidx.compose.material.icons.filled.VerifiedUser
import androidx.compose.material3.Checkbox
import androidx.compose.material3.CheckboxDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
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
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.basecamp.app.data.remote.dto.UserDto
import com.basecamp.app.ui.theme.OceanOutlineVariant
import com.basecamp.app.util.Validators
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSurface
import com.basecamp.app.ui.theme.OceanSurfaceContainer
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanSurfaceContainerLowest
import com.basecamp.app.ui.theme.OceanTertiary
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary

/**
 * Layar wajib setelah user baru membuat akun lewat OTP/Google.
 */
@Composable
fun CompleteProfileScreen(
    user: UserDto?,
    loading: Boolean,
    error: String?,
    onSubmit: (firstName: String, lastName: String, phone: String, termsAccepted: Boolean) -> Unit,
    onConsumeError: () -> Unit,
    onLogout: () -> Unit,
) {
    val initialName = splitDisplayName(user?.name.orEmpty())
    var firstName by remember(user?.id) { mutableStateOf(initialName.first) }
    var lastName by remember(user?.id) { mutableStateOf(initialName.second) }
    var phone by remember(user?.id) { mutableStateOf(user?.phone.orEmpty()) }
    var termsAccepted by remember(user?.id) {
        mutableStateOf(user?.termsAccepted == true)
    }
    val firstNameValid = Validators.isValidPersonName(firstName)
    val lastNameValid = lastName.isBlank() || Validators.isValidPersonName(lastName)
    val phoneValid = Validators.isValidIndonesianPhone(phone)
    val canSubmit = firstNameValid && lastNameValid && phoneValid && termsAccepted
    val snackbarHostState = remember { SnackbarHostState() }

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
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 20.dp, vertical = 12.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                TripwiseMark(size = 36.dp)
                Spacer(Modifier.width(10.dp))
                Text(
                    text = "TRIPWISE",
                    style = MaterialTheme.typography.labelMedium,
                    fontWeight = FontWeight.Bold,
                    color = OceanTextPrimary,
                    letterSpacing = 1.4.sp,
                )
                Spacer(Modifier.weight(1f))
                TextButton(onClick = onLogout, enabled = !loading) {
                    Text(
                        text = "Keluar",
                        color = OceanTextMuted,
                        fontWeight = FontWeight.Medium,
                    )
                }
            }

            Column(
                modifier = Modifier.padding(horizontal = 24.dp, vertical = 8.dp),
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Text(
                        text = "LANGKAH 2 DARI 2",
                        style = MaterialTheme.typography.labelMedium,
                        fontWeight = FontWeight.SemiBold,
                        color = OceanTextMuted,
                        letterSpacing = 0.7.sp,
                    )
                    Spacer(Modifier.weight(1f))
                    AuthStepPill(text = "Verifikasi Profil")
                }
                Spacer(Modifier.height(10.dp))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(6.dp),
                ) {
                    repeat(2) {
                        Box(
                            modifier = Modifier
                                .weight(1f)
                                .height(4.dp)
                                .clip(CircleShape)
                                .background(OceanPrimary),
                        )
                    }
                }

                Spacer(Modifier.height(22.dp))
                Text(
                    text = "Satu langkah lagi, ${firstName.ifBlank { "Penjelajah" }}.",
                    style = MaterialTheme.typography.headlineMedium,
                    fontWeight = FontWeight.Bold,
                    color = OceanTextPrimary,
                    lineHeight = 35.sp,
                )
                Spacer(Modifier.height(8.dp))
                Text(
                    text = "Data ini membantu kami menyiapkan reservasi dan menghubungimu saat di lapangan.",
                    style = MaterialTheme.typography.bodyMedium,
                    color = OceanTextMuted,
                    lineHeight = 21.sp,
                )

                Spacer(Modifier.height(20.dp))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                ) {
                    AuthField(
                        label = "Nama depan",
                        value = firstName,
                        onValueChange = { if (it.length <= 120) firstName = it },
                        enabled = !loading,
                        placeholder = "Nama depan",
                        supportingText = if (firstName.isNotBlank() && !firstNameValid) {
                            "Hanya huruf, minimal 2 karakter, tanpa angka."
                        } else {
                            null
                        },
                        modifier = Modifier.weight(1f),
                    )
                    AuthField(
                        label = "Nama belakang",
                        value = lastName,
                        onValueChange = { if (it.length <= 120) lastName = it },
                        enabled = !loading,
                        placeholder = "Opsional",
                        supportingText = if (lastName.isNotBlank() && !lastNameValid) {
                            "Hanya huruf, minimal 2 karakter, tanpa angka."
                        } else {
                            null
                        },
                        modifier = Modifier.weight(1f),
                    )
                }
                Spacer(Modifier.height(5.dp))
                Text(
                    text = "Nama belakang boleh dikosongkan.",
                    style = MaterialTheme.typography.labelSmall,
                    color = OceanTextMuted,
                )

                Spacer(Modifier.height(18.dp))
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(16.dp))
                        .background(OceanSurfaceContainerLow)
                        .padding(14.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Box(
                        modifier = Modifier
                            .size(42.dp)
                            .clip(RoundedCornerShape(12.dp))
                            .background(OceanSurfaceContainer),
                        contentAlignment = Alignment.Center,
                    ) {
                        Icon(
                            imageVector = Icons.Filled.Email,
                            contentDescription = null,
                            tint = OceanPrimary,
                            modifier = Modifier.size(20.dp),
                        )
                    }
                    Spacer(Modifier.width(12.dp))
                    Column(modifier = Modifier.weight(1f)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Text(
                                text = "Email terverifikasi",
                                style = MaterialTheme.typography.labelSmall,
                                color = OceanTextMuted,
                                modifier = Modifier.weight(1f),
                            )
                            AuthVerifiedPill()
                        }
                        Spacer(Modifier.height(3.dp))
                        Text(
                            text = user?.email.orEmpty().ifBlank { "-" },
                            style = MaterialTheme.typography.bodyMedium,
                            fontWeight = FontWeight.Medium,
                            color = OceanTextPrimary,
                            maxLines = 2,
                            overflow = TextOverflow.Ellipsis,
                        )
                    }
                }

                Spacer(Modifier.height(18.dp))
                AuthField(
                    label = "Nomor WhatsApp aktif",
                    value = phone,
                    onValueChange = { if (it.length <= 20) phone = it },
                    enabled = !loading,
                    placeholder = "08xxxxxxxxxx",
                    leadingIcon = Icons.Filled.Phone,
                    supportingText = if (phone.isNotBlank() && !phoneValid) {
                        "Gunakan format 08xxxxxxxxxx atau +628xxxxxxxxxx."
                    } else {
                        "Dipakai untuk konfirmasi trip dan informasi penting."
                    },
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.Phone,
                        imeAction = ImeAction.Done,
                    ),
                )

                Spacer(Modifier.height(16.dp))
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(16.dp))
                        .border(1.dp, OceanOutlineVariant, RoundedCornerShape(16.dp))
                        .background(OceanSurfaceContainerLowest)
                        .toggleable(
                            value = termsAccepted,
                            enabled = !loading,
                            role = Role.Checkbox,
                        ) { termsAccepted = !termsAccepted }
                        .padding(10.dp),
                    verticalAlignment = Alignment.Top,
                ) {
                    Checkbox(
                        checked = termsAccepted,
                        onCheckedChange = null,
                        enabled = !loading,
                        colors = CheckboxDefaults.colors(
                            checkedColor = OceanPrimary,
                            checkmarkColor = Color.White,
                            uncheckedColor = OceanTextMuted,
                        ),
                    )
                    Spacer(Modifier.width(8.dp))
                    Text(
                        text = "Saya menyetujui penggunaan data pribadi untuk kebutuhan reservasi, koordinasi trip, dan komunikasi dari Tripwise.",
                        style = MaterialTheme.typography.bodySmall,
                        color = OceanTextPrimary,
                        modifier = Modifier.padding(top = 10.dp),
                    )
                }

                Spacer(Modifier.height(14.dp))
                AuthInfoCard(
                    icon = Icons.Filled.VerifiedUser,
                    text = "Data ini bisa kamu ubah lagi nanti di halaman Profil.",
                )

                Spacer(Modifier.height(20.dp))
                AuthPrimaryButton(
                    text = "Simpan & Mulai",
                    loadingText = "Menyimpan...",
                    loading = loading,
                    enabled = canSubmit,
                    onClick = {
                        onSubmit(
                            firstName.trim(),
                            lastName.trim(),
                            phone.trim(),
                            termsAccepted,
                        )
                    },
                )

                Spacer(Modifier.height(12.dp))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.Center,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Icon(
                        imageVector = Icons.Filled.CheckCircle,
                        contentDescription = null,
                        tint = OceanTertiary,
                        modifier = Modifier.size(15.dp),
                    )
                    Spacer(Modifier.width(6.dp))
                    Text(
                        text = "Email dan akunmu sudah aman.",
                        style = MaterialTheme.typography.labelSmall,
                        color = OceanTextMuted,
                    )
                }
                Spacer(Modifier.height(12.dp))
            }
        }
    }
}

/** Membagi nama tampilan menjadi nama depan dan sisa nama. */
private fun splitDisplayName(name: String): Pair<String, String> {
    val trimmed = name.trim()
    if (trimmed.isBlank()) return "" to ""
    val separator = trimmed.indexOf(' ')
    if (separator < 0) return trimmed to ""
    return trimmed.substring(0, separator) to trimmed.substring(separator + 1).trim()
}