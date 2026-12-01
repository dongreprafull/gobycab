package com.gobycab.app.ui.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

// GoByCab brand palette: black + yellow, matching the reference mockups.
val GbcBlack = Color(0xFF000000)
val GbcBlack2 = Color(0xFF141414)
val GbcSurface = Color(0xFF1C1C1C)
val GbcYellow = Color(0xFFFFC107)
val GbcYellowDark = Color(0xFFE6AC00)
val GbcMuted = Color(0xFFA0A0A0)
val GbcGreen = Color(0xFF2ECC71)
val GbcRed = Color(0xFFE53935)
val GbcWhite = Color(0xFFFFFFFF)

private val GbcColorScheme = darkColorScheme(
    primary = GbcYellow,
    onPrimary = GbcBlack,
    secondary = GbcYellow,
    onSecondary = GbcBlack,
    background = GbcBlack,
    onBackground = GbcWhite,
    surface = GbcSurface,
    onSurface = GbcWhite,
    surfaceVariant = GbcBlack2,
    onSurfaceVariant = GbcMuted,
    error = GbcRed,
)

@Composable
fun GoByCabTheme(content: @Composable () -> Unit) {
    MaterialTheme(
        colorScheme = GbcColorScheme,
        typography = MaterialTheme.typography,
        content = content,
    )
}
