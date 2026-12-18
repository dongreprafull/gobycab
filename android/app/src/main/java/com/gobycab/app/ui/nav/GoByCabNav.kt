package com.gobycab.app.ui.nav

import kotlinx.coroutines.tasks.await
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AddCircle
import androidx.compose.material.icons.filled.ChatBubble
import androidx.compose.material.icons.filled.DirectionsCar
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.List
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.Search
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationBarItemDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.SpanStyle
import androidx.compose.ui.text.buildAnnotatedString
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.withStyle
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.gobycab.app.data.Session
import com.gobycab.app.ui.screens.*
import com.gobycab.app.ui.theme.GbcBg
import com.gobycab.app.ui.theme.GbcBlack
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcYellow

private object Routes {
    const val SPLASH = "splash"
    const val ONBOARDING = "onboarding"
    const val ROLE = "role"
    const val LOGIN = "login/{role}"
    const val COMPLETE_PROFILE = "complete_profile/{role}"
    const val MAIN = "main"
    const val SEARCH_RESULTS = "search_results?from={from}&to={to}&date={date}&ac={ac}&seats={seats}"
    const val TRIP_DETAILS = "trip_details/{rideId}"
    const val BOOK_SEATS = "book_seats/{rideId}"
    const val BOOKING_CONFIRMED = "booking_confirmed/{bookingId}/{fare}"
    const val ADD_VEHICLE = "add_vehicle"
    const val REPORT_VEHICLE = "report_vehicle"
    const val ADD_TRIP = "add_trip"
    const val EDIT_TRIP = "edit_trip/{rideId}"
    const val DUES = "dues"
    const val CHAT = "chat/{bookingId}"
    const val PROFILE = "profile"
    const val EDIT_PROFILE = "edit_profile"
    const val MANAGE_VEHICLES = "manage_vehicles"
    const val EDIT_VEHICLE = "edit_vehicle/{vehicleId}"
}

@androidx.compose.foundation.layout.ExperimentalLayoutApi
@Composable
fun GoByCabNavHost(session: Session) {
    val navController = rememberNavController()
    val backStack by navController.currentBackStackEntryAsState()
    val currentRoute = backStack?.destination?.route

    androidx.compose.foundation.layout.Column(modifier = Modifier.fillMaxSize()) {
        // Persistent brand strip -- matches the approved mockup, shown above every screen.
        AppBrandBar(onProfile = { if (currentRoute != Routes.PROFILE) navController.navigate(Routes.PROFILE) })
        NavHost(navController = navController, startDestination = Routes.SPLASH, modifier = Modifier.weight(1f)) {
        composable(Routes.SPLASH) {
            SplashScreen(session) { loggedIn ->
                val dest = if (loggedIn) Routes.MAIN else Routes.ONBOARDING
                navController.navigate(dest) { popUpTo(Routes.SPLASH) { inclusive = true } }
            }
        }
        composable(Routes.ONBOARDING) {
            OnboardingScreen(onNext = {
                navController.navigate(Routes.ROLE) { popUpTo(Routes.ONBOARDING) { inclusive = true } }
            })
        }
        composable(Routes.ROLE) {
            RoleScreen(
                onPassenger = { navController.navigate("login/passenger") },
                onOperator = { navController.navigate("login/operator") },
            )
        }
        composable(Routes.LOGIN, arguments = listOf(navArgument("role") { type = NavType.StringType; defaultValue = "passenger" })) { entry ->
            val role = entry.arguments?.getString("role") ?: "passenger"
            LoginScreen(session) { needsProfile ->
                val dest = if (needsProfile) "complete_profile/$role" else Routes.MAIN
                navController.navigate(dest) { popUpTo(Routes.SPLASH) { inclusive = true } }
            }
        }
        composable(Routes.COMPLETE_PROFILE, arguments = listOf(navArgument("role") { type = NavType.StringType; defaultValue = "passenger" })) { entry ->
            val role = entry.arguments?.getString("role") ?: "passenger"
            CompleteProfileScreen(session) {
                // New operators land on the home tab with vehicle registration pushed on top,
                // so the back button still has somewhere sensible to go; passengers just land on it.
                navController.navigate(Routes.MAIN) { popUpTo(Routes.SPLASH) { inclusive = true } }
                if (role == "operator") navController.navigate(Routes.ADD_VEHICLE)
            }
        }
        composable(Routes.MAIN) {
            MainShell(session, navController)
        }
        composable(
            Routes.SEARCH_RESULTS,
            arguments = listOf(
                navArgument("from") { type = NavType.StringType; defaultValue = "" },
                navArgument("to") { type = NavType.StringType; defaultValue = "" },
                navArgument("date") { type = NavType.StringType; defaultValue = "" },
                navArgument("ac") { type = NavType.BoolType; defaultValue = false },
                navArgument("seats") { type = NavType.IntType; defaultValue = 1 },
            ),
        ) { entry ->
            SearchResultsScreen(
                session,
                from = entry.arguments?.getString("from") ?: "",
                to = entry.arguments?.getString("to") ?: "",
                date = entry.arguments?.getString("date") ?: "",
                acOnly = entry.arguments?.getBoolean("ac") ?: false,
                seats = entry.arguments?.getInt("seats") ?: 1,
                onBack = { navController.popBackStack() },
                onOpenRide = { id -> navController.navigate("trip_details/$id") },
            )
        }
        composable(Routes.TRIP_DETAILS, arguments = listOf(navArgument("rideId") { type = NavType.IntType })) { entry ->
            val rideId = entry.arguments?.getInt("rideId") ?: 0
            TripDetailsScreen(session, rideId, onBack = { navController.popBackStack() }, onBookSeats = { navController.navigate("book_seats/$rideId") })
        }
        composable(Routes.BOOK_SEATS, arguments = listOf(navArgument("rideId") { type = NavType.IntType })) { entry ->
            val rideId = entry.arguments?.getInt("rideId") ?: 0
            BookSeatsScreen(session, rideId, onBack = { navController.popBackStack() }, onBooked = { bookingId, fare ->
                navController.navigate("booking_confirmed/$bookingId/$fare") { popUpTo(Routes.MAIN) }
            })
        }
        composable(
            Routes.BOOKING_CONFIRMED,
            arguments = listOf(navArgument("bookingId") { type = NavType.IntType }, navArgument("fare") { type = NavType.StringType }),
        ) { entry ->
            val bookingId = entry.arguments?.getInt("bookingId") ?: 0
            val fare = entry.arguments?.getString("fare")?.toDoubleOrNull() ?: 0.0
            BookingConfirmedScreen(bookingId, fare, onDone = {
                navController.navigate(Routes.MAIN) { popUpTo(Routes.MAIN) { inclusive = true } }
            })
        }
        composable(Routes.ADD_VEHICLE) {
            AddVehicleScreen(session, onBack = { navController.popBackStack() }, onDone = { navController.popBackStack() })
        }
        composable(Routes.REPORT_VEHICLE) {
            ReportVehicleScreen(session, onBack = { navController.popBackStack() }, onDone = { navController.popBackStack() })
        }
        composable(Routes.ADD_TRIP) {
            AddTripScreen(
                session,
                onBack = { navController.popBackStack() },
                onPosted = { navController.popBackStack() },
                onNeedsVehicle = { navController.navigate(Routes.ADD_VEHICLE) },
            )
        }
        composable(Routes.EDIT_TRIP, arguments = listOf(navArgument("rideId") { type = NavType.IntType })) { entry ->
            val rideId = entry.arguments?.getInt("rideId") ?: 0
            EditTripScreen(
                session,
                rideId = rideId,
                onBack = { navController.popBackStack() },
                onSaved = { navController.popBackStack() },
            )
        }
        composable(Routes.DUES) {
            DuesScreen(session, onBack = { navController.popBackStack() })
        }
        composable(Routes.CHAT, arguments = listOf(navArgument("bookingId") { type = NavType.IntType })) { entry ->
            val bookingId = entry.arguments?.getInt("bookingId") ?: 0
            ChatScreen(session, bookingId, onBack = { navController.popBackStack() })
        }
        composable(Routes.PROFILE) {
            ProfileScreen(
                session,
                onBack = { navController.popBackStack() },
                onLogout = { navController.navigate(Routes.SPLASH) { popUpTo(0) } },
                onEditProfile = { navController.navigate(Routes.EDIT_PROFILE) },
                onManageVehicles = { navController.navigate(Routes.MANAGE_VEHICLES) },
                onReportVehicle = { navController.navigate(Routes.REPORT_VEHICLE) },
            )
        }
        composable(Routes.EDIT_PROFILE) {
            EditProfileScreen(
                session,
                onBack = { navController.popBackStack() },
                onSaved = { navController.popBackStack() },
            )
        }
        composable(Routes.MANAGE_VEHICLES) {
            ManageVehiclesScreen(
                session,
                onBack = { navController.popBackStack() },
                onAddVehicle = { navController.navigate(Routes.ADD_VEHICLE) },
                onEditVehicle = { vehicleId -> navController.navigate("edit_vehicle/$vehicleId") },
            )
        }
        composable(Routes.EDIT_VEHICLE, arguments = listOf(navArgument("vehicleId") { type = NavType.IntType })) { entry ->
            val vehicleId = entry.arguments?.getInt("vehicleId") ?: 0
            EditVehicleScreen(
                session,
                vehicleId = vehicleId,
                onBack = { navController.popBackStack() },
                onSaved = { navController.popBackStack() },
                onDeleted = { navController.popBackStack() },
            )
        }
        }
    }
}

/** Persistent black brand strip shown above every screen, matching the approved UI mockup. */
@Composable
private fun AppBrandBar(onProfile: () -> Unit) {
    androidx.compose.foundation.layout.Box(modifier = Modifier.fillMaxWidth().background(GbcBlack)) {
        androidx.compose.foundation.layout.Column(
            modifier = Modifier.fillMaxWidth().statusBarsPadding().padding(start = 20.dp, end = 20.dp, top = 10.dp, bottom = 8.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
        ) {
            androidx.compose.foundation.layout.Row(verticalAlignment = Alignment.CenterVertically) {
                Image(
                    painter = painterResource(com.gobycab.app.R.drawable.logo_gobycab),
                    contentDescription = "GoByCab",
                    modifier = Modifier.size(32.dp).clip(RoundedCornerShape(8.dp)),
                )
                androidx.compose.foundation.layout.Spacer(Modifier.width(9.dp))
                Text(buildAnnotatedString {
                    withStyle(SpanStyle(color = Color.White)) { append("GoBy") }
                    withStyle(SpanStyle(color = GbcYellow)) { append("Cab") }
                }, fontSize = 22.sp, fontWeight = FontWeight.Black)
            }
            Text("TRAVEL TOGETHER • SAVE MORE", color = Color(0xFFDDDDDD), fontSize = 9.sp, letterSpacing = 2.sp, modifier = Modifier.padding(top = 3.dp))
        }
        IconButton(onClick = onProfile, modifier = Modifier.align(Alignment.CenterEnd).statusBarsPadding()) {
            Icon(Icons.Filled.Person, contentDescription = "Profile", tint = Color.White)
        }
    }
}

@Composable
private fun MainShell(session: Session, rootNav: NavHostController) {
    // Tabs mirror BlaBlaCar's bottom bar: Search | Publish | Your Rides | Inbox | Profile.
    // "Publish" is an action, not a persistent tab -- tapping it pushes the post-a-ride flow
    // on top of the stack rather than switching the content area, same as the reference app.
    var tab by remember { mutableIntStateOf(0) }
    var bookingsRefreshKey by remember { mutableIntStateOf(0) }
    var unreadChatCount by remember { mutableIntStateOf(0) }
    val name by session.userNameFlow.collectAsState(initial = null)
    val context = androidx.compose.ui.platform.LocalContext.current

    // There's no push server (Firebase) wired up yet, so this is the stand-in: while the app
    // process is alive we poll chat + bookings every 20s and fire a local notification (with
    // sound + vibration) for anything that changed since the last poll.
    val notifPermission = androidx.activity.compose.rememberLauncherForActivityResult(
        androidx.activity.result.contract.ActivityResultContracts.RequestPermission(),
    ) {}
    LaunchedEffect(Unit) {
        if (android.os.Build.VERSION.SDK_INT >= 33) {
            notifPermission.launch(android.Manifest.permission.POST_NOTIFICATIONS)
        }
        com.gobycab.app.notify.GbcNotifications.ensureChannel(context)
        val api = com.gobycab.app.data.ApiClient.get(context, session)

        // Register this device's FCM token with our backend (once per token) so the server
        // can push chat/booking notifications even when the app isn't running. Safe to run
        // every app start: it's a no-op once the current token is already registered.
        runCatching {
            val fcmToken = com.google.firebase.messaging.FirebaseMessaging.getInstance().token.await()
            if (session.lastRegisteredFcmToken() != fcmToken) {
                com.gobycab.app.data.safeApiCall {
                    api.registerPushToken(com.gobycab.app.data.RegisterPushTokenRequest(fcmToken, "android"))
                }.onSuccess { session.rememberRegisteredFcmToken(fcmToken) }
            }
        }
        while (true) {
            runCatching {
                com.gobycab.app.data.safeApiCall { api.chatInbox() }.onSuccess { resp ->
                    unreadChatCount = resp.total_unread
                    // Skip threads whose latest activity is our own message/action -- otherwise
                    // sending a message beeps the sender too, since their own inbox also shows
                    // a new last_at for that thread.
                    session.diffAndRememberChat(resp.threads).filter { !it.from_me }.forEach { t ->
                        com.gobycab.app.notify.GbcNotifications.show(
                            context,
                            t.other_name,
                            t.last_message ?: "${t.from_city} → ${t.to_city}",
                        )
                    }
                }
                com.gobycab.app.data.safeApiCall { api.myBookings() }.onSuccess { resp ->
                    val passenger = resp.as_passenger.map { it.id to it.status }
                    val driver = resp.as_driver.flatMap { ride -> ride.bookings.map { it.id to it.status } }
                    val labels = (resp.as_passenger.associate { it.id to "${it.from_city} → ${it.to_city}" }) +
                        resp.as_driver.flatMap { ride -> ride.bookings.map { it.id to "${ride.from_city} → ${ride.to_city}" } }.toMap()
                    session.diffAndRememberBookingStatus(passenger + driver).forEach { (id, status) ->
                        com.gobycab.app.notify.GbcNotifications.show(
                            context,
                            "Booking update",
                            "${labels[id] ?: "Your ride"}: $status",
                        )
                    }
                }
            }
            kotlinx.coroutines.delay(20_000)
        }
    }

    Scaffold(
        containerColor = GbcBg,
        bottomBar = {
            // Matches the approved UI mockup's footer exactly: Home | My Bookings | Chats | Operator Dashboard.
            NavigationBar(containerColor = GbcBlack) {
                val items = listOf(
                    "Home" to Icons.Filled.Search,
                    "My Bookings" to Icons.Filled.DirectionsCar,
                    "Chats" to Icons.Filled.ChatBubble,
                    "Operator Dashboard" to Icons.Filled.List,
                )
                items.forEachIndexed { index, (label, icon) ->
                    NavigationBarItem(
                        selected = tab == index,
                        onClick = {
                            tab = index
                            if (index == 1) bookingsRefreshKey++
                        },
                        icon = {
                            if (index == 2 && unreadChatCount > 0) {
                                androidx.compose.material3.BadgedBox(badge = {
                                    androidx.compose.material3.Badge(containerColor = Color(0xFFE63946)) {
                                        Text(if (unreadChatCount > 99) "99+" else unreadChatCount.toString())
                                    }
                                }) { Icon(icon, contentDescription = label) }
                            } else {
                                Icon(icon, contentDescription = label)
                            }
                        },
                        label = { Text(label, fontSize = 10.sp) },
                        colors = NavigationBarItemDefaults.colors(
                            selectedIconColor = GbcYellow, selectedTextColor = GbcYellow,
                            unselectedIconColor = Color.White, unselectedTextColor = Color.White,
                            indicatorColor = Color(0xFF2A2A2A),
                        ),
                    )
                }
            }
        },
    ) { padding ->
        androidx.compose.foundation.layout.Box(modifier = Modifier.padding(padding).background(GbcBg)) {
            when (tab) {
                0 -> HomeSearchScreen(
                    session,
                    name,
                    onMyBookings = { tab = 1; bookingsRefreshKey++ },
                    onReportVehicle = { rootNav.navigate(Routes.REPORT_VEHICLE) },
                    onSearch = { from, to, date, ac, seats ->
                        val enc = { s: String -> java.net.URLEncoder.encode(s, "UTF-8") }
                        rootNav.navigate("search_results?from=${enc(from)}&to=${enc(to)}&date=${enc(date)}&ac=$ac&seats=$seats")
                    },
                )
                1 -> MyBookingsScreen(session, bookingsRefreshKey, onOpenChat = { bookingId -> rootNav.navigate("chat/$bookingId") })
                2 -> InboxScreen(session, onOpenChat = { bookingId -> rootNav.navigate("chat/$bookingId") })
                3 -> OperatorDashboardScreen(
                    session,
                    onAddTrip = { rootNav.navigate(Routes.ADD_TRIP) },
                    onEditTrip = { rideId -> rootNav.navigate("edit_trip/$rideId") },
                )
            }
        }
    }
}

