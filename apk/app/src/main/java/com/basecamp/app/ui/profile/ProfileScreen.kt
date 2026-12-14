package com.basecamp.app.ui.profile

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.ColumnScope
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material.icons.automirrored.filled.ExitToApp
import androidx.compose.material.icons.filled.Badge
import androidx.compose.material.icons.filled.ContactEmergency
import androidx.compose.material.icons.filled.Eco
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.Email
import androidx.compose.material.icons.filled.Key
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Phone
import androidx.compose.material.icons.filled.ReceiptLong
import androidx.compose.material.icons.filled.Settings
import androidx.compose.material.icons.filled.SupportAgent
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material.icons.filled.VerifiedUser
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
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
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import com.basecamp.app.BuildConfig
import com.basecamp.app.data.remote.dto.TripRegistrationDto
import com.basecamp.app.data.remote.dto.UserDto
import com.basecamp.app.util.Validators
import com.basecamp.app.ui.theme.OceanOnPrimary
import com.basecamp.app.ui.theme.OceanOutline
import com.basecamp.app.ui.theme.OceanOutlineVariant
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanPrimaryContainer
import com.basecamp.app.ui.theme.OceanSecondary
import com.basecamp.app.ui.theme.OceanSecondaryFixed
import com.basecamp.app.ui.theme.OceanSurface
import com.basecamp.app.ui.theme.OceanSurfaceContainer
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanSurfaceContainerLowest
import com.basecamp.app.ui.theme.OceanTertiary
import com.basecamp.app.ui.theme.OceanTertiaryFixed
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary
import com.basecamp.app.viewmodel.RegistrationViewModel
import kotlinx.coroutines.launch
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

private val Danger = androidx.compose.ui.graphics.Color(0xFFBA1A1A)
private val DangerSoft = androidx.compose.ui.graphics.Color(0xFFFFDAD6)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProfileScreen(
    user: UserDto?,
    loading: Boolean,
    error: String?,
    passwordOtpSent: Boolean,
    onUpdateProfile: (name: String, phone: String?, onSuccess: () -> Unit) -> Unit,
    onRequestPasswordOtp: () -> Unit,
    onUpdatePassword: (code: String, password: String, confirmation: String, onSuccess: () -> Unit) -> Unit,
    onResetPasswordFlow: () -> Unit,
    onConsumeError: () -> Unit,
    onLogout: () -> Unit,
) {
    val registrationViewModel: RegistrationViewModel = viewModel()
    val myTripsState by registrationViewModel.myTrips.collectAsStateWithLifecycle()

    var showEditProfile by remember { mutableStateOf(false) }
    var showSecurity by remember { mutableStateOf(false) }
    var activeDialog by remember { mutableStateOf<String?>(null) }

    var otp by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var passwordConfirmation by remember { mutableStateOf("") }
    val snackbarHostState = remember { SnackbarHostState() }
    val scope = rememberCoroutineScope()

    LaunchedEffect(Unit) { registrationViewModel.loadMyTrips() }

    LaunchedEffect(error) {
        error?.let {
            snackbarHostState.showSnackbar(it)
            onConsumeError()
        }
    }

    LaunchedEffect(passwordOtpSent) {
        if (passwordOtpSent) {
            snackbarHostState.showSnackbar("Kode OTP telah dikirim ke ${user?.email.orEmpty()}.")
        } else {
            otp = ""
            password = ""
            passwordConfirmation = ""
        }
    }

    val today = remember { SimpleDateFormat("yyyy-MM-dd", Locale.US).format(Date()) }
    val registrations = myTripsState.registrations
    val completedTrips = registrations.count {
        it.status == "terdaftar" && !it.tripPackage?.returnDate.isNullOrBlank() &&
            (it.tripPackage?.returnDate ?: "") < today
    }
    val totalTrips = registrations.size
    val latestRegistration = registrations.firstOrNull()

    Scaffold(
        containerColor = OceanSurface,
        topBar = {
            ProfileTopBar()
        },
        snackbarHost = { SnackbarHost(snackbarHostState) },
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 10.dp),
            verticalArrangement = Arrangement.spacedBy(16.dp),
        ) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = "Profil Saya",
                        style = MaterialTheme.typography.headlineSmall,
                        fontWeight = FontWeight.Bold,
                        color = OceanTextPrimary,
                        letterSpacing = (-0.3).sp,
                    )
                    Text(
                        text = "Kelola identitas, riwayat & preferensi trip",
                        style = MaterialTheme.typography.bodySmall,
                        color = OceanTextMuted,
                    )
                }
                Surface(
                    color = OceanSurfaceContainer,
                    shape = CircleShape,
                    modifier = Modifier.size(40.dp),
                ) {
                    IconButton(onClick = { showSecurity = !showSecurity }) {
                        Icon(
                            imageVector = Icons.Filled.Settings,
                            contentDescription = "Pengaturan akun",
                            tint = OceanTextMuted,
                            modifier = Modifier.size(21.dp),
                        )
                    }
                }
            }

            ProfileCard(
                user = user,
                completedTrips = completedTrips,
                totalTrips = totalTrips,
                onEdit = { showEditProfile = true },
            )

            SectionTitle("Keamanan & Perjalanan")
            Surface(
                color = OceanSurfaceContainerLowest,
                shape = RoundedCornerShape(16.dp),
                shadowElevation = 1.dp,
                modifier = Modifier.fillMaxWidth(),
            ) {
                Column {
                    MenuRow(
                        icon = Icons.Filled.Badge,
                        iconBackground = OceanSurfaceContainer,
                        iconTint = OceanPrimary,
                        title = "Data Identitas Akun",
                        subtitle = user?.email ?: "Nama, email & nomor HP",
                        onClick = { activeDialog = "identity" },
                    )
                    MenuDivider()
                    MenuRow(
                        icon = Icons.Filled.ContactEmergency,
                        iconBackground = OceanSecondaryFixed,
                        iconTint = OceanSecondary,
                        title = "Kontak Darurat Tersimpan",
                        subtitle = latestRegistration?.emergencyName?.takeIf { it.isNotBlank() }
                            ?: "Belum ada kontak darurat",
                        onClick = { activeDialog = "emergency" },
                    )
                    MenuDivider()
                    MenuRow(
                        icon = Icons.Filled.ReceiptLong,
                        iconBackground = OceanSurfaceContainer,
                        iconTint = OceanPrimary,
                        title = "Riwayat Reservasi & Refund",
                        subtitle = if (registrations.isEmpty()) "Belum ada reservasi" else "$totalTrips reservasi tercatat",
                        onClick = { activeDialog = "history" },
                    )
                }
            }

            if (showSecurity) {
                SecurityCard(
                    loading = loading,
                    passwordOtpSent = passwordOtpSent,
                    otp = otp,
                    onOtpChange = { value ->
                        if (value.length <= 6 && value.all(Char::isDigit)) otp = value
                    },
                    password = password,
                    onPasswordChange = { password = it },
                    passwordConfirmation = passwordConfirmation,
                    onPasswordConfirmationChange = { passwordConfirmation = it },
                    onRequestOtp = onRequestPasswordOtp,
                    onSavePassword = {
                        onUpdatePassword(otp, password, passwordConfirmation) {
                            showSecurity = false
                            scope.launch { snackbarHostState.showSnackbar("Password berhasil diperbarui.") }
                        }
                    },
                    onResendOtp = onRequestPasswordOtp,
                    onCancel = {
                        onResetPasswordFlow()
                        showSecurity = false
                    },
                )
            }

            SectionTitle("Bantuan & Regulasi")
            Surface(
                color = OceanSurfaceContainerLowest,
                shape = RoundedCornerShape(16.dp),
                shadowElevation = 1.dp,
                modifier = Modifier.fillMaxWidth(),
            ) {
                Column {
                    MenuRow(
                        icon = Icons.Filled.SupportAgent,
                        iconBackground = OceanTertiaryFixed,
                        iconTint = OceanTertiary,
                        title = "Pusat Bantuan & CS",
                        subtitle = "Panduan cepat menghubungi tim OpenTrip",
                        onClick = { activeDialog = "help" },
                    )
                    MenuDivider()
                    MenuRow(
                        icon = Icons.Filled.VerifiedUser,
                        iconBackground = OceanSurfaceContainer,
                        iconTint = OceanTextMuted,
                        title = "Kebijakan Pembatalan Trip",
                        subtitle = "Hak peserta, refund & cuaca ekstrem",
                        onClick = { activeDialog = "policy" },
                    )
                }
            }

            Surface(
                shape = RoundedCornerShape(16.dp),
                color = OceanSurfaceContainerLow,
                modifier = Modifier.fillMaxWidth(),
            ) {
                Row(
                    modifier = Modifier.padding(14.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Surface(
                        color = OceanPrimary,
                        shape = CircleShape,
                        modifier = Modifier.size(40.dp),
                    ) {
                        Box(contentAlignment = Alignment.Center) {
                            Icon(
                                imageVector = Icons.Filled.Eco,
                                contentDescription = null,
                                tint = OceanOnPrimary,
                                modifier = Modifier.size(20.dp),
                            )
                        }
                    }
                    Spacer(Modifier.width(12.dp))
                    Column(modifier = Modifier.weight(1f)) {
                        Text(
                            text = "Kontribusi Ekowisata",
                            style = MaterialTheme.typography.titleSmall,
                            fontWeight = FontWeight.Bold,
                            color = OceanTextPrimary,
                        )
                        Text(
                            text = "Setiap perjalanan bersama OpenTrip ikut mendukung wisata lokal dan masyarakat setempat.",
                            style = MaterialTheme.typography.bodySmall,
                            color = OceanTextMuted,
                        )
                    }
                }
            }

            Button(
                onClick = onLogout,
                enabled = !loading,
                shape = RoundedCornerShape(12.dp),
                colors = ButtonDefaults.buttonColors(
                    containerColor = DangerSoft,
                    contentColor = Danger,
                ),
                elevation = ButtonDefaults.buttonElevation(defaultElevation = 0.dp),
                modifier = Modifier.fillMaxWidth().height(50.dp),
            ) {
                Icon(Icons.AutoMirrored.Filled.ExitToApp, contentDescription = null, modifier = Modifier.size(19.dp))
                Spacer(Modifier.width(8.dp))
                Text("Keluar dari Akun", fontWeight = FontWeight.SemiBold)
            }

            Column(
                modifier = Modifier.fillMaxWidth().padding(bottom = 8.dp),
                horizontalAlignment = Alignment.CenterHorizontally,
            ) {
                Text(
                    text = "OpenTrip Indonesia v${BuildConfig.VERSION_NAME} (Build ${BuildConfig.VERSION_CODE})",
                    style = MaterialTheme.typography.labelSmall,
                    color = OceanOutline,
                )
                Text(
                    text = "Platform open trip lokal • Demo UKK RPL",
                    style = MaterialTheme.typography.labelSmall,
                    color = OceanOutlineVariant,
                )
            }
        }
    }

    if (showEditProfile) {
        EditProfileDialog(
            user = user,
            loading = loading,
            onDismiss = { showEditProfile = false },
            onSave = { name, phone ->
                onUpdateProfile(name, phone) {
                    showEditProfile = false
                    scope.launch { snackbarHostState.showSnackbar("Profil berhasil diperbarui.") }
                }
            },
        )
    }

    when (activeDialog) {
        "identity" -> InfoDialog(
            title = "Data Identitas Akun",
            onDismiss = { activeDialog = null },
        ) {
            InfoLine("Nama lengkap", user?.name ?: "-")
            InfoLine("Email", user?.email ?: "-")
            InfoLine("Nomor HP", user?.phone?.takeIf { it.isNotBlank() } ?: "Belum diisi")
            InfoLine("Status akun", if (user?.isActive == true) "Aktif & terverifikasi" else "Nonaktif")
        }

        "emergency" -> InfoDialog(
            title = "Kontak Darurat",
            onDismiss = { activeDialog = null },
        ) {
            if (latestRegistration == null || latestRegistration.emergencyName.isBlank()) {
                Text(
                    text = "Belum ada kontak darurat tersimpan. Kontak darurat diisi saat Anda mendaftar trip.",
                    style = MaterialTheme.typography.bodySmall,
                    color = OceanTextMuted,
                )
            } else {
                InfoLine("Nama", latestRegistration.emergencyName)
                InfoLine("Nomor HP", latestRegistration.emergencyPhone)
                InfoLine("Terakhir dipakai", latestRegistration.tripPackage?.title ?: "-")
            }
        }

        "history" -> InfoDialog(
            title = "Riwayat Reservasi & Refund",
            onDismiss = { activeDialog = null },
        ) {
            if (registrations.isEmpty()) {
                Text(
                    text = "Belum ada reservasi. Mulai jelajahi trip dan pendaftaran Anda akan muncul di sini.",
                    style = MaterialTheme.typography.bodySmall,
                    color = OceanTextMuted,
                )
            } else {
                registrations.take(4).forEach { registration ->
                    HistoryRow(registration)
                    Spacer(Modifier.height(8.dp))
                }
            }
        }

        "help" -> InfoDialog(
            title = "Pusat Bantuan",
            onDismiss = { activeDialog = null },
        ) {
            Text(
                text = "Tim OpenTrip siap membantu perjalanan Anda.",
                style = MaterialTheme.typography.bodyMedium,
                color = OceanTextPrimary,
                fontWeight = FontWeight.SemiBold,
            )
            Spacer(Modifier.height(8.dp))
            Text(
                text = "• Cek pengumuman trip untuk info titik kumpul dan perubahan jadwal.\n" +
                    "• Gunakan tombol \"Cek Status Pembayaran\" jika tiket belum berubah setelah membayar.\n" +
                    "• Sertakan kode reservasi saat menghubungi admin agar penanganan lebih cepat.",
                style = MaterialTheme.typography.bodySmall,
                color = OceanTextMuted,
            )
        }

        "policy" -> InfoDialog(
            title = "Kebijakan Pembatalan",
            onDismiss = { activeDialog = null },
        ) {
            Text(
                text = "• Peserta dapat membatalkan sendiri selama status masih menunggu pembayaran.\n" +
                    "• Setelah pembayaran lunas, pembatalan mengikuti kebijakan penyelenggara trip.\n" +
                    "• Jika trip dibatalkan penyelenggara, dana peserta diproses sebagai refund dan statusnya dapat dilihat di detail reservasi.\n" +
                    "• Perubahan jadwal karena cuaca ekstrem akan diumumkan melalui pengumuman trip.",
                style = MaterialTheme.typography.bodySmall,
                color = OceanTextMuted,
            )
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun ProfileTopBar() {
    TopAppBar(
        modifier = Modifier.statusBarsPadding(),
        colors = TopAppBarDefaults.topAppBarColors(containerColor = OceanSurface),
        title = {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text(
                    text = "Profil",
                    style = MaterialTheme.typography.titleLarge,
                    fontWeight = FontWeight.Bold,
                    color = OceanTextPrimary,
                )
            }
        },
        actions = {
            Surface(
                color = OceanPrimary,
                shape = CircleShape,
                modifier = Modifier.size(30.dp).padding(end = 12.dp),
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Icon(
                        imageVector = Icons.Filled.Person,
                        contentDescription = null,
                        tint = OceanOnPrimary,
                        modifier = Modifier.size(17.dp),
                    )
                }
            }
        },
    )
}

@Composable
private fun ProfileCard(
    user: UserDto?,
    completedTrips: Int,
    totalTrips: Int,
    onEdit: () -> Unit,
) {
    Surface(
        color = OceanSurfaceContainerLowest,
        shape = RoundedCornerShape(16.dp),
        shadowElevation = 1.dp,
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column(modifier = Modifier.padding(16.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Box {
                    Surface(
                        color = OceanPrimaryContainer,
                        shape = CircleShape,
                        modifier = Modifier.size(58.dp),
                    ) {
                        Box(contentAlignment = Alignment.Center) {
                            Text(
                                text = initialsOf(user?.name),
                                color = OceanOnPrimary,
                                fontSize = 19.sp,
                                fontWeight = FontWeight.Bold,
                            )
                        }
                    }
                    Surface(
                        color = OceanTertiary,
                        shape = CircleShape,
                        modifier = Modifier.size(20.dp).align(Alignment.BottomEnd),
                    ) {
                        Box(contentAlignment = Alignment.Center) {
                            Icon(
                                imageVector = Icons.Filled.Verified,
                                contentDescription = null,
                                tint = OceanOnPrimary,
                                modifier = Modifier.size(12.dp),
                            )
                        }
                    }
                }
                Spacer(Modifier.width(14.dp))
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = user?.name ?: "Pengguna OpenTrip",
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.Bold,
                        color = OceanTextPrimary,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                    Text(
                        text = user?.email ?: "-",
                        style = MaterialTheme.typography.bodySmall,
                        color = OceanTextMuted,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                    )
                    Spacer(Modifier.height(6.dp))
                    Surface(
                        color = OceanSurfaceContainer,
                        shape = CircleShape,
                    ) {
                        Row(
                            modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Icon(
                                imageVector = Icons.Filled.VerifiedUser,
                                contentDescription = null,
                                tint = OceanPrimary,
                                modifier = Modifier.size(13.dp),
                            )
                            Spacer(Modifier.width(4.dp))
                            Text(
                                text = "Akun Terverifikasi",
                                style = MaterialTheme.typography.labelSmall,
                                color = OceanPrimary,
                                fontWeight = FontWeight.SemiBold,
                            )
                        }
                    }
                }
                IconButton(onClick = onEdit) {
                    Icon(
                        imageVector = Icons.Filled.Edit,
                        contentDescription = "Edit profil",
                        tint = OceanPrimary,
                        modifier = Modifier.size(19.dp),
                    )
                }
            }

            Spacer(Modifier.height(14.dp))
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .clip(RoundedCornerShape(10.dp))
                    .background(OceanSurfaceContainerLow)
                    .padding(vertical = 10.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                ProfileStat(
                    modifier = Modifier.weight(1f),
                    label = "Trip Selesai",
                    value = "$completedTrips Eksplorasi",
                    valueColor = OceanTextPrimary,
                )
                Box(
                    modifier = Modifier
                        .width(1.dp)
                        .height(26.dp)
                        .background(OceanSurfaceContainer),
                )
                ProfileStat(
                    modifier = Modifier.weight(1f),
                    label = "Total Reservasi",
                    value = "$totalTrips Reservasi",
                    valueColor = OceanPrimary,
                )
            }
        }
    }
}

@Composable
private fun ProfileStat(
    modifier: Modifier = Modifier,
    label: String,
    value: String,
    valueColor: androidx.compose.ui.graphics.Color,
) {
    Column(
        modifier = modifier,
        horizontalAlignment = Alignment.CenterHorizontally,
    ) {
        Text(label, style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
        Text(
            text = value,
            style = MaterialTheme.typography.titleSmall,
            fontWeight = FontWeight.Bold,
            color = valueColor,
        )
    }
}

@Composable
private fun SectionTitle(text: String) {
    Text(
        text = text.uppercase(),
        style = MaterialTheme.typography.labelSmall,
        fontWeight = FontWeight.Bold,
        letterSpacing = 0.6.sp,
        color = OceanTextMuted,
        modifier = Modifier.padding(horizontal = 4.dp),
    )
}

@Composable
private fun MenuRow(
    icon: androidx.compose.ui.graphics.vector.ImageVector,
    iconBackground: androidx.compose.ui.graphics.Color,
    iconTint: androidx.compose.ui.graphics.Color,
    title: String,
    subtitle: String,
    onClick: () -> Unit,
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(horizontal = 14.dp, vertical = 12.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Surface(
            color = iconBackground,
            shape = CircleShape,
            modifier = Modifier.size(38.dp),
        ) {
            Box(contentAlignment = Alignment.Center) {
                Icon(
                    imageVector = icon,
                    contentDescription = null,
                    tint = iconTint,
                    modifier = Modifier.size(19.dp),
                )
            }
        }
        Spacer(Modifier.width(12.dp))
        Column(modifier = Modifier.weight(1f)) {
            Text(
                text = title,
                style = MaterialTheme.typography.bodyMedium,
                fontWeight = FontWeight.SemiBold,
                color = OceanTextPrimary,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
            )
            Text(
                text = subtitle,
                style = MaterialTheme.typography.bodySmall,
                color = OceanTextMuted,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
            )
        }
        Icon(
            imageVector = Icons.AutoMirrored.Filled.ArrowForward,
            contentDescription = null,
            tint = OceanOutlineVariant,
            modifier = Modifier.size(20.dp),
        )
    }
}

@Composable
private fun MenuDivider() {
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .padding(start = 64.dp)
            .height(1.dp)
            .background(OceanSurfaceContainerLow),
    )
}

@Composable
private fun SecurityCard(
    loading: Boolean,
    passwordOtpSent: Boolean,
    otp: String,
    onOtpChange: (String) -> Unit,
    password: String,
    onPasswordChange: (String) -> Unit,
    passwordConfirmation: String,
    onPasswordConfirmationChange: (String) -> Unit,
    onRequestOtp: () -> Unit,
    onSavePassword: () -> Unit,
    onResendOtp: () -> Unit,
    onCancel: () -> Unit,
) {
    Surface(
        color = OceanSurfaceContainerLowest,
        shape = RoundedCornerShape(16.dp),
        shadowElevation = 1.dp,
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column(
            modifier = Modifier.padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
        ) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Icon(Icons.Filled.Key, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(18.dp))
                Spacer(Modifier.width(8.dp))
                Text(
                    text = "Keamanan Akun",
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.Bold,
                    color = OceanTextPrimary,
                )
            }
            Text(
                text = "Ubah password setelah memverifikasi email dengan kode OTP.",
                style = MaterialTheme.typography.bodySmall,
                color = OceanTextMuted,
            )

            if (!passwordOtpSent) {
                Button(
                    onClick = onRequestOtp,
                    enabled = !loading,
                    shape = RoundedCornerShape(10.dp),
                    modifier = Modifier.fillMaxWidth().height(46.dp),
                ) {
                    if (loading) {
                        CircularProgressIndicator(modifier = Modifier.size(18.dp), strokeWidth = 2.dp)
                    } else {
                        Text("Kirim OTP untuk Password")
                    }
                }
            } else {
                OutlinedTextField(
                    value = otp,
                    onValueChange = onOtpChange,
                    enabled = !loading,
                    label = { Text("Kode OTP") },
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.NumberPassword,
                        imeAction = ImeAction.Next,
                    ),
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                )
                OutlinedTextField(
                    value = password,
                    onValueChange = onPasswordChange,
                    enabled = !loading,
                    label = { Text("Password baru (min. 8 karakter)") },
                    visualTransformation = PasswordVisualTransformation(),
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.Password,
                        imeAction = ImeAction.Next,
                    ),
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                )
                OutlinedTextField(
                    value = passwordConfirmation,
                    onValueChange = onPasswordConfirmationChange,
                    enabled = !loading,
                    label = { Text("Konfirmasi password baru") },
                    visualTransformation = PasswordVisualTransformation(),
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.Password,
                        imeAction = ImeAction.Done,
                    ),
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                )
                Button(
                    onClick = onSavePassword,
                    enabled = !loading && otp.length == 6 &&
                        password.length >= 8 && password == passwordConfirmation,
                    shape = RoundedCornerShape(10.dp),
                    modifier = Modifier.fillMaxWidth().height(46.dp),
                ) {
                    Text("Simpan Password")
                }
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                ) {
                    TextButton(onClick = onResendOtp, enabled = !loading) { Text("Kirim ulang OTP") }
                    TextButton(onClick = onCancel, enabled = !loading) { Text("Batal") }
                }
            }
        }
    }
}

@Composable
private fun EditProfileDialog(
    user: UserDto?,
    loading: Boolean,
    onDismiss: () -> Unit,
    onSave: (String, String?) -> Unit,
) {
    var name by remember(user?.id) { mutableStateOf(user?.name.orEmpty()) }
    var phone by remember(user?.id) { mutableStateOf(user?.phone.orEmpty()) }
    val nameValid = Validators.isValidPersonName(name)
    val phoneValid = phone.isBlank() || Validators.isValidIndonesianPhone(phone)

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Edit Profil", fontWeight = FontWeight.Bold) },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                OutlinedTextField(
                    value = user?.email.orEmpty(),
                    onValueChange = {},
                    readOnly = true,
                    label = { Text("Email") },
                    leadingIcon = { Icon(Icons.Filled.Email, contentDescription = null) },
                    supportingText = { Text("Email tidak dapat diubah.") },
                    modifier = Modifier.fillMaxWidth(),
                )
                OutlinedTextField(
                    value = name,
                    onValueChange = { name = it },
                    enabled = !loading,
                    label = { Text("Nama lengkap") },
                    leadingIcon = { Icon(Icons.Filled.Person, contentDescription = null) },
                    supportingText = if (name.isNotBlank() && !nameValid) {
                        { Text("Hanya huruf, minimal 2 karakter, tanpa angka.") }
                    } else {
                        null
                    },
                    keyboardOptions = KeyboardOptions(imeAction = ImeAction.Next),
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                )
                OutlinedTextField(
                    value = phone,
                    onValueChange = { phone = it },
                    enabled = !loading,
                    label = { Text("Nomor HP") },
                    leadingIcon = { Icon(Icons.Filled.Phone, contentDescription = null) },
                    supportingText = if (phone.isNotBlank() && !phoneValid) {
                        { Text("Gunakan format 08xxxxxxxxxx atau +628xxxxxxxxxx.") }
                    } else {
                        null
                    },
                    keyboardOptions = KeyboardOptions(
                        keyboardType = KeyboardType.Phone,
                        imeAction = ImeAction.Done,
                    ),
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                )
            }
        },
        confirmButton = {
            Button(
                onClick = { onSave(name.trim(), phone.trim().ifBlank { null }) },
                enabled = !loading && nameValid && phoneValid,
                shape = RoundedCornerShape(10.dp),
            ) {
                if (loading) {
                    CircularProgressIndicator(modifier = Modifier.size(16.dp), strokeWidth = 2.dp)
                } else {
                    Text("Simpan")
                }
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss, enabled = !loading) { Text("Batal") }
        },
    )
}

@Composable
private fun InfoDialog(
    title: String,
    onDismiss: () -> Unit,
    content: @Composable ColumnScope.() -> Unit,
) {
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text(title, fontWeight = FontWeight.Bold) },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) { content() }
        },
        confirmButton = {
            TextButton(onClick = onDismiss) { Text("Tutup") }
        },
    )
}

@Composable
private fun InfoLine(label: String, value: String) {
    Column {
        Text(label, style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
        Text(
            text = value,
            style = MaterialTheme.typography.bodyMedium,
            fontWeight = FontWeight.SemiBold,
            color = OceanTextPrimary,
        )
    }
}

@Composable
private fun HistoryRow(registration: TripRegistrationDto) {
    Surface(
        color = OceanSurfaceContainerLow,
        shape = RoundedCornerShape(10.dp),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column(modifier = Modifier.padding(10.dp)) {
            Text(
                text = registration.tripPackage?.title ?: "Paket Open Trip",
                style = MaterialTheme.typography.bodyMedium,
                fontWeight = FontWeight.SemiBold,
                color = OceanTextPrimary,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis,
            )
            Spacer(Modifier.height(2.dp))
            Text(
                text = "${registration.registrationCode} • ${statusLabel(registration.status)}" +
                    (registration.refundStatus?.let { " • ${refundLabel(it)}" } ?: ""),
                style = MaterialTheme.typography.labelSmall,
                color = OceanTextMuted,
            )
        }
    }
}

private fun statusLabel(status: String): String = when (status) {
    "terdaftar" -> "Lunas"
    "menunggu_bayar" -> "Menunggu bayar"
    "dibatalkan" -> "Dibatalkan"
    "kadaluarsa" -> "Kedaluwarsa"
    else -> status
}

private fun refundLabel(refundStatus: String): String = when (refundStatus) {
    "perlu_refund" -> "Refund diproses"
    "sudah_refund" -> "Sudah refund"
    else -> refundStatus
}

private fun initialsOf(name: String?): String {
    if (name.isNullOrBlank()) return "OT"
    val parts = name.trim().split(Regex("\\s+")).filter { it.isNotBlank() }
    return parts.take(2).mapNotNull { it.firstOrNull()?.uppercaseChar() }.joinToString("").ifBlank { "OT" }
}
