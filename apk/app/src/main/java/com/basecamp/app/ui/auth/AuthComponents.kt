package com.basecamp.app.ui.auth

import androidx.compose.foundation.Canvas
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.geometry.Offset
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.Path
import androidx.compose.ui.graphics.drawscope.Stroke
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.Dp
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.basecamp.app.R
import com.basecamp.app.ui.theme.OceanOutlineVariant
import com.basecamp.app.ui.theme.OceanPrimary
import com.basecamp.app.ui.theme.OceanSecondary
import com.basecamp.app.ui.theme.OceanSecondaryFixed
import com.basecamp.app.ui.theme.OceanSurfaceContainer
import com.basecamp.app.ui.theme.OceanSurfaceContainerLow
import com.basecamp.app.ui.theme.OceanTertiary
import com.basecamp.app.ui.theme.OceanTertiaryFixed
import com.basecamp.app.ui.theme.OceanTextMuted
import com.basecamp.app.ui.theme.OceanTextPrimary

@Composable
fun TripwiseMark(
    modifier: Modifier = Modifier,
    onDark: Boolean = false,
    size: Dp = 44.dp,
) {
    val shape = RoundedCornerShape(size * 0.30f)
    Box(
        modifier = modifier
            .size(size)
            .clip(shape)
            .background(
                if (onDark) Color.White.copy(alpha = 0.14f) else OceanSurfaceContainer,
            )
            .border(
                width = 1.dp,
                color = if (onDark) Color.White.copy(alpha = 0.22f) else OceanOutlineVariant,
                shape = shape,
            ),
        contentAlignment = Alignment.Center,
    ) {
        Image(
            painter = painterResource(
                if (onDark) R.drawable.tripwise_launcher_mark else R.drawable.tripwise_mark,
            ),
            contentDescription = null,
            modifier = Modifier.size(size * 0.62f),
        )
    }
}

@Composable
fun OceanHeroBackdrop(modifier: Modifier = Modifier) {
    Canvas(modifier = modifier.fillMaxSize()) {
        val width = size.width
        val height = size.height

        drawCircle(
            color = Color.White.copy(alpha = 0.055f),
            radius = width * 0.34f,
            center = Offset(width * 0.94f, -height * 0.08f),
        )
        drawCircle(
            color = OceanTertiaryFixed.copy(alpha = 0.05f),
            radius = width * 0.28f,
            center = Offset(width * 0.08f, height * 1.06f),
        )

        val firstWave = Path().apply {
            moveTo(-width * 0.10f, height * 0.78f)
            cubicTo(
                width * 0.18f, height * 0.68f,
                width * 0.38f, height * 0.88f,
                width * 0.62f, height * 0.77f,
            )
            cubicTo(
                width * 0.82f, height * 0.69f,
                width * 0.94f, height * 0.79f,
                width * 1.10f, height * 0.71f,
            )
        }
        drawPath(
            path = firstWave,
            color = Color.White.copy(alpha = 0.16f),
            style = Stroke(width = 1.2.dp.toPx()),
        )

        val secondWave = Path().apply {
            moveTo(-width * 0.10f, height * 0.90f)
            cubicTo(
                width * 0.22f, height * 0.81f,
                width * 0.44f, height * 0.98f,
                width * 0.68f, height * 0.88f,
            )
            cubicTo(
                width * 0.84f, height * 0.81f,
                width * 0.96f, height * 0.90f,
                width * 1.10f, height * 0.83f,
            )
        }
        drawPath(
            path = secondWave,
            color = Color.White.copy(alpha = 0.08f),
            style = Stroke(width = 1.dp.toPx()),
        )
    }
}
@Composable
fun AuthStepPill(
    text: String,
    onDark: Boolean = false,
    modifier: Modifier = Modifier,
) {
    Row(
        modifier = modifier
            .clip(CircleShape)
            .background(
                if (onDark) Color.White.copy(alpha = 0.14f) else OceanSecondaryFixed,
            )
            .padding(horizontal = 12.dp, vertical = 7.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Box(
            modifier = Modifier
                .size(6.dp)
                .clip(CircleShape)
                .background(if (onDark) OceanTertiaryFixed else OceanTertiary),
        )
        Spacer(Modifier.width(7.dp))
        Text(
            text = text,
            style = MaterialTheme.typography.labelMedium,
            fontWeight = FontWeight.Medium,
            color = if (onDark) Color.White else OceanTextPrimary,
            maxLines = 1,
        )
    }
}

@Composable
fun AuthPrimaryButton(
    text: String,
    loading: Boolean,
    enabled: Boolean,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    loadingText: String = text,
) {
    Button(
        onClick = onClick,
        enabled = enabled && !loading,
        shape = RoundedCornerShape(16.dp),
        colors = ButtonDefaults.buttonColors(
            containerColor = OceanPrimary,
            contentColor = Color.White,
            disabledContainerColor = OceanPrimary.copy(alpha = 0.44f),
            disabledContentColor = Color.White.copy(alpha = 0.80f),
        ),
        modifier = modifier.fillMaxWidth().height(56.dp),
    ) {
        if (loading) {
            CircularProgressIndicator(
                modifier = Modifier.size(20.dp),
                strokeWidth = 2.dp,
                color = Color.White,
            )
            Spacer(Modifier.width(10.dp))
            Text(text = loadingText, fontWeight = FontWeight.SemiBold, fontSize = 15.sp)
        } else {
            Text(text = text, fontWeight = FontWeight.SemiBold, fontSize = 15.sp)
            Spacer(Modifier.width(8.dp))
            Icon(
                imageVector = Icons.AutoMirrored.Filled.ArrowForward,
                contentDescription = null,
                modifier = Modifier.size(20.dp),
            )
        }
    }
}

@Composable
fun AuthField(
    label: String,
    value: String,
    onValueChange: (String) -> Unit,
    modifier: Modifier = Modifier,
    placeholder: String? = null,
    leadingIcon: ImageVector? = null,
    trailingContent: (@Composable () -> Unit)? = null,
    keyboardOptions: KeyboardOptions = KeyboardOptions.Default,
    visualTransformation: VisualTransformation = VisualTransformation.None,
    enabled: Boolean = true,
    readOnly: Boolean = false,
    supportingText: String? = null,
) {
    Column(modifier = modifier) {
        Text(
            text = label,
            style = MaterialTheme.typography.labelMedium,
            fontWeight = FontWeight.Medium,
            color = OceanTextPrimary,
        )
        Spacer(Modifier.height(6.dp))
        OutlinedTextField(
            value = value,
            onValueChange = onValueChange,
            enabled = enabled,
            readOnly = readOnly,
            singleLine = true,
            placeholder = placeholder?.let { hint ->
                { Text(text = hint, color = OceanTextMuted) }
            },
            leadingIcon = leadingIcon?.let { icon ->
                { Icon(imageVector = icon, contentDescription = null, tint = OceanTextMuted) }
            },
            trailingIcon = trailingContent,
            keyboardOptions = keyboardOptions,
            visualTransformation = visualTransformation,
            shape = RoundedCornerShape(16.dp),
            colors = OutlinedTextFieldDefaults.colors(
                focusedContainerColor = OceanSurfaceContainerLow,
                unfocusedContainerColor = OceanSurfaceContainerLow,
                disabledContainerColor = OceanSurfaceContainerLow.copy(alpha = 0.60f),
                focusedBorderColor = OceanPrimary,
                unfocusedBorderColor = Color.Transparent,
                disabledBorderColor = Color.Transparent,
                cursorColor = OceanPrimary,
                focusedTextColor = OceanTextPrimary,
                unfocusedTextColor = OceanTextPrimary,
                disabledTextColor = OceanTextMuted,
            ),
            modifier = Modifier.fillMaxWidth().heightIn(min = 56.dp),
        )
        if (!supportingText.isNullOrBlank()) {
            Spacer(Modifier.height(5.dp))
            Text(
                text = supportingText,
                style = MaterialTheme.typography.bodySmall,
                color = OceanTextMuted,
            )
        }
    }
}

@Composable
fun AuthInfoCard(
    icon: ImageVector,
    text: String,
    modifier: Modifier = Modifier,
) {
    Row(
        modifier = modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(16.dp))
            .background(OceanSurfaceContainerLow)
            .padding(14.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Icon(
            imageVector = icon,
            contentDescription = null,
            tint = OceanSecondary,
            modifier = Modifier.size(20.dp),
        )
        Spacer(Modifier.width(10.dp))
        Text(
            text = text,
            style = MaterialTheme.typography.bodySmall,
            color = OceanTextMuted,
        )
    }
}

@Composable
fun AuthDivider(modifier: Modifier = Modifier) {
    Row(
        modifier = modifier.fillMaxWidth(),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Box(
            modifier = Modifier.weight(1f).height(1.dp).background(OceanOutlineVariant),
        )
        Text(
            text = "ATAU",
            style = MaterialTheme.typography.labelSmall,
            color = OceanTextMuted,
            modifier = Modifier.padding(horizontal = 12.dp),
        )
        Box(
            modifier = Modifier.weight(1f).height(1.dp).background(OceanOutlineVariant),
        )
    }
}

@Composable
fun AuthGoogleButton(
    loading: Boolean,
    enabled: Boolean,
    onClick: () -> Unit,
    modifier: Modifier = Modifier,
    text: String = "Lanjutkan dengan Google",
) {
    androidx.compose.material3.OutlinedButton(
        onClick = onClick,
        enabled = enabled && !loading,
        shape = RoundedCornerShape(16.dp),
        border = androidx.compose.foundation.BorderStroke(1.dp, OceanOutlineVariant),
        colors = ButtonDefaults.outlinedButtonColors(contentColor = OceanTextPrimary),
        modifier = modifier.fillMaxWidth().height(56.dp),
    ) {
        Image(
            painter = painterResource(R.drawable.ic_google_g),
            contentDescription = null,
            modifier = Modifier.size(21.dp),
        )
        Spacer(Modifier.width(10.dp))
        Text(
            text = if (loading) "Menghubungkan Google..." else text,
            fontWeight = FontWeight.SemiBold,
        )
    }
}

@Composable
fun AuthVerifiedPill(modifier: Modifier = Modifier) {
    Row(
        modifier = modifier
            .clip(CircleShape)
            .background(OceanTertiaryFixed.copy(alpha = 0.36f))
            .padding(horizontal = 10.dp, vertical = 6.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Icon(
            imageVector = Icons.Filled.CheckCircle,
            contentDescription = null,
            tint = OceanTertiary,
            modifier = Modifier.size(14.dp),
        )
        Spacer(Modifier.width(5.dp))
        Text(
            text = "Terverifikasi",
            style = MaterialTheme.typography.labelSmall,
            color = OceanTertiary,
            fontWeight = FontWeight.SemiBold,
        )
    }
}