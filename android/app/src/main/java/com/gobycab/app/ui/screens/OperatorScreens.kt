package com.gobycab.app.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.ExposedDropdownMenuBox
import androidx.compose.material3.ExposedDropdownMenuDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.LaunchedEffect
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
import com.gobycab.app.data.CreateRideRequest
import com.gobycab.app.data.PayStubRequest
import com.gobycab.app.data.Session
import com.gobycab.app.data.Vehicle
import com.gobycab.app.data.filePart
import com.gobycab.app.data.safeApiCall
import com.gobycab.app.data.textPart
import com.gobycab.app.ui.components.EmptyState
import com.gobycab.app.ui.components.PrimaryButton
import com.gobycab.app.ui.components.StatusPill
import com.gobycab.app.ui.theme.GbcBg
import com.gobycab.app.ui.theme.GbcBlack
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcRed
import com.gobycab.app.ui.theme.GbcSurface
import com.gobycab.app.ui.theme.GbcTextDark
import com.gobycab.app.ui.theme.GbcYellow
import kotlinx.coroutines.launch

@Composable
fun AddVehicleScreen(session: Session, onBack: () -> Unit, onDone: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    var vehicleNumber by remember { mutableStateOf("") }
    var category by remember { mutableStateOf(4) }
    var acType by remember { mutableStateOf("AC") }
    var error by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }
    val docs = remember { mutableStateOf(mapOf<String, java.io.File?>("permit_doc" to null, "rc_doc" to null, "dl_doc" to null, "vehicle_photo" to null)) }

    @Composable
    fun pickFileLauncher(key: String): () -> Unit = com.gobycab.app.ui.components.rememberImagePicker { file ->
        docs.value = docs.value.toMutableMap().apply { put(key, file) }
    }
    val pickPermit = pickFileLauncher("permit_doc")
    val pickRc = pickFileLauncher("rc_doc")
    val pickDl = pickFileLauncher("dl_doc")
    val pickPhoto = pickFileLauncher("vehicle_photo")

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("Register Vehicle", onBack)
        Column(Modifier.padding(20.dp)) {
            Text("Register your tourist-permit vehicle. You can post rides once it's approved by the admin.", color = GbcMuted, fontSize = 13.sp)
            Spacer(Modifier.height(16.dp))
            OutlinedTextField(value = vehicleNumber, onValueChange = { vehicleNumber = it.uppercase() }, label = { Text("Vehicle number") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(10.dp))
            Text("Car category", color = GbcMuted, fontSize = 12.sp)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.padding(top = 4.dp)) {
                listOf(4, 6, 7, 8).forEach { cat ->
                    ChoiceChip("$cat-Seater", category == cat) { category = cat }
                }
            }
            Spacer(Modifier.height(10.dp))
            Text("AC / Non-AC", color = GbcMuted, fontSize = 12.sp)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.padding(top = 4.dp)) {
                ChoiceChip("AC", acType == "AC") { acType = "AC" }
                ChoiceChip("Non-AC", acType == "NON_AC") { acType = "NON_AC" }
            }
            Spacer(Modifier.height(14.dp))
            DocPickRow("Tourist Permit Certificate", docs.value["permit_doc"] != null) { pickPermit() }
            DocPickRow("RC (Registration Certificate)", docs.value["rc_doc"] != null) { pickRc() }
            DocPickRow("Driving License", docs.value["dl_doc"] != null) { pickDl() }
            DocPickRow("Vehicle Photo", docs.value["vehicle_photo"] != null) { pickPhoto() }
            Spacer(Modifier.height(16.dp))
            if (error != null) Text(error ?: "", color = MaterialTheme.colorScheme.error)
            PrimaryButton("Submit for Verification", loading = loading, onClick = {
                val d = docs.value
                if (vehicleNumber.isBlank() || d.values.any { it == null }) {
                    error = "Vehicle number and all documents are required."
                    return@PrimaryButton
                }
                loading = true
                scope.launch {
                    val result = safeApiCall {
                        api.addVehicle(
                            textPart(vehicleNumber), textPart(category.toString()), textPart(acType),
                            filePart("permit_doc", d["permit_doc"]!!), filePart("rc_doc", d["rc_doc"]!!),
                            filePart("dl_doc", d["dl_doc"]!!), filePart("vehicle_photo", d["vehicle_photo"]!!),
                        )
                    }
                    loading = false
                    result.onSuccess { onDone() }.onFailure { error = it.message }
                }
            })
        }
    }
}

@Composable
private fun ChoiceChip(label: String, selected: Boolean, onClick: () -> Unit) {
    Box(
        modifier = Modifier
            .background(if (selected) GbcYellow else GbcSurface, RoundedCornerShape(20.dp))
            .clickable(onClick = onClick)
            .padding(horizontal = 14.dp, vertical = 8.dp),
    ) {
        Text(label, color = if (selected) GbcBlack else GbcTextDark, fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
    }
}

@Composable
private fun DocPickRow(label: String, done: Boolean, onClick: () -> Unit) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(vertical = 4.dp)
            .background(GbcSurface, RoundedCornerShape(10.dp))
            .clickable(onClick = onClick)
            .padding(14.dp),
        horizontalArrangement = Arrangement.SpaceBetween,
    ) {
        Text(label, color = GbcTextDark, fontSize = 13.sp)
        Text(if (done) "Uploaded ✓" else "Upload", color = if (done) com.gobycab.app.ui.theme.GbcGreen else GbcYellow, fontWeight = FontWeight.Bold, fontSize = 12.sp)
    }
}

@Composable
fun OperatorDashboardScreen(session: Session, onAddTrip: () -> Unit, onEditTrip: (Int) -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    val name by session.userNameFlow.collectAsState(initial = null)
    var upcoming by remember { mutableStateOf(0) }
    var completed by remember { mutableStateOf(0) }
    var confirmedSeats by remember { mutableStateOf(0) }
    var outstanding by remember { mutableStateOf(0.0) }
    var myRides by remember { mutableStateOf<List<com.gobycab.app.data.MyRide>>(emptyList()) }
    var cancelDialogFor by remember { mutableStateOf<Int?>(null) }
    var refreshKey by remember { mutableStateOf(0) }

    LaunchedEffect(refreshKey) {
        safeApiCall { api.myBookings() }.onSuccess { resp ->
            upcoming = resp.as_driver.count { it.status == "live" }
            completed = resp.as_driver.count { it.status == "completed" }
            confirmedSeats = resp.as_driver.sumOf { r -> r.bookings.count { it.status == "accepted" || it.status == "completed" } }
            myRides = resp.as_driver
        }
        safeApiCall { api.myDues() }.onSuccess { outstanding = it.total_due }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        // Greeting stays fixed above the scroll area so it never gets clipped by
        // overscroll/fling while the stats/rides list below it scrolls.
        Column(Modifier.padding(start = 20.dp, end = 20.dp, top = 4.dp)) {
            Text("Hello, ${name ?: "Operator"} 👋", color = GbcTextDark, fontSize = 20.sp, fontWeight = FontWeight.Bold)
        }
        Column(Modifier.weight(1f).verticalScroll(rememberScrollState()).padding(start = 20.dp, end = 20.dp, top = 12.dp, bottom = 20.dp)) {
            Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                StatTile("Upcoming Trips", "$upcoming", Modifier.weight(1f))
                StatTile("Completed", "$completed", Modifier.weight(1f))
            }
            Spacer(Modifier.height(12.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                StatTile("Confirmed Seats", "$confirmedSeats", Modifier.weight(1f))
                StatTile("Outstanding", "₹${"%.0f".format(outstanding)}", Modifier.weight(1f), highlight = outstanding > 0)
            }
            Spacer(Modifier.height(20.dp))
            PrimaryButton("+ Add New Trip", onClick = onAddTrip)
            Spacer(Modifier.height(24.dp))

            Text("Your Posted Rides", color = GbcTextDark, fontSize = 16.sp, fontWeight = FontWeight.Bold)
            Spacer(Modifier.height(10.dp))
            if (myRides.isEmpty()) {
                Text("You haven't posted any rides yet.", color = GbcMuted, fontSize = 13.sp)
            } else {
                myRides.forEach { r ->
                    PostedRideCard(
                        ride = r,
                        onEdit = { onEditTrip(r.ride_id) },
                        onCancel = { cancelDialogFor = r.ride_id },
                    )
                    Spacer(Modifier.height(10.dp))
                }
            }
        }
    }

    val cancelId = cancelDialogFor
    if (cancelId != null) {
        CancelReasonDialog(title = "Why are you cancelling this ride?", onDismiss = { cancelDialogFor = null }, onConfirm = { reason ->
            scope.launch {
                safeApiCall { api.cancelRide(com.gobycab.app.data.CancelRideRequest(cancelId, reason)) }
                cancelDialogFor = null
                refreshKey++
            }
        })
    }
}

@Composable
private fun PostedRideCard(ride: com.gobycab.app.data.MyRide, onEdit: () -> Unit, onCancel: () -> Unit) {
    Card(shape = RoundedCornerShape(14.dp), colors = CardDefaults.cardColors(containerColor = GbcSurface), modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("${ride.from_city} → ${ride.to_city}", color = GbcTextDark, fontWeight = FontWeight.Bold, fontSize = 15.sp)
                StatusPill(ride.status)
            }
            Spacer(Modifier.height(4.dp))
            Text("${ride.ride_date} · ${ride.departure_time}", color = GbcMuted, fontSize = 12.sp)
            if (ride.pending_count > 0) {
                Text("${ride.pending_count} pending booking request(s)", color = GbcTextDark, fontSize = 12.sp)
            }
            if (ride.status == "live") {
                Spacer(Modifier.height(10.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    androidx.compose.material3.OutlinedButton(onClick = onEdit, colors = androidx.compose.material3.ButtonDefaults.outlinedButtonColors(contentColor = GbcTextDark)) { Text("Edit") }
                    androidx.compose.material3.OutlinedButton(
                        onClick = onCancel,
                        colors = androidx.compose.material3.ButtonDefaults.outlinedButtonColors(contentColor = GbcRed),
                    ) { Text("Cancel Ride") }
                }
            }
        }
    }
}

@Composable
private fun StatTile(label: String, value: String, modifier: Modifier = Modifier, highlight: Boolean = false) {
    Card(shape = RoundedCornerShape(14.dp), colors = CardDefaults.cardColors(containerColor = GbcSurface), modifier = modifier) {
        Column(Modifier.padding(14.dp)) {
            Text(value, color = if (highlight) GbcRed else GbcTextDark, fontSize = 20.sp, fontWeight = FontWeight.Bold)
            Text(label, color = GbcMuted, fontSize = 12.sp)
        }
    }
}

@Composable
fun AddTripScreen(session: Session, onBack: () -> Unit, onPosted: () -> Unit, onNeedsVehicle: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    var vehicles by remember { mutableStateOf<List<Vehicle>>(emptyList()) }
    var selectedVehicle by remember { mutableStateOf<Vehicle?>(null) }
    var fromCity by remember { mutableStateOf("") }
    var toCity by remember { mutableStateOf("") }
    var viaStops by remember { mutableStateOf("") }
    var rideDate by remember { mutableStateOf("") }
    var departureTime by remember { mutableStateOf("") }
    var price by remember { mutableStateOf("") }
    var seats by remember { mutableStateOf("") }
    var error by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }
    var blocked by remember { mutableStateOf<String?>(null) }
    var fromPoint by remember { mutableStateOf<org.osmdroid.util.GeoPoint?>(null) }
    var toPoint by remember { mutableStateOf<org.osmdroid.util.GeoPoint?>(null) }
    var locationError by remember { mutableStateOf<String?>(null) }

    LaunchedEffect(Unit) {
        safeApiCall { api.myVehicles() }.onSuccess { vehicles = it.vehicles.filter { v -> v.status == "approved" } }
        safeApiCall { api.me() }.onSuccess {
            if (it.blocked_for_dues) blocked = "You have a pending due of ₹${"%.2f".format(it.pending_due_amount)}. Please clear it to post a new ride."
            else if (it.blocked_for_cancellations_today) blocked = "You have already cancelled twice today. Please try again tomorrow."
        }
    }

    // Best-effort live map preview -- debounced so we don't hit Nominatim on every keystroke.
    LaunchedEffect(fromCity) {
        kotlinx.coroutines.delay(600)
        fromPoint = com.gobycab.app.ui.components.geocodeCity(fromCity)
    }
    LaunchedEffect(toCity) {
        kotlinx.coroutines.delay(600)
        toPoint = com.gobycab.app.ui.components.geocodeCity(toCity)
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("Add New Trip", onBack)
        Column(Modifier.verticalScroll(rememberScrollState()).padding(20.dp)) {
            if (blocked != null) {
                Text(blocked ?: "", color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(bottom = 12.dp))
                return@Column
            }
            if (vehicles.isEmpty()) {
                Text("No approved tourist-permit vehicle found.", color = MaterialTheme.colorScheme.error)
                Spacer(Modifier.height(10.dp))
                PrimaryButton("Register Vehicle", onClick = onNeedsVehicle)
                return@Column
            }
            Text("Vehicle", color = GbcMuted, fontSize = 12.sp)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.padding(top = 4.dp, bottom = 4.dp)) {
                vehicles.forEach { v -> ChoiceChip(v.vehicle_number, selectedVehicle?.id == v.id) { selectedVehicle = v } }
            }
            selectedVehicle?.let { v ->
                Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.padding(bottom = 10.dp)) {
                    Text("${v.category_seats}-Seater · ", color = GbcMuted, fontSize = 12.sp)
                    com.gobycab.app.ui.components.AcBadge(v.ac_type)
                }
            }
            com.gobycab.app.ui.components.OutlinedPlaceField(
                label = "From", value = fromCity,
                onChange = { fromCity = it },
                onPlaceSelected = { city, point -> fromCity = city; fromPoint = point },
            )
            com.gobycab.app.ui.components.UseCurrentLocationButton(
                onResolved = { city, point -> fromCity = city; fromPoint = point; locationError = null },
                onError = { locationError = it },
            )
            if (locationError != null) {
                Text(locationError ?: "", color = MaterialTheme.colorScheme.error, fontSize = 12.sp, modifier = Modifier.padding(bottom = 4.dp))
            }
            Spacer(Modifier.height(4.dp))
            com.gobycab.app.ui.components.OutlinedPlaceField(
                label = "To", value = toCity,
                onChange = { toCity = it },
                onPlaceSelected = { city, point -> toCity = city; toPoint = point },
            )
            Spacer(Modifier.height(8.dp))
            OutlinedTextField(value = viaStops, onValueChange = { viaStops = it }, label = { Text("Via stops (optional)") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            if (fromPoint != null || toPoint != null) {
                Spacer(Modifier.height(10.dp))
                com.gobycab.app.ui.components.RouteMap(
                    fromPoint, toPoint, fromCity, toCity,
                    onFromMoved = { city, point -> fromCity = city; fromPoint = point },
                    onToMoved = { city, point -> toCity = city; toPoint = point },
                )
            }
            Spacer(Modifier.height(8.dp))
            com.gobycab.app.ui.components.DateField("Date", rideDate) { rideDate = it }
            Spacer(Modifier.height(8.dp))
            com.gobycab.app.ui.components.TimeField("Departure time", departureTime) { departureTime = it }
            Spacer(Modifier.height(8.dp))
            OutlinedTextField(value = price, onValueChange = { price = it }, label = { Text("Price per seat (₹)") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(8.dp))
            OutlinedTextField(value = seats, onValueChange = { seats = it }, label = { Text("Seats offering") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(16.dp))
            if (error != null) Text(error ?: "", color = MaterialTheme.colorScheme.error)
            PrimaryButton("Publish Trip", loading = loading, onClick = {
                val v = selectedVehicle
                if (v == null) { error = "Please select a vehicle."; return@PrimaryButton }
                val p = price.toDoubleOrNull()
                val s = seats.toIntOrNull()
                if (fromCity.isBlank() || toCity.isBlank() || rideDate.isBlank() || departureTime.isBlank() || p == null || s == null) {
                    error = "Please fill in all details correctly."
                    return@PrimaryButton
                }
                loading = true
                scope.launch {
                    val result = safeApiCall {
                        api.createRide(CreateRideRequest(v.id, fromCity, toCity, viaStops.ifBlank { null }, rideDate, departureTime, p, s))
                    }
                    loading = false
                    result.onSuccess { onPosted() }.onFailure { error = it.message }
                }
            })
        }
    }
}

/**
 * Lets the driver fix a typo or change route/time/price on a ride they've already posted, as
 * long as no one has booked it yet (the backend enforces this and returns a clear error if so).
 * Vehicle and seat count aren't editable here -- changing those after seats were created would
 * need to reconcile the seat map, so the simplest safe option is cancel-and-repost for that.
 */
@Composable
fun EditTripScreen(session: Session, rideId: Int, onBack: () -> Unit, onSaved: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    var loaded by remember { mutableStateOf(false) }
    var fromCity by remember { mutableStateOf("") }
    var toCity by remember { mutableStateOf("") }
    var viaStops by remember { mutableStateOf("") }
    var rideDate by remember { mutableStateOf("") }
    var departureTime by remember { mutableStateOf("") }
    var price by remember { mutableStateOf("") }
    var vehicleLabel by remember { mutableStateOf("") }
    var acType by remember { mutableStateOf("AC") }
    var error by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }
    var fromPoint by remember { mutableStateOf<org.osmdroid.util.GeoPoint?>(null) }
    var toPoint by remember { mutableStateOf<org.osmdroid.util.GeoPoint?>(null) }

    LaunchedEffect(fromCity) {
        kotlinx.coroutines.delay(600)
        fromPoint = com.gobycab.app.ui.components.geocodeCity(fromCity)
    }
    LaunchedEffect(toCity) {
        kotlinx.coroutines.delay(600)
        toPoint = com.gobycab.app.ui.components.geocodeCity(toCity)
    }

    LaunchedEffect(rideId) {
        safeApiCall { api.rideDetail(rideId) }.onSuccess { resp ->
            resp.ride?.let { r ->
                fromCity = r.from_city
                toCity = r.to_city
                viaStops = r.via_stops ?: ""
                rideDate = r.ride_date
                departureTime = r.departure_time
                price = "%.0f".format(r.price_per_seat)
                vehicleLabel = r.vehicle_number
                acType = r.ac_type
            }
            loaded = true
        }.onFailure { error = it.message; loaded = true }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("Edit Trip", onBack)
        if (!loaded) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }
            return@Column
        }
        Column(Modifier.verticalScroll(rememberScrollState()).padding(20.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.padding(bottom = 14.dp)) {
                Text("Vehicle: $vehicleLabel · ", color = GbcMuted, fontSize = 12.sp)
                com.gobycab.app.ui.components.AcBadge(acType)
            }
            com.gobycab.app.ui.components.OutlinedPlaceField(
                label = "From", value = fromCity,
                onChange = { fromCity = it },
                onPlaceSelected = { city, point -> fromCity = city; fromPoint = point },
            )
            Spacer(Modifier.height(8.dp))
            com.gobycab.app.ui.components.OutlinedPlaceField(
                label = "To", value = toCity,
                onChange = { toCity = it },
                onPlaceSelected = { city, point -> toCity = city; toPoint = point },
            )
            Spacer(Modifier.height(8.dp))
            OutlinedTextField(value = viaStops, onValueChange = { viaStops = it }, label = { Text("Via stops (optional)") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            if (fromPoint != null || toPoint != null) {
                Spacer(Modifier.height(10.dp))
                com.gobycab.app.ui.components.RouteMap(
                    fromPoint, toPoint, fromCity, toCity,
                    onFromMoved = { city, point -> fromCity = city; fromPoint = point },
                    onToMoved = { city, point -> toCity = city; toPoint = point },
                )
            }
            Spacer(Modifier.height(8.dp))
            com.gobycab.app.ui.components.DateField("Date", rideDate) { rideDate = it }
            Spacer(Modifier.height(8.dp))
            com.gobycab.app.ui.components.TimeField("Departure time", departureTime) { departureTime = it }
            Spacer(Modifier.height(8.dp))
            OutlinedTextField(value = price, onValueChange = { price = it }, label = { Text("Price per seat (₹)") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(16.dp))
            if (error != null) Text(error ?: "", color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(bottom = 10.dp))
            PrimaryButton("Save Changes", loading = loading, onClick = {
                val p = price.toDoubleOrNull()
                if (fromCity.isBlank() || toCity.isBlank() || rideDate.isBlank() || departureTime.isBlank() || p == null) {
                    error = "Please fill in all details correctly."
                    return@PrimaryButton
                }
                loading = true
                scope.launch {
                    val result = safeApiCall {
                        api.updateRide(
                            com.gobycab.app.data.UpdateRideRequest(rideId, fromCity, toCity, viaStops.ifBlank { null }, rideDate, departureTime, p),
                        )
                    }
                    loading = false
                    result.onSuccess { onSaved() }.onFailure { error = it.message }
                }
            })
        }
    }
}

@Composable
fun DuesScreen(session: Session, onBack: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    var dues by remember { mutableStateOf<List<com.gobycab.app.data.Due>>(emptyList()) }
    var total by remember { mutableStateOf(0.0) }
    var loading by remember { mutableStateOf(true) }
    var paySuccess by remember { mutableStateOf(false) }

    fun reload() {
        scope.launch {
            safeApiCall { api.myDues() }.onSuccess { dues = it.dues; total = it.total_due; loading = false }
        }
    }
    LaunchedEffect(Unit) { reload() }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("Platform Balance", onBack)
        if (loading) { Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }; return@Column }
        Column(Modifier.padding(20.dp)) {
            Card(
                shape = RoundedCornerShape(16.dp),
                colors = CardDefaults.cardColors(containerColor = if (total > 0) GbcRed.copy(alpha = 0.15f) else GbcSurface),
                modifier = Modifier.fillMaxWidth(),
            ) {
                Column(Modifier.padding(16.dp)) {
                    Text("Outstanding Balance", color = GbcMuted, fontSize = 13.sp)
                    Text("₹${"%.0f".format(total)}", color = if (total > 0) GbcRed else com.gobycab.app.ui.theme.GbcGreen, fontSize = 28.sp, fontWeight = FontWeight.Bold)
                    if (total > 0) Text("Please clear your balance to add your next trip.", color = GbcMuted, fontSize = 12.sp, modifier = Modifier.padding(top = 4.dp))
                }
            }
            if (paySuccess) {
                Spacer(Modifier.height(12.dp))
                Text("Payment successful!", color = com.gobycab.app.ui.theme.GbcGreen, fontWeight = FontWeight.Bold)
            }
            Spacer(Modifier.height(20.dp))
            if (dues.isEmpty()) EmptyState("No dues recorded yet.")
            else LazyColumn {
                items(dues) { d ->
                    Card(shape = RoundedCornerShape(12.dp), colors = CardDefaults.cardColors(containerColor = GbcSurface), modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp)) {
                        Column(Modifier.padding(14.dp)) {
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("${d.from_city} → ${d.to_city}", color = GbcTextDark, fontWeight = FontWeight.Bold, fontSize = 14.sp)
                                StatusPill(d.status)
                            }
                            Text("${d.ride_date} · ${d.seats} seat(s) × ₹${"%.0f".format(d.rate)} = ₹${"%.2f".format(d.amount)}", color = GbcMuted, fontSize = 12.sp)
                            if (d.status == "due") {
                                Spacer(Modifier.height(8.dp))
                                PrimaryButton("Pay ₹${"%.0f".format(d.amount)}", onClick = {
                                    scope.launch {
                                        safeApiCall { api.payStub(PayStubRequest(d.id)) }
                                        paySuccess = true
                                        reload()
                                    }
                                })
                            }
                        }
                    }
                }
            }
        }
    }
}
