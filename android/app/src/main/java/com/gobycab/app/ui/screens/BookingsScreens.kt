package com.gobycab.app.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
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
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Tab
import androidx.compose.material3.TabRow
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
import com.gobycab.app.data.BookingActionRequest
import com.gobycab.app.data.DriverBooking
import com.gobycab.app.data.MyBookingsResponse
import com.gobycab.app.data.PassengerBooking
import com.gobycab.app.data.Session
import com.gobycab.app.data.safeApiCall
import com.gobycab.app.ui.components.EmptyState
import com.gobycab.app.ui.components.PrimaryButton
import com.gobycab.app.ui.components.StatusPill
import com.gobycab.app.ui.theme.GbcBg
import com.gobycab.app.ui.theme.GbcBlack
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcSurface
import com.gobycab.app.ui.theme.GbcTextDark
import com.gobycab.app.ui.theme.GbcYellow
import kotlinx.coroutines.launch

@Composable
fun MyBookingsScreen(session: Session, refreshKey: Int, onOpenChat: (Int) -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    var data by remember { mutableStateOf<MyBookingsResponse?>(null) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var tab by remember { mutableStateOf(0) }
    var reasonDialogFor by remember { mutableStateOf<Int?>(null) }

    fun reload() {
        loading = true
        scope.launch {
            val result = safeApiCall { api.myBookings() }
            loading = false
            result.onSuccess { data = it }.onFailure { error = it.message }
        }
    }
    LaunchedEffect(refreshKey) { reload() }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        Text("My Rides", color = GbcTextDark, fontSize = 20.sp, fontWeight = FontWeight.Bold, modifier = Modifier.padding(16.dp))
        TabRow(selectedTabIndex = tab, containerColor = GbcBg, contentColor = GbcYellow) {
            Tab(selected = tab == 0, onClick = { tab = 0 }, text = { Text("As Passenger") })
            Tab(selected = tab == 1, onClick = { tab = 1 }, text = { Text("As Driver") })
        }
        when {
            loading -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }
            error != null -> EmptyState(error ?: "Something went wrong.")
            tab == 0 -> {
                val list = data?.as_passenger.orEmpty()
                if (list.isEmpty()) EmptyState("You haven't booked any seats yet.")
                else LazyColumn(Modifier.padding(16.dp)) {
                    items(list) { b ->
                        PassengerBookingCard(b, onCancel = { reasonDialogFor = b.id }, onChat = { onOpenChat(b.id) }, onReview = { rating, comment ->
                            scope.launch {
                                safeApiCall { api.bookingAction(BookingActionRequest(b.id, "review", rating = rating, comment = comment)) }
                                reload()
                            }
                        })
                        Spacer(Modifier.height(12.dp))
                    }
                }
            }
            else -> {
                val list = data?.as_driver.orEmpty()
                if (list.isEmpty()) EmptyState("You haven't posted any rides yet.")
                else LazyColumn(Modifier.padding(16.dp)) {
                    items(list) { r ->
                        DriverRideCard(r, onAction = { bookingId, action ->
                            scope.launch { safeApiCall { api.bookingAction(BookingActionRequest(bookingId, action)) }; reload() }
                        }, onCancel = { reasonDialogFor = it }, onChat = { onOpenChat(it) })
                        Spacer(Modifier.height(12.dp))
                    }
                }
            }
        }
    }

    val dialogId = reasonDialogFor
    if (dialogId != null) {
        CancelReasonDialog(onDismiss = { reasonDialogFor = null }, onConfirm = { reason ->
            scope.launch {
                safeApiCall { api.bookingAction(BookingActionRequest(dialogId, "cancel", reason = reason)) }
                reasonDialogFor = null
                reload()
            }
        })
    }
}

@Composable
private fun PassengerBookingCard(b: PassengerBooking, onCancel: () -> Unit, onChat: () -> Unit, onReview: (Int, String) -> Unit) {
    Card(shape = RoundedCornerShape(14.dp), colors = CardDefaults.cardColors(containerColor = GbcSurface), modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("${b.from_city} → ${b.to_city}", color = GbcTextDark, fontWeight = FontWeight.Bold)
                StatusPill(b.status)
            }
            Text("${b.ride_date} · ${b.departure_time} · ${b.seats_booked} seat(s)", color = GbcMuted, fontSize = 12.sp)
            Text("Driver: ${b.driver_name} · ₹${"%.2f".format(b.total_fare)}", color = GbcMuted, fontSize = 12.sp)
            if (b.status in listOf("pending", "accepted", "completed")) {
                Spacer(Modifier.height(8.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) { SmallActionButton("Chat") { onChat() } }
            }
            if (b.status == "pending" || b.status == "accepted") {
                Spacer(Modifier.height(8.dp))
                PrimaryButton("Cancel Booking", onClick = onCancel)
            } else if (b.status == "completed") {
                Spacer(Modifier.height(8.dp))
                var rating by remember { mutableStateOf(5) }
                Row(verticalAlignment = Alignment.CenterVertically) {
                    (1..5).forEach { i ->
                        Text(
                            if (i <= rating) "★" else "☆",
                            color = GbcYellow,
                            modifier = Modifier
                                .padding(end = 2.dp)
                                .clickable { rating = i },
                        )
                    }
                }
                PrimaryButton("Rate Driver", onClick = { onReview(rating, "") })
            }
        }
    }
}

@Composable
private fun DriverRideCard(r: com.gobycab.app.data.MyRide, onAction: (Int, String) -> Unit, onCancel: (Int) -> Unit, onChat: (Int) -> Unit) {
    Card(shape = RoundedCornerShape(14.dp), colors = CardDefaults.cardColors(containerColor = GbcSurface), modifier = Modifier.fillMaxWidth()) {
        Column(Modifier.padding(14.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("${r.from_city} → ${r.to_city}", color = GbcTextDark, fontWeight = FontWeight.Bold)
                StatusPill(r.status)
            }
            Text("${r.ride_date} · ${r.departure_time}", color = GbcMuted, fontSize = 12.sp)
            if (r.bookings.isEmpty()) {
                Text("No bookings yet.", color = GbcMuted, fontSize = 12.sp, modifier = Modifier.padding(top = 6.dp))
            }
            r.bookings.forEach { b ->
                Spacer(Modifier.height(8.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                    Column {
                        Text(b.passenger_name, color = GbcTextDark, fontSize = 13.sp)
                        Text("${b.seats_booked} seat(s) · ₹${"%.2f".format(b.total_fare)}", color = GbcMuted, fontSize = 11.sp)
                    }
                    StatusPill(b.status)
                }
                when (b.status) {
                    "pending" -> Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.padding(top = 4.dp)) {
                        SmallActionButton("Accept") { onAction(b.id, "accept") }
                        SmallActionButton("Reject") { onAction(b.id, "reject") }
                        SmallActionButton("Chat") { onChat(b.id) }
                    }
                    "accepted" -> Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.padding(top = 4.dp)) {
                        SmallActionButton("Mark Completed") { onAction(b.id, "complete") }
                        SmallActionButton("Cancel") { onCancel(b.id) }
                        SmallActionButton("Chat") { onChat(b.id) }
                    }
                    "completed" -> Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.padding(top = 4.dp)) {
                        SmallActionButton("Chat") { onChat(b.id) }
                    }
                }
            }
        }
    }
}

@Composable
private fun SmallActionButton(text: String, onClick: () -> Unit) {
    Box(
        modifier = Modifier
            .background(GbcYellow, RoundedCornerShape(8.dp))
            .clickable(onClick = onClick)
            .padding(horizontal = 12.dp, vertical = 6.dp)
    ) {
        Text(text, color = GbcBlack, fontSize = 12.sp, fontWeight = FontWeight.Bold)
    }
}

@Composable
fun CancelReasonDialog(title: String = "Cancellation reason", onDismiss: () -> Unit, onConfirm: (String) -> Unit) {
    var reason by remember { mutableStateOf("") }
    androidx.compose.material3.AlertDialog(
        onDismissRequest = onDismiss,
        containerColor = GbcSurface,
        title = { Text(title, color = GbcTextDark) },
        text = {
            OutlinedTextField(value = reason, onValueChange = { reason = it }, placeholder = { Text("A reason is required") }, colors = fieldColors())
        },
        confirmButton = {
            androidx.compose.material3.TextButton(onClick = { if (reason.isNotBlank()) onConfirm(reason) }) { Text("Confirm Cancel", color = GbcTextDark) }
        },
        dismissButton = { androidx.compose.material3.TextButton(onClick = onDismiss) { Text("Close", color = GbcMuted) } },
    )
}

@Composable
fun ProfileScreen(session: Session, onBack: () -> Unit, onLogout: () -> Unit, onAddVehicle: () -> Unit, onReportVehicle: () -> Unit) {
    val name by session.userNameFlow.collectAsState(initial = null)
    val mobile by session.userMobileFlow.collectAsState(initial = null)
    val scope = rememberCoroutineScope()

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("Profile", onBack)
        Column(Modifier.padding(horizontal = 20.dp)) {
        Spacer(Modifier.height(4.dp))
        Card(shape = RoundedCornerShape(16.dp), colors = CardDefaults.cardColors(containerColor = GbcSurface), modifier = Modifier.fillMaxWidth()) {
            Column(Modifier.padding(16.dp)) {
                Text(name ?: "", color = GbcTextDark, fontWeight = FontWeight.Bold, fontSize = 16.sp)
                Text(mobile ?: "", color = GbcMuted, fontSize = 13.sp)
            }
        }
        Spacer(Modifier.height(20.dp))
        ProfileRow("Register / Manage Vehicle", onAddVehicle)
        ProfileRow("Report a Vehicle (misuse)", onReportVehicle)
        Spacer(Modifier.height(24.dp))
        PrimaryButton("Logout", onClick = { scope.launch { session.clear(); onLogout() } })
        }
    }
}

@Composable
private fun ProfileRow(label: String, onClick: () -> Unit) {
    Card(
        onClick = onClick,
        shape = RoundedCornerShape(12.dp),
        colors = CardDefaults.cardColors(containerColor = GbcSurface),
        modifier = Modifier.fillMaxWidth().padding(vertical = 6.dp),
    ) {
        Text(label, color = GbcTextDark, modifier = Modifier.padding(16.dp))
    }
}

@Composable
fun ReportVehicleScreen(session: Session, onBack: () -> Unit, onDone: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    var vehicleNumber by remember { mutableStateOf("") }
    var description by remember { mutableStateOf("") }
    var reporterName by remember { mutableStateOf("") }
    var reporterContact by remember { mutableStateOf("") }
    var error by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }
    var photoFile by remember { mutableStateOf<java.io.File?>(null) }

    val launcher = androidx.activity.compose.rememberLauncherForActivityResult(androidx.activity.result.contract.ActivityResultContracts.GetContent()) { uri ->
        if (uri != null) {
            val file = java.io.File(context.cacheDir, "report_${System.currentTimeMillis()}.jpg")
            context.contentResolver.openInputStream(uri)?.use { input -> file.outputStream().use { input.copyTo(it) } }
            photoFile = file
        }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("Report Vehicle", onBack)
        Column(Modifier.padding(20.dp)) {
            Text("Report if you found a private or unverified vehicle being used as tourist.", color = GbcMuted, fontSize = 13.sp)
            Spacer(Modifier.height(16.dp))
            OutlinedTextField(value = vehicleNumber, onValueChange = { vehicleNumber = it.uppercase() }, label = { Text("Vehicle number") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(10.dp))
            OutlinedTextField(value = description, onValueChange = { description = it }, label = { Text("Description") }, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(10.dp))
            OutlinedTextField(value = reporterName, onValueChange = { reporterName = it }, label = { Text("Your name (optional)") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(10.dp))
            OutlinedTextField(value = reporterContact, onValueChange = { reporterContact = it }, label = { Text("Your contact (optional)") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(14.dp))
            PrimaryButton(if (photoFile == null) "Add Photo" else "Photo Added ✓", onClick = { launcher.launch("image/*") })
            Spacer(Modifier.height(14.dp))
            if (error != null) Text(error ?: "", color = MaterialTheme.colorScheme.error)
            PrimaryButton("Submit Report", loading = loading, onClick = {
                if (vehicleNumber.isBlank()) { error = "Please enter the vehicle number."; return@PrimaryButton }
                if (photoFile == null) { error = "Please upload a photo of the vehicle."; return@PrimaryButton }
                loading = true
                scope.launch {
                    val result = safeApiCall {
                        api.reportVehicle(
                            com.gobycab.app.data.textPart(vehicleNumber),
                            com.gobycab.app.data.textPart(description),
                            com.gobycab.app.data.textPart(reporterName),
                            com.gobycab.app.data.textPart(reporterContact),
                            com.gobycab.app.data.filePart("photo", photoFile!!),
                        )
                    }
                    loading = false
                    result.onSuccess { onDone() }.onFailure { error = it.message }
                }
            })
        }
    }
}
