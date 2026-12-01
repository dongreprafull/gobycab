package com.gobycab.app.ui.nav

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.DirectionsCar
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.List
import androidx.compose.material.icons.filled.Person
import androidx.compose.material3.Icon
import androidx.compose.material3.NavigationBar
import androidx.compose.material3.NavigationBarItem
import androidx.compose.material3.NavigationBarItemDefaults
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.gobycab.app.data.Session
import com.gobycab.app.ui.screens.*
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
    const val SEARCH_RESULTS = "search_results?from={from}&to={to}&date={date}&ac={ac}"
    const val TRIP_DETAILS = "trip_details/{rideId}"
    const val BOOK_SEATS = "book_seats/{rideId}"
    const val BOOKING_CONFIRMED = "booking_confirmed/{bookingId}/{fare}"
    const val ADD_VEHICLE = "add_vehicle"
    const val REPORT_VEHICLE = "report_vehicle"
    const val ADD_TRIP = "add_trip"
    const val DUES = "dues"
    const val CHAT = "chat/{bookingId}"
}

@androidx.compose.foundation.layout.ExperimentalLayoutApi
@Composable
fun GoByCabNavHost(session: Session) {
    val navController = rememberNavController()

    NavHost(navController = navController, startDestination = Routes.SPLASH) {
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
            ),
        ) { entry ->
            SearchResultsScreen(
                session,
                from = entry.arguments?.getString("from") ?: "",
                to = entry.arguments?.getString("to") ?: "",
                date = entry.arguments?.getString("date") ?: "",
                acOnly = entry.arguments?.getBoolean("ac") ?: false,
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
        composable(Routes.DUES) {
            DuesScreen(session, onBack = { navController.popBackStack() })
        }
        composable(Routes.CHAT, arguments = listOf(navArgument("bookingId") { type = NavType.IntType })) { entry ->
            val bookingId = entry.arguments?.getInt("bookingId") ?: 0
            ChatScreen(session, bookingId, onBack = { navController.popBackStack() })
        }
    }
}

@Composable
private fun MainShell(session: Session, rootNav: NavHostController) {
    var tab by remember { mutableIntStateOf(0) }
    var bookingsRefreshKey by remember { mutableIntStateOf(0) }
    val name by session.userNameFlow.collectAsState(initial = null)

    Scaffold(
        containerColor = GbcBlack,
        bottomBar = {
            NavigationBar(containerColor = com.gobycab.app.ui.theme.GbcSurface) {
                val items = listOf("Home" to Icons.Filled.Home, "My Rides" to Icons.Filled.List, "Dashboard" to Icons.Filled.DirectionsCar, "Profile" to Icons.Filled.Person)
                items.forEachIndexed { index, (label, icon) ->
                    NavigationBarItem(
                        selected = tab == index,
                        onClick = { tab = index; if (index == 1) bookingsRefreshKey++ },
                        icon = { Icon(icon, contentDescription = label) },
                        label = { Text(label) },
                        colors = NavigationBarItemDefaults.colors(
                            selectedIconColor = GbcYellow, selectedTextColor = GbcYellow,
                            unselectedIconColor = GbcMuted, unselectedTextColor = GbcMuted,
                            indicatorColor = com.gobycab.app.ui.theme.GbcBlack2,
                        ),
                    )
                }
            }
        },
    ) { padding ->
        androidx.compose.foundation.layout.Box(modifier = Modifier.padding(padding).background(GbcBlack)) {
            when (tab) {
                0 -> HomeSearchScreen(session, name) { from, to, date, ac ->
                    val enc = { s: String -> java.net.URLEncoder.encode(s, "UTF-8") }
                    rootNav.navigate("search_results?from=${enc(from)}&to=${enc(to)}&date=${enc(date)}&ac=$ac")
                }
                1 -> MyBookingsScreen(session, bookingsRefreshKey, onOpenChat = { bookingId -> rootNav.navigate("chat/$bookingId") })
                2 -> OperatorDashboardScreen(session, onAddTrip = { rootNav.navigate("add_trip") })
                3 -> ProfileScreen(
                    session,
                    onLogout = { rootNav.navigate("login") { popUpTo(0) } },
                    onAddVehicle = { rootNav.navigate("add_vehicle") },
                    onReportVehicle = { rootNav.navigate("report_vehicle") },
                )
            }
        }
    }
}
