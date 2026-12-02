package com.gobycab.app.ui.theme

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

// GoByCab brand palette -- matches the approved UI mockup exactly: black + yellow
// top/bottom bars, light body background, white cards, dark text.
val GbcBlack = Color(0xFF111111)       // top bar / bottom nav bar
val GbcBlack2 = Color(0xFFE5E5E5)      // light hairline border on cards/fields
val GbcBg = Color(0xFFF5F5F5)          // screen/body background
val GbcSurface = Color(0xFFFFFFFF)     // card background (white)
val GbcYellow = Color(0xFFFFD400)
val GbcYellowDark = Color(0xFFE6AC00)
val GbcMuted = Color(0xFF777777)
val GbcTextDark = Color(0xFF141414)    // primary text on light background
val GbcGreen = Color(0xFF168044)
val GbcRed = Color(0xFFE53935)
val GbcWhite = Color(0xFFFFFFFF)

private val GbcColorScheme = lightColorScheme(
    primary = GbcYellow,
    onPrimary = GbcTextDark,
    secondary = GbcYellow,
    onSecondary = GbcTextDark,
    background = GbcBg,
    onBackground = GbcTextDark,
    surface = GbcSurface,
    onSurface = GbcTextDark,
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
