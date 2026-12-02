package com.cashflow.circle.ui.theme

import androidx.compose.material3.darkColorScheme
import androidx.compose.ui.graphics.Color

val Primary = Color(0xFF5EEAD4)
val PrimaryDark = Color(0xFF99F6E4)
val PrimaryLight = Color(0xFF123C3A)
val Secondary = Color(0xFFA3E635)
val Accent = Color(0xFF22D3EE)
val AccentLight = Color(0xFF0B3B44)
val Danger = Color(0xFFFB7185)
val Warning = Color(0xFFFBBF24)
val WarningLight = Color(0xFF3A2A08)
val Success = Color(0xFF34D399)
val SuccessLight = Color(0xFF052E1B)
val Info = Color(0xFF60A5FA)
val InfoLight = Color(0xFF0C1E3A)
val WhatsApp = Color(0xFF25D366)

val BgBody = Color(0xFF07111F)
val BgDark = Color(0xFF030A13)
val BgCard = Color(0xFF0F1C2E)
val BgSidebar = Color(0xFF0A1626)
val TextPrimary = Color(0xFFF1F5F9)
val TextSecondary = Color(0xFF94A3B8)
val TextMuted = Color(0xFF64748B)
val TextLight = Color(0xFFF8FAFC)
val TextInverse = Color(0xFF05201C)
val Border = Color(0xFF223247)
val BorderLight = Color(0xFF162333)

val DarkColorScheme = darkColorScheme(
    primary = Primary,
    onPrimary = TextInverse,
    primaryContainer = PrimaryLight,
    onPrimaryContainer = Primary,
    secondary = Secondary,
    onSecondary = TextInverse,
    secondaryContainer = Color(0xFF26350C),
    onSecondaryContainer = Secondary,
    tertiary = Accent,
    onTertiary = BgDark,
    background = BgBody,
    onBackground = TextPrimary,
    surface = BgCard,
    onSurface = TextPrimary,
    surfaceVariant = BorderLight,
    onSurfaceVariant = TextSecondary,
    surfaceContainer = BgSidebar,
    surfaceContainerHigh = Color(0xFF132238),
    surfaceContainerHighest = Color(0xFF182A42),
    error = Danger,
    onError = BgDark,
    outline = Border,
    outlineVariant = BorderLight
)
