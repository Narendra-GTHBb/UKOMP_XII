package com.basecamp.app.ui.booking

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
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material.icons.filled.Badge
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.ContactEmergency
import androidx.compose.material.icons.filled.HealthAndSafety
import androidx.compose.material.icons.filled.Lock
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Phone
import androidx.compose.material.icons.filled.Verified
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.basecamp.app.data.remote.dto.TripRegistrationDto
import com.basecamp.app.ui.components.Fmt
import com.basecamp.app.ui.components.LoadingBox
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSurfaceContainer
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanSurfaceContainerLowest
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary
import com.basecamp.app.viewmodel.RegistrationFormUiState

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun RegistrationFormScreen(
    tripPackageId: Int,
    state: RegistrationFormUiState,
    initialName: String = "",
    tripTitle: String? = null,
    tripCoverImage: String? = null,
    tripDepartureDate: String? = null,
    tripReturnDate: String? = null,
    tripPrice: Double? = null,
    onBack: () -> Unit,
    onSubmit: (
        tripPackageId: Int,
        participantName: String,
        nik: String,
        phone: String,
        emergencyName: String,
        emergencyPhone: String,
        onSuccess: (TripRegistrationDto) -> Unit,
    ) -> Unit,
    onSuccess: (TripRegistrationDto) -> Unit,
) {
    var participantName by remember(initialName) { mutableStateOf(initialName) }
    var nik by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var emergencyName by remember { mutableStateOf("") }
    var emergencyPhone by remember { mutableStateOf("") }

    val title = tripTitle ?: "Paket Open Trip"
    val amount = tripPrice ?: 0.0

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Form Pemesanan", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Kembali")
                    }
                },
            )
        },
        bottomBar = {
            Surface(
                color = OceanSurfaceContainerLowest,
                shadowElevation = 10.dp,
            ) {
                Column(modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 10.dp)) {
                    Button(
                        onClick = {
                            onSubmit(tripPackageId, participantName, nik, phone, emergencyName, emergencyPhone, onSuccess)
                        },
                        enabled = !state.submitting,
                        shape = RoundedCornerShape(12.dp),
                        colors = ButtonDefaults.buttonColors(containerColor = OceanPrimary),
                        modifier = Modifier.fillMaxWidth().height(52.dp),
                    ) {
                        if (state.submitting) {
                            Text("Memproses data...", fontWeight = FontWeight.Bold)
                        } else {
                            Text("Lanjut ke Pembayaran", fontWeight = FontWeight.Bold)
                            Spacer(Modifier.width(8.dp))
                            Icon(Icons.AutoMirrored.Filled.ArrowForward, contentDescription = null, modifier = Modifier.size(20.dp))
                        }
                    }
                    Spacer(Modifier.height(6.dp))
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.Center, verticalAlignment = Alignment.CenterVertically) {
                        Icon(Icons.Filled.CheckCircle, contentDescription = null, tint = Color(0xFF00685D), modifier = Modifier.size(14.dp))
                        Spacer(Modifier.width(5.dp))
                        Text("Konfirmasi instan & e-tiket langsung terbit", style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                    }
                }
            }
        },
    ) { padding ->
        if (state.submitting) {
            LoadingBox(Modifier.padding(padding))
            return@Scaffold
        }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp)
                .padding(top = 8.dp, bottom = 24.dp),
        ) {
            Text("Langkah 1: Data Peserta", style = MaterialTheme.typography.labelMedium, fontWeight = FontWeight.Bold, color = OceanPrimary)
            Spacer(Modifier.height(7.dp))
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                Box(modifier = Modifier.weight(1f).height(7.dp).clip(CircleShape).background(OceanPrimary))
                Box(modifier = Modifier.weight(1f).height(7.dp).clip(CircleShape).background(OceanSurfaceContainer))
            }
            Spacer(Modifier.height(12.dp))

            Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                    Box(modifier = Modifier.size(64.dp).clip(RoundedCornerShape(10.dp)).background(OceanSurfaceContainer)) {
                        AsyncImage(model = tripCoverImage, contentDescription = title, contentScale = ContentScale.Crop, modifier = Modifier.fillMaxSize())
                    }
                    Spacer(Modifier.width(10.dp))
                    Column(modifier = Modifier.weight(1f)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Filled.Verified, contentDescription = null, tint = Color(0xFF00685D), modifier = Modifier.size(13.dp))
                            Spacer(Modifier.width(3.dp))
                            Text("Open Trip Terkonfirmasi", fontSize = 10.sp, color = Color(0xFF00685D), fontWeight = FontWeight.Bold)
                        }
                        Text(title, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary, maxLines = 1, overflow = TextOverflow.Ellipsis)
                        Text(
                            "${tripDepartureDate ?: "-"} - ${tripReturnDate ?: "-"} • 1 Peserta",
                            style = MaterialTheme.typography.bodySmall,
                            color = OceanTextMuted,
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis,
                        )
                    }
                    Spacer(Modifier.width(8.dp))
                    Column(horizontalAlignment = Alignment.End) {
                        Text("Total", style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                        Text(Fmt.currency(amount), style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanPrimary)
                    }
                }
            }

            Spacer(Modifier.height(18.dp))
            FormSectionHeader(icon = Icons.Filled.Badge, title = "Identitas Penjelajah", neutralIcon = Icons.Filled.Lock)

            FormTextField(
                value = participantName,
                onValueChange = { participantName = it },
                label = "Nama Lengkap Sesuai KTP",
                leadingIcon = Icons.Filled.Person,
                trailingValid = participantName.isNotBlank(),
                keyboardType = KeyboardType.Text,
                imeAction = ImeAction.Next,
            )

            Spacer(Modifier.height(12.dp))
            Column {
                FormTextField(
                    value = nik,
                    onValueChange = { if (it.length <= 16 && it.all(Char::isDigit)) nik = it },
                    label = "Nomor Induk Kependudukan (NIK)",
                    leadingIcon = Icons.Filled.Badge,
                    supporting = "${nik.length}/16 digit",
                    keyboardType = KeyboardType.Number,
                    imeAction = ImeAction.Next,
                )
                Spacer(Modifier.height(4.dp))
                Text("Dibutuhkan untuk asuransi keselamatan resmi kawasan TN.", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
            }

            Spacer(Modifier.height(12.dp))
            FormTextField(
                value = phone,
                onValueChange = { phone = it },
                label = "Nomor WhatsApp Aktif",
                leadingIcon = Icons.Filled.Phone,
                keyboardType = KeyboardType.Phone,
                imeAction = ImeAction.Next,
            )
            Spacer(Modifier.height(4.dp))
            Text("Undangan grup koordinasi trip akan dikirim ke nomor ini.", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)

            Spacer(Modifier.height(18.dp))
            Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                Box(modifier = Modifier.weight(1f).height(1.dp).background(OceanSurfaceContainer))
                Text("Keselamatan Utama", modifier = Modifier.padding(horizontal = 10.dp), style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
                Box(modifier = Modifier.weight(1f).height(1.dp).background(OceanSurfaceContainer))
            }

            Spacer(Modifier.height(16.dp))
            FormSectionHeader(icon = Icons.Filled.ContactEmergency, title = "Kontak Darurat", subtitle = "Keluarga atau kerabat terdekat")

            FormTextField(
                value = emergencyName,
                onValueChange = { emergencyName = it },
                label = "Nama Kontak Darurat",
                leadingIcon = Icons.Filled.Person,
                keyboardType = KeyboardType.Text,
                imeAction = ImeAction.Next,
            )
            Spacer(Modifier.height(12.dp))
            FormTextField(
                value = emergencyPhone,
                onValueChange = { emergencyPhone = it },
                label = "Nomor Telepon Darurat",
                leadingIcon = Icons.Filled.Phone,
                keyboardType = KeyboardType.Phone,
                imeAction = ImeAction.Done,
            )

            Spacer(Modifier.height(16.dp))
            Surface(color = OceanSurfaceContainerLow, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                    Surface(color = Color(0xFF00685D), shape = CircleShape, modifier = Modifier.size(40.dp)) {
                        Box(contentAlignment = Alignment.Center) {
                            Icon(Icons.Filled.HealthAndSafety, contentDescription = null, tint = Color.White, modifier = Modifier.size(20.dp))
                        }
                    }
                    Spacer(Modifier.width(10.dp))
                    Column {
                        Text("Asuransi Jiwa & Medis Termasuk", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                        Text("Perlindungan resmi otomatis aktif selama perjalanan.", style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
                    }
                }
            }

            if (!state.error.isNullOrBlank()) {
                Spacer(Modifier.height(12.dp))
                Text(state.error, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall)
            }
        }
    }
}

@Composable
private fun FormSectionHeader(
    icon: androidx.compose.ui.graphics.vector.ImageVector,
    title: String,
    subtitle: String? = null,
    neutralIcon: androidx.compose.ui.graphics.vector.ImageVector? = null,
) {
    Row(modifier = Modifier.fillMaxWidth().padding(bottom = 10.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Surface(color = OceanSurfaceContainer, shape = CircleShape, modifier = Modifier.size(34.dp)) {
                Box(contentAlignment = Alignment.Center) {
                    Icon(icon, contentDescription = null, tint = OceanPrimary, modifier = Modifier.size(18.dp))
                }
            }
            Spacer(Modifier.width(8.dp))
            Column {
                Text(title, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = OceanTextPrimary)
                if (subtitle != null) Text(subtitle, style = MaterialTheme.typography.bodySmall, color = OceanTextMuted)
            }
        }
        if (neutralIcon != null) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Icon(neutralIcon, contentDescription = null, tint = Color(0xFF00685D), modifier = Modifier.size(13.dp))
                Spacer(Modifier.width(3.dp))
                Text("Data Aman", style = MaterialTheme.typography.labelSmall, color = Color(0xFF00685D), fontWeight = FontWeight.Bold)
            }
        }
    }
}

@Composable
private fun FormTextField(
    value: String,
    onValueChange: (String) -> Unit,
    label: String,
    leadingIcon: androidx.compose.ui.graphics.vector.ImageVector,
    trailingValid: Boolean = false,
    supporting: String? = null,
    keyboardType: KeyboardType,
    imeAction: ImeAction,
) {
    OutlinedTextField(
        value = value,
        onValueChange = onValueChange,
        label = { Text(label) },
        leadingIcon = { Icon(leadingIcon, contentDescription = null, tint = OceanTextMuted) },
        trailingIcon = {
            if (trailingValid) Icon(Icons.Filled.CheckCircle, contentDescription = null, tint = Color(0xFF00685D))
            else if (supporting != null) Text(supporting, style = MaterialTheme.typography.labelSmall, color = OceanTextMuted)
        },
        singleLine = true,
        shape = RoundedCornerShape(12.dp),
        colors = OutlinedTextFieldDefaults.colors(
            unfocusedContainerColor = OceanSurfaceContainerLowest,
            focusedContainerColor = OceanSurfaceContainerLowest,
            unfocusedBorderColor = OceanSurfaceContainer,
            focusedBorderColor = OceanPrimary,
        ),
        keyboardOptions = KeyboardOptions(keyboardType = keyboardType, imeAction = imeAction),
        modifier = Modifier.fillMaxWidth(),
    )
}
