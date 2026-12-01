package com.gobycab.app.ui.screens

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
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.LocationOn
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
import com.gobycab.app.ui.theme.GbcBlack
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcSurface
import com.gobycab.app.ui.theme.GbcYellow
import kotlinx.coroutines.launch

@Composable
fun HomeSearchScreen(session: Session, userName: String?, onSearch: (from: String, to: String, date: String, acOnly: Boolean) -> Unit) {
    var from by remember { mutableStateOf("") }
    var to by remember { mutableStateOf("") }
    var date by remember { mutableStateOf("") }
    var acOnly by remember { mutableStateOf(false) }
    var fromPoint by remember { mutableStateOf<org.osmdroid.util.GeoPoint?>(null) }
    var toPoint by remember { mutableStateOf<org.osmdroid.util.GeoPoint?>(null) }
    var locationError by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()
    val history by session.searchHistoryFlow.collectAsState(initial = emptyList())

    fun runSearch(f: String, t: String) {
        scope.launch { session.addSearchHistory(f, t) }
        onSearch(f, t, date, acOnly)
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

    Column(modifier = Modifier.fillMaxSize().background(GbcBlack)) {
        Column(modifier = Modifier.fillMaxWidth().background(GbcBlack).padding(20.dp)) {
            Text("Hello${if (!userName.isNullOrBlank()) ", $userName" else ""} 👋", color = Color.White, fontSize = 20.sp, fontWeight = FontWeight.Bold)
            Text("Where do you want to travel?", color = GbcMuted, fontSize = 14.sp, modifier = Modifier.padding(top = 2.dp, bottom = 16.dp))

            SearchField("From", from) { from = it }
            com.gobycab.app.ui.components.UseCurrentLocationButton(
                onResolved = { city, point -> from = city; fromPoint = point; locationError = null },
                onError = { locationError = it },
            )
            Spacer(Modifier.height(6.dp))
            SearchField("To", to) { to = it }
            Spacer(Modifier.height(10.dp))
            com.gobycab.app.ui.components.DateField("Travel Date", date) { date = it }
            Spacer(Modifier.height(10.dp))
            Row(verticalAlignment = Alignment.CenterVertically) {
                androidx.compose.material3.Checkbox(
                    checked = acOnly, onCheckedChange = { acOnly = it },
                    colors = androidx.compose.material3.CheckboxDefaults.colors(checkedColor = GbcYellow, checkmarkColor = GbcBlack),
                )
                Text("AC only", color = Color.White)
            }
            if (locationError != null) {
                Text(locationError ?: "", color = MaterialTheme.colorScheme.error, fontSize = 12.sp, modifier = Modifier.padding(bottom = 6.dp))
            }

            if (fromPoint != null || toPoint != null) {
                Spacer(Modifier.height(4.dp))
                com.gobycab.app.ui.components.RouteMap(fromPoint, toPoint, from, to)
                Spacer(Modifier.height(12.dp))
            }

            Spacer(Modifier.height(4.dp))
            PrimaryButton("Search Cabs", onClick = { runSearch(from, to) })

            if (history.isNotEmpty()) {
                Spacer(Modifier.height(22.dp))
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
                            Icon(Icons.Filled.LocationOn, contentDescription = null, tint = GbcMuted)
                            Spacer(Modifier.width(8.dp))
                            Text(
                                if (hf.isNotBlank() && ht.isNotBlank()) "$hf → $ht" else hf.ifBlank { ht },
                                color = Color.White, fontSize = 14.sp,
                            )
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun SearchField(label: String, value: String, onChange: (String) -> Unit) {
    OutlinedTextField(
        value = value,
        onValueChange = onChange,
        label = { Text(label) },
        singleLine = true,
        leadingIcon = { Icon(Icons.Filled.LocationOn, contentDescription = null, tint = GbcYellow) },
        colors = fieldColors(),
        modifier = Modifier.fillMaxWidth(),
    )
}

@Composable
fun SearchResultsScreen(
    session: Session,
    from: String, to: String, date: String, acOnly: Boolean,
    onBack: () -> Unit,
    onOpenRide: (Int) -> Unit,
) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    var rides by remember { mutableStateOf<List<Ride>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }

    LaunchedEffect(Unit) {
        val result = safeApiCall { api.searchRides(from.ifBlank { null }, to.ifBlank { null }, date.ifBlank { null }, if (acOnly) true else null) }
        loading = false
        result.onSuccess { rides = it.rides }.onFailure { error = it.message }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBlack)) {
        TopBarRow(title = "$from → $to".ifBlank { "Search Results" }, onBack = onBack)
        when {
            loading -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }
            error != null -> EmptyState(error ?: "Kuch gadbad hui.")
            rides.isEmpty() -> EmptyState("Koi ride nahi mili. Baad mein try karo ya khud post karo.")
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
                Text("${ride.from_city} → ${ride.to_city}", color = Color.White, fontWeight = FontWeight.Bold, fontSize = 16.sp)
                AcBadge(ride.ac_type)
            }
            Spacer(Modifier.height(6.dp))
            Text("${ride.ride_date} · ${ride.departure_time} · ${ride.category_seats}-Seater", color = GbcMuted, fontSize = 13.sp)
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

    Column(modifier = Modifier.fillMaxSize().background(GbcBlack)) {
        TopBarRow("Trip Details", onBack)
        if (loading) { Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }; return@Column }
        if (error != null || ride == null) { EmptyState(error ?: "Ride not found."); return@Column }
        val r = ride!!
        Column(Modifier.padding(20.dp)) {
            Text("${r.from_city} → ${r.to_city}", color = Color.White, fontSize = 22.sp, fontWeight = FontWeight.Bold)
            Spacer(Modifier.height(6.dp))
            Text("${r.ride_date} at ${r.departure_time}", color = GbcMuted)
            Spacer(Modifier.height(12.dp))
            com.gobycab.app.ui.components.RouteMap(fromPoint, toPoint, r.from_city, r.to_city)
            Spacer(Modifier.height(14.dp))
            Row { Text("${r.category_seats}-Seater · ", color = GbcMuted); AcBadge(r.ac_type) }
            Spacer(Modifier.height(10.dp))
            Text("Vehicle: ${r.vehicle_number}", color = GbcMuted)
            Text("Driver: ${r.driver_name}", color = GbcMuted)
            Spacer(Modifier.height(16.dp))
            Text("₹${"%.2f".format(r.price_per_seat)} / seat", color = GbcYellow, fontSize = 20.sp, fontWeight = FontWeight.Bold)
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

    Column(modifier = Modifier.fillMaxSize().background(GbcBlack)) {
        TopBarRow("Book Seats", onBack)
        if (loading) { Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }; return@Column }
        if (error != null || ride == null) { EmptyState(error ?: "Ride not found."); return@Column }
        val r = ride!!
        Column(Modifier.padding(20.dp)) {
            Text("${r.from_city} → ${r.to_city}", color = Color.White, fontSize = 18.sp, fontWeight = FontWeight.Bold)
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
            Text("Total: ₹${"%.2f".format(r.price_per_seat * selected.size)}  (${selected.size} seat(s))", color = GbcYellow, fontWeight = FontWeight.Bold)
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
    Column(modifier = Modifier.fillMaxSize().background(GbcBlack).padding(24.dp), horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.Center) {
        SuccessTick()
        Spacer(Modifier.height(16.dp))
        Text("Booking Requested!", color = Color.White, fontSize = 22.sp, fontWeight = FontWeight.Bold)
        Text("Driver ke accept karne ka wait karo.", color = GbcMuted, modifier = Modifier.padding(top = 6.dp, bottom = 20.dp))
        Card(shape = RoundedCornerShape(16.dp), colors = CardDefaults.cardColors(containerColor = GbcSurface), modifier = Modifier.fillMaxWidth()) {
            Column(Modifier.padding(16.dp)) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) { Text("Booking ID", color = GbcMuted); Text("GBC$bookingId", color = Color.White, fontWeight = FontWeight.Bold) }
                Spacer(Modifier.height(8.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) { Text("Total Fare", color = GbcMuted); Text("₹${"%.2f".format(fare)}", color = GbcYellow, fontWeight = FontWeight.Bold) }
            }
        }
        Spacer(Modifier.height(24.dp))
        PrimaryButton("Go to My Bookings", onClick = onDone)
    }
}

@Composable
fun TopBarRow(title: String, onBack: (() -> Unit)?) {
    Row(modifier = Modifier.fillMaxWidth().padding(horizontal = 8.dp, vertical = 10.dp), verticalAlignment = Alignment.CenterVertically) {
        if (onBack != null) {
            IconButton(onClick = onBack) { Icon(Icons.Filled.ArrowBack, contentDescription = "Back", tint = Color.White) }
        } else {
            Spacer(Modifier.width(48.dp))
        }
        Text(title, color = Color.White, fontSize = 18.sp, fontWeight = FontWeight.Bold)
    }
}
