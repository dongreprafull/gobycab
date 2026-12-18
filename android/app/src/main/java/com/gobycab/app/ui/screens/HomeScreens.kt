package com.gobycab.app.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.verticalScroll
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.windowInsetsPadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.History
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.Remove
import androidx.compose.material.icons.filled.SwapVert
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.gobycab.app.data.ApiClient
import com.gobycab.app.data.CreateBookingRequest
import com.gobycab.app.data.Ride
import com.gobycab.app.data.Session
import com.gobycab.app.data.safeApiCall
import com.gobycab.app.ui.components.AcBadge
import com.gobycab.app.ui.components.EmptyState
import com.gobycab.app.ui.components.PrimaryButton
import com.gobycab.app.ui.components.SeatChip
import com.gobycab.app.ui.components.SuccessTick
import com.gobycab.app.ui.theme.GbcBg
import com.gobycab.app.ui.theme.GbcBlack
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcSurface
import com.gobycab.app.ui.theme.GbcTextDark
import com.gobycab.app.ui.theme.GbcYellow
import kotlinx.coroutines.launch

@Composable
fun HomeSearchScreen(
    session: Session,
    userName: String?,
    onMyBookings: () -> Unit = {},
    onReportVehicle: () -> Unit = {},
    onSearch: (from: String, to: String, date: String, acOnly: Boolean, seats: Int) -> Unit,
) {
    var from by remember { mutableStateOf("") }
    var to by remember { mutableStateOf("") }
    var date by remember { mutableStateOf("") }
    var acOnly by remember { mutableStateOf(false) }
    var seats by remember { mutableStateOf(1) }
    var fromPoint by remember { mutableStateOf<org.osmdroid.util.GeoPoint?>(null) }
    var toPoint by remember { mutableStateOf<org.osmdroid.util.GeoPoint?>(null) }
    var locationError by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()
    val history by session.searchHistoryFlow.collectAsState(initial = emptyList())

    fun runSearch(f: String, t: String) {
        scope.launch { session.addSearchHistory(f, t) }
        onSearch(f, t, date, acOnly, seats)
    }

    // Best-effort live map preview -- debounced so we don't hit Nominatim on every keystroke.
    LaunchedEffect(from) {
        kotlinx.coroutines.delay(600)
        fromPoint = com.gobycab.app.ui.components.geocodeCity(from)
    }
    LaunchedEffect(to) {
        kotlinx.coroutines.delay(600)
        toPoint = com.gobycab.app.ui.components.geocodeCity(to)
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        // Greeting stays fixed above the scroll area so it never gets clipped by
        // overscroll/fling while the list below it scrolls.
        Column(modifier = Modifier.fillMaxWidth().background(GbcBg).padding(start = 20.dp, end = 20.dp, top = 4.dp)) {
            Text("Hello${if (!userName.isNullOrBlank()) ", $userName" else ""} 👋", color = GbcTextDark, fontSize = 20.sp, fontWeight = FontWeight.Bold)
            Text("Travel together. Spend smarter.", color = GbcMuted, fontSize = 14.sp, modifier = Modifier.padding(top = 2.dp, bottom = 10.dp))
        }
        Column(modifier = Modifier.fillMaxWidth().weight(1f).verticalScroll(rememberScrollState()).padding(start = 20.dp, end = 20.dp, top = 8.dp)) {
            // Elevated search card -- the focal point of the screen, styled after the
            // reference carpooling app's search card but kept in our yellow/black theme.
            Card(
                shape = RoundedCornerShape(22.dp),
                colors = CardDefaults.cardColors(containerColor = GbcSurface),
                elevation = CardDefaults.cardElevation(defaultElevation = 10.dp),
                modifier = Modifier.fillMaxWidth(),
            ) {
                Column(Modifier.padding(top = 18.dp, start = 18.dp, end = 18.dp, bottom = 4.dp)) {
                    Box {
                        Column {
                            PlaceRow(label = "FROM", value = from, placeholder = "City or place", onChange = { from = it })
                            Spacer(Modifier.height(2.dp))
                            androidx.compose.material3.HorizontalDivider(color = GbcMuted.copy(alpha = 0.18f))
                            Spacer(Modifier.height(2.dp))
                            PlaceRow(label = "TO", value = to, placeholder = "City or place", onChange = { to = it })
                        }
                        IconButton(
                            onClick = { val t = from; from = to; to = t },
                            modifier = Modifier
                                .align(Alignment.CenterEnd)
                                .background(GbcYellow, CircleShape)
                                .size(36.dp),
                        ) {
                            Icon(Icons.Filled.SwapVert, contentDescription = "Swap from/to", tint = GbcBlack)
                        }
                    }
                    com.gobycab.app.ui.components.UseCurrentLocationButton(
                        onResolved = { city, point -> from = city; fromPoint = point; locationError = null },
                        onError = { locationError = it },
                    )
                    if (locationError != null) {
                        Text(locationError ?: "", color = MaterialTheme.colorScheme.error, fontSize = 12.sp)
                    }

                    androidx.compose.material3.HorizontalDivider(color = GbcMuted.copy(alpha = 0.18f))
                    Row(modifier = Modifier.fillMaxWidth()) {
                        Box(Modifier.weight(1f).padding(vertical = 4.dp)) {
                            com.gobycab.app.ui.components.DateField("Travel Date", date) { date = it }
                        }
                    }
                    androidx.compose.material3.HorizontalDivider(color = GbcMuted.copy(alpha = 0.18f))

                    Row(
                        modifier = Modifier.fillMaxWidth().padding(vertical = 10.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically,
                    ) {
                        Column {
                            Text("SEATS", color = GbcMuted, fontSize = 11.sp, fontWeight = FontWeight.Bold)
                            Text("How many passengers?", color = GbcMuted, fontSize = 12.sp)
                        }
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            SeatStepperButton(icon = Icons.Filled.Remove, enabled = seats > 1) { seats-- }
                            Text("$seats", color = GbcTextDark, fontSize = 17.sp, fontWeight = FontWeight.Bold, modifier = Modifier.padding(horizontal = 14.dp))
                            SeatStepperButton(icon = Icons.Filled.Add, enabled = seats < 6) { seats++ }
                        }
                    }
                    androidx.compose.material3.HorizontalDivider(color = GbcMuted.copy(alpha = 0.18f))

                    Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.padding(vertical = 6.dp)) {
                        androidx.compose.material3.Checkbox(
                            checked = acOnly, onCheckedChange = { acOnly = it },
                            colors = androidx.compose.material3.CheckboxDefaults.colors(checkedColor = GbcYellow, checkmarkColor = GbcBlack),
                        )
                        Text("AC only", color = GbcTextDark)
                    }

                    if (fromPoint != null || toPoint != null) {
                        Spacer(Modifier.height(6.dp))
                        com.gobycab.app.ui.components.RouteMap(fromPoint, toPoint, from, to)
                        Spacer(Modifier.height(10.dp))
                    }

                    PrimaryButton("Search Cabs", modifier = Modifier.padding(top = 6.dp, bottom = 14.dp), onClick = { runSearch(from, to) })
                }
            }

            Spacer(Modifier.height(10.dp))
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                QuickLinkCard("My Bookings", "Track your seats", Modifier.weight(1f), onMyBookings)
                QuickLinkCard("Report Vehicle", "Help keep travel safe", Modifier.weight(1f), onReportVehicle)
            }

            if (history.isNotEmpty()) {
                Spacer(Modifier.height(24.dp))
                Text("Recent Searches", color = GbcMuted, fontSize = 13.sp, fontWeight = FontWeight.Bold)
                Spacer(Modifier.height(8.dp))
                history.forEach { (hf, ht) ->
                    Card(
                        onClick = { from = hf; to = ht; runSearch(hf, ht) },
                        shape = RoundedCornerShape(10.dp),
                        colors = CardDefaults.cardColors(containerColor = GbcSurface),
                        modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp),
                    ) {
                        Row(modifier = Modifier.fillMaxWidth().padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Filled.History, contentDescription = null, tint = GbcMuted)
                            Spacer(Modifier.width(8.dp))
                            Text(
                                if (hf.isNotBlank() && ht.isNotBlank()) "$hf → $ht" else hf.ifBlank { ht },
                                color = GbcTextDark, fontSize = 14.sp,
                            )
                        }
                    }
                }
            }
            Spacer(Modifier.height(16.dp))
        }
    }
}

@Composable
private fun QuickLinkCard(title: String, subtitle: String, modifier: Modifier = Modifier, onClick: () -> Unit) {
    Card(
        onClick = onClick,
        modifier = modifier,
        shape = RoundedCornerShape(16.dp),
        border = androidx.compose.foundation.BorderStroke(1.dp, Color(0xFFEEEEEE)),
        colors = CardDefaults.cardColors(containerColor = GbcSurface),
    ) {
        Column(Modifier.padding(16.dp)) {
            Text(title, color = GbcTextDark, fontWeight = FontWeight.Bold, fontSize = 15.sp)
            Spacer(Modifier.height(4.dp))
            Text(subtitle, color = GbcMuted, fontSize = 12.sp)
        }
    }
}

@Composable
private fun PlaceRow(label: String, value: String, placeholder: String, onChange: (String) -> Unit) {
    Column(Modifier.padding(vertical = 8.dp).padding(end = 44.dp)) {
        Text(label, color = GbcMuted, fontSize = 11.sp, fontWeight = FontWeight.Bold)
        androidx.compose.foundation.text.BasicTextField(
            value = value,
            onValueChange = onChange,
            singleLine = true,
            textStyle = androidx.compose.ui.text.TextStyle(color = GbcTextDark, fontSize = 17.sp),
            cursorBrush = androidx.compose.ui.graphics.SolidColor(GbcYellow),
            decorationBox = { inner ->
                if (value.isEmpty()) Text(placeholder, color = GbcMuted, fontSize = 17.sp)
                inner()
            },
            modifier = Modifier.fillMaxWidth().padding(top = 2.dp),
        )
    }
}

@Composable
private fun SeatStepperButton(icon: androidx.compose.ui.graphics.vector.ImageVector, enabled: Boolean, onClick: () -> Unit) {
    IconButton(
        onClick = onClick,
        enabled = enabled,
        modifier = Modifier
            .size(30.dp)
            .background(if (enabled) GbcYellow else GbcMuted.copy(alpha = 0.3f), CircleShape),
    ) {
        Icon(icon, contentDescription = null, tint = GbcBlack, modifier = Modifier.size(18.dp))
    }
}

@Composable
fun SearchResultsScreen(
    session: Session,
    from: String, to: String, date: String, acOnly: Boolean, seats: Int = 1,
    onBack: () -> Unit,
    onOpenRide: (Int) -> Unit,
) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    var rides by remember { mutableStateOf<List<Ride>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }

    LaunchedEffect(Unit) {
        val result = safeApiCall { api.searchRides(from.ifBlank { null }, to.ifBlank { null }, date.ifBlank { null }, if (acOnly) true else null, seats) }
        loading = false
        result.onSuccess { rides = it.rides }.onFailure { error = it.message }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow(title = "$from → $to".ifBlank { "Search Results" } + " · $seats seat${if (seats > 1) "s" else ""}", onBack = onBack)
        when {
            loading -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }
            error != null -> EmptyState(error ?: "Something went wrong.")
            rides.isEmpty() -> EmptyState("No rides found. Try again later, or post one yourself.")
            else -> LazyColumn(modifier = Modifier.padding(horizontal = 16.dp)) {
                items(rides) { ride -> RideCard(ride) { onOpenRide(ride.id) }; Spacer(Modifier.height(12.dp)) }
            }
        }
    }
}

@Composable
private fun RideCard(ride: Ride, onClick: () -> Unit) {
    Card(
        onClick = onClick,
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = GbcSurface),
        modifier = Modifier.fillMaxWidth(),
    ) {
        Column(Modifier.padding(16.dp)) {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("${ride.from_city} → ${ride.to_city}", color = GbcTextDark, fontWeight = FontWeight.Bold, fontSize = 16.sp)
                AcBadge(ride.ac_type)
            }
            Spacer(Modifier.height(6.dp))
            val carBit = if (ride.car_name.isNullOrBlank()) "" else "${ride.car_name} · "
            Text("${ride.ride_date} · ${ride.departure_time} · $carBit${ride.category_seats}-Seater", color = GbcMuted, fontSize = 13.sp)
            Text("${ride.seats_left} seats left · ${ride.driver_name}", color = GbcMuted, fontSize = 13.sp)
            Spacer(Modifier.height(10.dp))
            Box(modifier = Modifier.background(GbcYellow, RoundedCornerShape(8.dp)).padding(horizontal = 10.dp, vertical = 4.dp)) {
                Text("₹${"%.0f".format(ride.price_per_seat)} / seat", color = GbcBlack, fontWeight = FontWeight.Bold)
            }
        }
    }
}

@Composable
fun TripDetailsScreen(session: Session, rideId: Int, onBack: () -> Unit, onBookSeats: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    var ride by remember { mutableStateOf<Ride?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var seatsLeft by remember { mutableStateOf(0) }
    var fromPoint by remember { mutableStateOf<org.osmdroid.util.GeoPoint?>(null) }
    var toPoint by remember { mutableStateOf<org.osmdroid.util.GeoPoint?>(null) }

    LaunchedEffect(rideId) {
        val result = safeApiCall { api.rideDetail(rideId) }
        loading = false
        result.onSuccess { resp -> ride = resp.ride; seatsLeft = resp.seats.count { it.available } }.onFailure { error = it.message }
    }

    // Free OpenStreetMap geocoding (Nominatim) for the route pins -- best-effort, silently
    // skipped if a city can't be resolved (map just omits that pin).
    LaunchedEffect(ride?.id) {
        val r = ride ?: return@LaunchedEffect
        val nominatim = com.gobycab.app.data.NominatimClient.get()
        runCatching { nominatim.search("${r.from_city}, India") }.getOrNull()?.firstOrNull()?.let {
            fromPoint = org.osmdroid.util.GeoPoint(it.lat.toDouble(), it.lon.toDouble())
        }
        runCatching { nominatim.search("${r.to_city}, India") }.getOrNull()?.firstOrNull()?.let {
            toPoint = org.osmdroid.util.GeoPoint(it.lat.toDouble(), it.lon.toDouble())
        }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("Trip Details", onBack)
        if (loading) { Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }; return@Column }
        if (error != null || ride == null) { EmptyState(error ?: "Ride not found."); return@Column }
        val r = ride!!
        Column(Modifier.padding(20.dp)) {
            Text("${r.from_city} → ${r.to_city}", color = GbcTextDark, fontSize = 22.sp, fontWeight = FontWeight.Bold)
            Spacer(Modifier.height(6.dp))
            Text("${r.ride_date} at ${r.departure_time}", color = GbcMuted)
            Spacer(Modifier.height(12.dp))
            com.gobycab.app.ui.components.RouteMap(fromPoint, toPoint, r.from_city, r.to_city)
            Spacer(Modifier.height(14.dp))
            Row { Text("${r.category_seats}-Seater · ", color = GbcMuted); AcBadge(r.ac_type) }
            Spacer(Modifier.height(10.dp))
            val vehicleBit = if (r.car_name.isNullOrBlank()) r.vehicle_number else "${r.car_name} (${r.vehicle_number})"
            Text("Vehicle: $vehicleBit", color = GbcMuted)
            Text("Driver: ${r.driver_name}", color = GbcMuted)
            Spacer(Modifier.height(16.dp))
            Text("₹${"%.2f".format(r.price_per_seat)} / seat", color = GbcTextDark, fontSize = 20.sp, fontWeight = FontWeight.Bold)
            Text("$seatsLeft seats left", color = GbcMuted, fontSize = 13.sp)
            Spacer(Modifier.height(24.dp))
            PrimaryButton("Select Seats", enabled = seatsLeft > 0, onClick = onBookSeats)
        }
    }
}

@androidx.compose.foundation.layout.ExperimentalLayoutApi
@Composable
fun BookSeatsScreen(session: Session, rideId: Int, onBack: () -> Unit, onBooked: (Int, Double) -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    var ride by remember { mutableStateOf<Ride?>(null) }
    var seats by remember { mutableStateOf<List<com.gobycab.app.data.Seat>>(emptyList()) }
    var selected by remember { mutableStateOf(setOf<Int>()) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var booking by remember { mutableStateOf(false) }

    LaunchedEffect(rideId) {
        val result = safeApiCall { api.rideDetail(rideId) }
        loading = false
        result.onSuccess { ride = it.ride; seats = it.seats }.onFailure { error = it.message }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("Book Seats", onBack)
        if (loading) { Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }; return@Column }
        if (error != null || ride == null) { EmptyState(error ?: "Ride not found."); return@Column }
        val r = ride!!
        Column(Modifier.padding(20.dp)) {
            Text("${r.from_city} → ${r.to_city}", color = GbcTextDark, fontSize = 18.sp, fontWeight = FontWeight.Bold)
            Spacer(Modifier.height(16.dp))
            Text("Select seats (bus-style)", color = GbcMuted, fontSize = 13.sp)
            Spacer(Modifier.height(10.dp))
            androidx.compose.foundation.layout.FlowRow(horizontalArrangement = Arrangement.spacedBy(10.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                seats.forEach { s ->
                    SeatChip(s.label, s.available, selected.contains(s.id)) {
                        selected = if (selected.contains(s.id)) selected - s.id else selected + s.id
                    }
                }
            }
            Spacer(Modifier.height(10.dp))
            Text("Yellow = selected · Black = available · Grey = booked", color = GbcMuted, fontSize = 11.sp)
            Spacer(Modifier.height(16.dp))
            Text("Total: ₹${"%.2f".format(r.price_per_seat * selected.size)}  (${selected.size} seat(s))", color = GbcTextDark, fontWeight = FontWeight.Bold)
            Spacer(Modifier.height(16.dp))
            if (error != null) Text(error ?: "", color = MaterialTheme.colorScheme.error)
            PrimaryButton("Request Booking", enabled = selected.isNotEmpty(), loading = booking, onClick = {
                booking = true
                scope.launch {
                    val result = safeApiCall { api.createBooking(CreateBookingRequest(rideId, selected.toList())) }
                    booking = false
                    result.onSuccess {
                        if (it.booking_id != null) onBooked(it.booking_id, it.total_fare ?: 0.0) else error = it.error
                    }.onFailure { error = it.message }
                }
            })
        }
    }
}

@Composable
fun BookingConfirmedScreen(bookingId: Int, fare: Double, onDone: () -> Unit) {
    Column(modifier = Modifier.fillMaxSize().background(GbcBg).padding(24.dp), horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.Center) {
        SuccessTick()
        Spacer(Modifier.height(16.dp))
        Text("Booking Requested!", color = GbcTextDark, fontSize = 22.sp, fontWeight = FontWeight.Bold)
        Text("Waiting for the driver to accept your request.", color = GbcMuted, modifier = Modifier.padding(top = 6.dp, bottom = 20.dp))
        Card(shape = RoundedCornerShape(16.dp), colors = CardDefaults.cardColors(containerColor = GbcSurface), modifier = Modifier.fillMaxWidth()) {
            Column(Modifier.padding(16.dp)) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) { Text("Booking ID", color = GbcMuted); Text("GBC$bookingId", color = GbcTextDark, fontWeight = FontWeight.Bold) }
                Spacer(Modifier.height(8.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) { Text("Total Fare", color = GbcMuted); Text("₹${"%.2f".format(fare)}", color = GbcTextDark, fontWeight = FontWeight.Bold) }
            }
        }
        Spacer(Modifier.height(24.dp))
        PrimaryButton("Go to My Bookings", onClick = onDone)
    }
}

@Composable
fun TopBarRow(title: String, onBack: (() -> Unit)?) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 8.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically,
    ) {
        if (onBack != null) {
            IconButton(onClick = onBack) { Icon(Icons.Filled.ArrowBack, contentDescription = "Back", tint = GbcTextDark) }
        } else {
            Spacer(Modifier.width(48.dp))
        }
        Text(title, color = GbcTextDark, fontSize = 18.sp, fontWeight = FontWeight.Bold)
    }
}
