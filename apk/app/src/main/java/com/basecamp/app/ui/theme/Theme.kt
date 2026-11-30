package com.basecamp.app.ui.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

private val LightColors = lightColorScheme(
    primary = OceanPrimary,
    onPrimary = OceanOnPrimary,
    primaryContainer = OceanSurfaceContainer,
    onPrimaryContainer = OceanTextPrimary,
    secondary = OceanSecondary,
    onSecondary = Color.White,
    secondaryContainer = OceanSecondaryFixed,
    onSecondaryContainer = OceanTextPrimary,
    tertiary = OceanTertiary,
    onTertiary = Color.White,
    tertiaryContainer = OceanTertiaryFixed,
    onTertiaryContainer = OceanOnTertiaryFixed,
    background = OceanSurface,
    onBackground = OceanTextPrimary,
    surface = OceanSurfaceContainerLowest,
    onSurface = OceanTextPrimary,
    surfaceVariant = OceanSurfaceContainerLow,
    onSurfaceVariant = OceanTextMuted,
    outline = OceanOutline,
    outlineVariant = OceanOutlineVariant,
    error = StatusDanger,
    onError = Color.White,
)

private val DarkColors = darkColorScheme(
    primary = OceanPrimaryContainer,
    onPrimary = Color.White,
    primaryContainer = OceanPrimary,
    onPrimaryContainer = Color.White,
    secondary = OceanSecondary,
    onSecondary = Color.White,
    background = Color(0xFF0F1B2A),
    onBackground = Color.White,
    surface = Color(0xFF192738),
    onSurface = Color.White,
    surfaceVariant = Color(0xFF22354A),
    onSurfaceVariant = Color(0xFFC0C7D4),
    outline = Color(0xFF707784),
)

@Composable
fun OpenTripTheme(
    darkTheme: Boolean = isSystemInDarkTheme(),
    content: @Composable () -> Unit,
) {
    MaterialTheme(
        colorScheme = if (darkTheme) DarkColors else LightColors,
        typography = BasecampTypography,
        content = content,
    )
}
