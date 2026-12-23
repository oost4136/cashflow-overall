package com.cashflow.circle.ui.navigation

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.AccountBalanceWallet
import androidx.compose.material.icons.filled.Groups
import androidx.compose.material.icons.automirrored.filled.HelpOutline
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Notifications
import androidx.compose.material3.Badge
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationBarItemDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.navigation.NavHostController
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.navigation
import androidx.navigation.compose.rememberNavController
import com.cashflow.circle.data.repository.AuthState
import com.cashflow.circle.ui.auth.AuthViewModel
import com.cashflow.circle.ui.auth.LoginScreen
import com.cashflow.circle.ui.auth.TwoFactorScreen
import com.cashflow.circle.ui.biometric.BiometricLockScreen
import com.cashflow.circle.ui.biometric.BiometricLockViewModel
import com.cashflow.circle.ui.biometric.LocalBiometricAuthenticator
import com.cashflow.circle.ui.circles.CircleDetailScreen
import com.cashflow.circle.ui.circles.CircleDetailViewModel
import com.cashflow.circle.ui.circles.CirclesScreen
import com.cashflow.circle.ui.circles.CirclesViewModel
import com.cashflow.circle.ui.home.HomeScreen
import com.cashflow.circle.ui.home.HomeViewModel
import com.cashflow.circle.ui.notifications.NotificationsScreen
import com.cashflow.circle.ui.notifications.NotificationsViewModel
import com.cashflow.circle.ui.profile.ProfileScreen
import com.cashflow.circle.ui.profile.ProfileViewModel
import com.cashflow.circle.ui.support.SupportScreen
import com.cashflow.circle.ui.support.SupportViewModel
import com.cashflow.circle.ui.wallet.WalletScreen
import com.cashflow.circle.ui.wallet.WalletViewModel
import com.cashflow.circle.ui.theme.BgBody
import com.cashflow.circle.ui.theme.BgCard
import com.cashflow.circle.ui.theme.BgSidebar
import com.cashflow.circle.ui.theme.PrimaryDark
import com.cashflow.circle.ui.theme.PrimaryLight
import com.cashflow.circle.ui.theme.Secondary
import com.cashflow.circle.ui.theme.TextInverse
import com.cashflow.circle.ui.theme.TextMuted
import com.cashflow.circle.ui.theme.TextSecondary
import com.cashflow.circle.ui.theme.WhatsApp

private const val AUTH_GRAPH = "auth"
private const val LOGIN = "login"
private const val TWO_FACTOR = "two_factor"
private const val HOME = "home"
private const val WALLET = "wallet"
private const val CIRCLES = "circles"
private const val SUPPORT = "support"
private const val NOTIFICATIONS = "notifications"
private const val PROFILE = "profile"
private const val CIRCLE_DETAIL = "circle/{circleId}"

private data class BottomItem(
    val route: String,
    val label: String,
    val icon: ImageVector
)

private val BOTTOM_ITEMS = listOf(
    BottomItem(HOME, "My Ajo", Icons.Filled.Home),
    BottomItem(WALLET, "Wallet", Icons.Filled.AccountBalanceWallet),
    BottomItem(CIRCLES, "Join Ajo", Icons.Filled.Groups),
    BottomItem(SUPPORT, "Help", Icons.AutoMirrored.Filled.HelpOutline)
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AppNavigation(
    notificationTarget: String? = null,
    onNotificationHandled: () -> Unit = {}
) {
    val authViewModel: AuthViewModel = hiltViewModel()
    val state by authViewModel.authState.collectAsState()
    val lockViewModel: BiometricLockViewModel = hiltViewModel()
    val isLocked by lockViewModel.isLocked.collectAsState()
    val authenticator = LocalBiometricAuthenticator.current

    when (state) {
        AuthState.Loading -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
            CircularProgressIndicator()
        }

        else -> {
            val navController = rememberNavController()
            val backStackEntry by navController.currentBackStackEntryAsState()
            val route = backStackEntry?.destination?.route
            val signedIn = state is AuthState.SignedIn
            val shellViewModel: ShellViewModel = hiltViewModel()
            val unreadCount by shellViewModel.unreadCount.collectAsState()
            val user = (state as? AuthState.SignedIn)?.user
            val firstName = user?.name?.trim()?.substringBefore(' ')?.ifBlank { "there" } ?: "there"
            val avatarInitial = user?.name?.trim()?.firstOrNull()?.uppercaseChar()?.toString() ?: "A"

            Scaffold(
                containerColor = BgBody,
                topBar = {
                    if (signedIn) {
                        TopAppBar(
                            title = {
                                Text(
                                    text = "Hi, $firstName",
                                    style = MaterialTheme.typography.titleMedium,
                                    fontWeight = FontWeight.SemiBold
                                )
                            },
                            navigationIcon = {
                                if (route != null && route !in BOTTOM_ITEMS.map { it.route }) {
                                    IconButton(onClick = { navController.popBackStack() }) {
                                        Icon(
                                            Icons.AutoMirrored.Filled.ArrowBack,
                                            contentDescription = "Back"
                                        )
                                    }
                                }
                            },
                            actions = {
                                Button(
                                    onClick = {
                                        navController.navigate(WALLET) {
                                            popUpTo(HOME) { inclusive = false }
                                            launchSingleTop = true
                                        }
                                    },
                                    colors = ButtonDefaults.buttonColors(
                                        containerColor = Secondary,
                                        contentColor = TextInverse
                                    ),
                                    contentPadding = PaddingValues(horizontal = 12.dp, vertical = 4.dp)
                                ) {
                                    Text("Add Money", style = MaterialTheme.typography.labelMedium)
                                }
                                IconButton(onClick = { navController.navigate(PROFILE) }) {
                                    Surface(
                                        shape = CircleShape,
                                        color = PrimaryLight,
                                        modifier = Modifier.size(30.dp)
                                    ) {
                                        Box(contentAlignment = Alignment.Center) {
                                            Text(
                                                text = avatarInitial,
                                                color = PrimaryDark,
                                                fontWeight = FontWeight.Bold,
                                                style = MaterialTheme.typography.labelMedium
                                            )
                                        }
                                    }
                                }
                                IconButton(onClick = { navController.navigate(NOTIFICATIONS) }) {
                                    Box {
                                        Icon(
                                            Icons.Filled.Notifications,
                                            contentDescription = "Notifications",
                                            tint = if (route == NOTIFICATIONS) Secondary
                                            else MaterialTheme.colorScheme.onSurface
                                        )
                                        if (unreadCount > 0 && route != NOTIFICATIONS) {
                                            Badge(modifier = Modifier.align(Alignment.TopEnd)) {
                                                Text(if (unreadCount > 9) "9+" else unreadCount.toString())
                                            }
                                        }
                                    }
                                }
                            },
                            colors = TopAppBarDefaults.topAppBarColors(
                                containerColor = BgCard,
                                titleContentColor = MaterialTheme.colorScheme.onSurface,
                                actionIconContentColor = MaterialTheme.colorScheme.onSurface
                            )
                        )
                    }
                },
                bottomBar = {
                    if (signedIn) {
                        NavigationBar(containerColor = BgSidebar, tonalElevation = 0.dp) {
                            BOTTOM_ITEMS.forEach { item ->
                                val itemColor = if (item.route == SUPPORT) WhatsApp
                                else MaterialTheme.colorScheme.primary
                                NavigationBarItem(
                                    selected = route == item.route,
                                    onClick = {
                                        if (route != item.route) {
                                            navController.navigate(item.route) {
                                                popUpTo(HOME) { inclusive = false }
                                                launchSingleTop = true
                                            }
                                        }
                                    },
                                    icon = { Icon(item.icon, contentDescription = item.label) },
                                    label = { Text(item.label) },
                                    alwaysShowLabel = true,
                                    colors = NavigationBarItemDefaults.colors(
                                        selectedIconColor = itemColor,
                                        selectedTextColor = itemColor,
                                        unselectedIconColor = TextMuted,
                                        unselectedTextColor = TextSecondary,
                                        indicatorColor = PrimaryLight
                                    )
                                )
                            }
                        }
                    }
                }
            ) { padding ->
                Box(Modifier.fillMaxSize()) {
                    NavHost(
                        navController = navController,
                        startDestination = if (signedIn) HOME else AUTH_GRAPH,
                        modifier = Modifier.padding(padding)
                    ) {
                        navigation(startDestination = LOGIN, route = AUTH_GRAPH) {
                            composable(LOGIN) { LoginScreen(viewModel = authViewModel) }
                            composable(TWO_FACTOR) { TwoFactorScreen(viewModel = authViewModel) }
                        }
                        composable(HOME) {
                            val homeViewModel: HomeViewModel = hiltViewModel()
                            HomeScreen(
                                viewModel = homeViewModel,
                                onOpenCircles = { navController.navigate(CIRCLES) },
                                onOpenProfile = { navController.navigate(PROFILE) },
                                onOpenWallet = {
                                    navController.navigate(WALLET) {
                                        popUpTo(HOME) { inclusive = false }
                                        launchSingleTop = true
                                    }
                                }
                            )
                        }
                        composable(WALLET) {
                            val walletViewModel: WalletViewModel = hiltViewModel()
                            WalletScreen(viewModel = walletViewModel)
                        }
                        composable(CIRCLES) {
                            val circlesViewModel: CirclesViewModel = hiltViewModel()
                            CirclesScreen(
                                viewModel = circlesViewModel,
                                onOpenCircle = { navController.navigate("circle/$it") }
                            )
                        }
                        composable(SUPPORT) {
                            val supportViewModel: SupportViewModel = hiltViewModel()
                            SupportScreen(viewModel = supportViewModel)
                        }
                        composable(NOTIFICATIONS) {
                            val notificationsViewModel: NotificationsViewModel = hiltViewModel()
                            NotificationsScreen(viewModel = notificationsViewModel)
                        }
                        composable(PROFILE) {
                            val profileViewModel: ProfileViewModel = hiltViewModel()
                            ProfileScreen(viewModel = profileViewModel)
                        }
                        composable(CIRCLE_DETAIL) {
                            val circleDetailViewModel: CircleDetailViewModel = hiltViewModel()
                            CircleDetailScreen(
                                viewModel = circleDetailViewModel,
                                onOpenSupport = { navController.navigate(SUPPORT) }
                            )
                        }
                    }
                    if (isLocked && signedIn) {
                        BiometricLockScreen(
                            authenticator = authenticator,
                            onUnlocked = lockViewModel::unlock,
                            modifier = Modifier.fillMaxSize()
                        )
                    }
                }
            }
            HandleNotificationTarget(
                target = notificationTarget,
                signedIn = signedIn,
                navController = navController,
                onHandled = onNotificationHandled
            )
            SyncAuthDestination(navController, state)
        }
    }
}

private fun titleFor(route: String?): String = when {
    route == HOME -> "My Ajo"
    route == WALLET -> "My Wallet"
    route == CIRCLES -> "Join Ajo"
    route == SUPPORT -> "Help & Support"
    route == NOTIFICATIONS -> "Notifications"
    route == PROFILE -> "Profile & settings"
    route?.startsWith("circle/") == true -> "Circle details"
    else -> "CashFlow Circle"
}

@Composable
private fun HandleNotificationTarget(
    target: String?,
    signedIn: Boolean,
    navController: NavHostController,
    onHandled: () -> Unit
) {
    LaunchedEffect(target, signedIn) {
        if (target == null) return@LaunchedEffect
        if (!signedIn) return@LaunchedEffect
        val destination = notificationDestination(target)
        if (destination != null) {
            navController.navigate(destination) {
                popUpTo(HOME) { inclusive = false }
                launchSingleTop = true
            }
        }
        onHandled()
    }
}

private fun notificationDestination(target: String): String? {
    val normalized = target.trim().lowercase()
    if (normalized.isBlank()) return null
    val path = normalized.substringBefore('?').substringBefore('#')
    val circleId = path
        .removePrefix("/circles/")
        .takeIf { path.startsWith("/circles/") }
        ?.substringBefore('/')
        ?.toIntOrNull()
        ?: path.removePrefix("/circle/")
            .takeIf { path.startsWith("/circle/") }
            ?.substringBefore('/')
            ?.toIntOrNull()
    return when {
        circleId != null && circleId > 0 -> "circle/$circleId"
        path == "/wallet" || path.startsWith("/wallet/") -> WALLET
        path == "/circles" -> CIRCLES
        path == "/notifications" || path.startsWith("/notifications/") -> NOTIFICATIONS
        path == "/profile" || path.startsWith("/profile/") -> PROFILE
        path == "/support" || path.startsWith("/support/") -> SUPPORT
        path == "/dashboard" || path == "/" -> HOME
        else -> null
    }
}

@Composable
private fun SyncAuthDestination(
    navController: NavHostController,
    state: AuthState,
    pendingNotificationTarget: String? = null
) {
    LaunchedEffect(state, pendingNotificationTarget) {
        val current = navController.currentDestination?.route
        when (state) {
            is AuthState.SignedIn -> {
                val targetDestination = pendingNotificationTarget?.let { notificationDestination(it) }
                if (current == LOGIN || current == TWO_FACTOR || current == null) {
                    navController.navigate(targetDestination ?: HOME) {
                        popUpTo(AUTH_GRAPH) { inclusive = true }
                        launchSingleTop = true
                    }
                }
            }

            is AuthState.TwoFactorRequired -> {
                if (current != TWO_FACTOR) navController.navigate(TWO_FACTOR)
            }

            AuthState.SignedOut -> {
                if (current != LOGIN) {
                    navController.navigate(LOGIN) {
                        popUpTo(HOME) { inclusive = true }
                        launchSingleTop = true
                    }
                }
            }

            AuthState.Loading -> Unit
        }
    }
}
