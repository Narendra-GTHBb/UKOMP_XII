package com.basecamp.app.ui.splash

import androidx.compose.foundation.Image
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
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Security
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.basecamp.app.R
import com.basecamp.app.di.ServiceLocator
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSecondary
import com.basecamp.app.ui.theme.OceanSurface
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary
import kotlinx.coroutines.delay

@Composable
fun SplashScreen(onFinished: () -> Unit) {
    LaunchedEffect(Unit) {
        ServiceLocator.tokenStore.load()
        delay(1800)
        onFinished()
    }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(
                Brush.verticalGradient(
                    colors = listOf(
                        Color(0xFFF8FCFF),
                        OceanSurface,
                        Color(0xFFEDF7FF),
                    ),
                ),
            ),
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 28.dp)
                .padding(top = 42.dp),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically,
        ) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Box(
                    modifier = Modifier
                        .size(9.dp)
                        .clip(CircleShape)
                        .background(Color(0xFF009F8B)),
                )
                Spacer(Modifier.width(8.dp))
                Text(
                    text = "NUSANTARA LIVE",
                    style = MaterialTheme.typography.labelLarge,
                    fontWeight = FontWeight.Medium,
                    color = OceanTextMuted,
                )
            }

            Row(verticalAlignment = Alignment.CenterVertically) {
                Icon(
                    imageVector = Icons.Filled.Security,
                    contentDescription = null,
                    tint = Color(0xFF9AA3AE),
                    modifier = Modifier.size(22.dp),
                )
                Spacer(Modifier.width(5.dp))
                Text(
                    text = "ID",
                    style = MaterialTheme.typography.labelLarge,
                    color = Color(0xFF9AA3AE),
                )
            }
        }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(horizontal = 28.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.Center,
        ) {
            Box(
                modifier = Modifier.size(202.dp),
                contentAlignment = Alignment.Center,
            ) {
                Box(
                    modifier = Modifier
                        .size(184.dp)
                        .clip(CircleShape)
                        .background(Color.White.copy(alpha = 0.92f)),
                )
                Box(
                    modifier = Modifier
                        .align(Alignment.TopEnd)
                        .padding(top = 18.dp, end = 20.dp)
                        .size(20.dp)
                        .clip(CircleShape)
                        .background(OceanSecondary),
                )
                Surface(
                    color = Color.White,
                    shape = CircleShape,
                    shadowElevation = 12.dp,
                    modifier = Modifier.size(142.dp),
                ) {
                    Box(contentAlignment = Alignment.Center) {
                        Surface(
                            color = OceanSurfaceContainerLow,
                            shape = RoundedCornerShape(28.dp),
                            modifier = Modifier.size(82.dp),
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                Image(
                                    painter = painterResource(R.drawable.tripwise_mark),
                                    contentDescription = "Tripwise",
                                    modifier = Modifier.size(44.dp),
                                )
                            }
                        }
                    }
                }
            }

            Spacer(Modifier.height(18.dp))

            Text(
                text = "Tripwise",
                style = MaterialTheme.typography.headlineLarge,
                fontSize = 38.sp,
                lineHeight = 44.sp,
                fontWeight = FontWeight.Bold,
                color = OceanTextPrimary,
                textAlign = TextAlign.Center,
            )
            Spacer(Modifier.height(8.dp))
            Text(
                text = "Jelajahi Alam & Budaya Nusantara",
                style = MaterialTheme.typography.titleMedium,
                color = OceanTextMuted,
                textAlign = TextAlign.Center,
            )

            Spacer(Modifier.height(22.dp))
            Row(
                modifier = Modifier
                    .clip(RoundedCornerShape(50))
                    .background(Color.White.copy(alpha = 0.58f))
                    .padding(horizontal = 18.dp, vertical = 9.dp),
                horizontalArrangement = Arrangement.Center,
                verticalAlignment = Alignment.CenterVertically,
            ) {
                Text("Komodo", style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.SemiBold, color = OceanPrimary)
                Text("  •  ", color = Color(0xFFB0BAC6))
                Text("Raja Ampat", style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.SemiBold, color = OceanPrimary)
                Text("  •  ", color = Color(0xFFB0BAC6))
                Text("Bromo", style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.SemiBold, color = OceanPrimary)
            }
        }

        Column(
            modifier = Modifier
                .align(Alignment.BottomCenter)
                .fillMaxWidth()
                .padding(horizontal = 28.dp)
                .padding(bottom = 34.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            CircularProgressIndicator(
                modifier = Modifier.size(44.dp),
                color = OceanPrimary,
                trackColor = Color(0xFFDDE8F7),
                strokeWidth = 5.dp,
            )
            Spacer(Modifier.height(14.dp))
            Text(
                text = "Menyiapkan rute terbaik...",
                style = MaterialTheme.typography.bodyMedium,
                color = OceanTextMuted,
            )
            Spacer(Modifier.height(24.dp))
            Surface(
                color = Color.White.copy(alpha = 0.48f),
                shape = RoundedCornerShape(50),
                modifier = Modifier,
            ) {
                Row(
                    modifier = Modifier.padding(horizontal = 14.dp, vertical = 8.dp),
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Icon(
                        imageVector = Icons.Filled.Security,
                        contentDescription = null,
                        tint = OceanPrimary,
                        modifier = Modifier.size(18.dp),
                    )
                    Spacer(Modifier.width(8.dp))
                    Text(
                        text = "Terdaftar ASITA & Kemenparekraf RI",
                        style = MaterialTheme.typography.labelMedium,
                        fontWeight = FontWeight.Medium,
                        color = OceanTextPrimary,
                    )
                }
            }
            Spacer(Modifier.height(12.dp))
            Text(
                text = "•  v2.4.0 — Ekspedisi Aman Terpercaya",
                style = MaterialTheme.typography.labelMedium,
                color = OceanTextMuted,
            )
        }
    }
}
