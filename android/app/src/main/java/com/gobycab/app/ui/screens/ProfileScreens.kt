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
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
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
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.gobycab.app.data.ApiClient
import com.gobycab.app.data.CompleteProfileRequest
import com.gobycab.app.data.DeleteVehicleRequest
import com.gobycab.app.data.Session
import com.gobycab.app.data.UpdateVehicleRequest
import com.gobycab.app.data.Vehicle
import com.gobycab.app.data.safeApiCall
import com.gobycab.app.ui.components.EmptyState
import com.gobycab.app.ui.components.PrimaryButton
import com.gobycab.app.ui.theme.GbcBg
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcSurface
import com.gobycab.app.ui.theme.GbcTextDark
import com.gobycab.app.ui.theme.GbcYellow
import kotlinx.coroutines.launch

/** Edit the logged-in user's own name + mobile number. */
@Composable
fun EditProfileScreen(session: Session, onBack: () -> Unit, onSaved: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    val currentName by session.userNameFlow.collectAsState(initial = null)
    val currentMobile by session.userMobileFlow.collectAsState(initial = null)
    var name by remember { mutableStateOf("") }
    var mobile by remember { mutableStateOf("") }
    var initialized by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }

    LaunchedEffect(currentName, currentMobile) {
        if (!initialized) {
            name = currentName ?: ""
            mobile = currentMobile ?: ""
            initialized = true
        }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("Edit Profile", onBack)
        Column(Modifier.padding(20.dp)) {
            if (error != null) Text(error ?: "", color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(bottom = 10.dp))
            OutlinedTextField(value = name, onValueChange = { name = it }, label = { Text("Full name") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(12.dp))
            OutlinedTextField(
                value = mobile,
                onValueChange = { if (it.length <= 10) mobile = it.filter { c -> c.isDigit() } },
                label = { Text("Mobile number") },
                singleLine = true,
                keyboardOptions = androidx.compose.foundation.text.KeyboardOptions(keyboardType = KeyboardType.Number),
                colors = fieldColors(),
                modifier = Modifier.fillMaxWidth(),
            )
            Spacer(Modifier.height(18.dp))
            PrimaryButton("Save Changes", loading = loading, onClick = {
                if (name.isBlank()) { error = "Name is required."; return@PrimaryButton }
                if (!mobile.matches(Regex("^[6-9]\\d{9}$"))) { error = "Please enter a valid 10-digit mobile number."; return@PrimaryButton }
                loading = true
                scope.launch {
                    val result = safeApiCall { api.completeProfile(CompleteProfileRequest(name, mobile)) }
                    loading = false
                    result.onSuccess {
                        if (it.user != null) {
                            scope.launch { session.updateUser(it.user); onSaved() }
                        } else error = it.error
                    }.onFailure { error = it.message }
                }
            })
        }
    }
}

/** Lists the user's registered vehicles with edit/delete, plus a way to add a new one. */
@Composable
fun ManageVehiclesScreen(session: Session, onBack: () -> Unit, onAddVehicle: () -> Unit, onEditVehicle: (Int) -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    var vehicles by remember { mutableStateOf<List<Vehicle>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }
    var refreshKey by remember { mutableStateOf(0) }

    LaunchedEffect(refreshKey) {
        loading = true
        safeApiCall { api.myVehicles() }
            .onSuccess { vehicles = it.vehicles; loading = false }
            .onFailure { error = it.message; loading = false }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("My Vehicles", onBack)
        Column(Modifier.padding(horizontal = 20.dp, vertical = 12.dp)) {
            PrimaryButton("+ Add a new vehicle", onClick = onAddVehicle)
        }
        if (loading) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }
            return@Column
        }
        if (error != null) { EmptyState(error ?: "Something went wrong."); return@Column }
        if (vehicles.isEmpty()) { EmptyState("You haven't registered any vehicles yet."); return@Column }
        LazyColumn(modifier = Modifier.fillMaxSize().padding(horizontal = 20.dp)) {
            items(vehicles) { v ->
                Card(
                    onClick = { onEditVehicle(v.id) },
                    shape = RoundedCornerShape(14.dp),
                    colors = CardDefaults.cardColors(containerColor = GbcSurface),
                    modifier = Modifier.fillMaxWidth().padding(vertical = 6.dp),
                ) {
                    Column(Modifier.padding(14.dp)) {
                        val title = if (v.car_name.isNullOrBlank()) v.vehicle_number else "${v.car_name} (${v.vehicle_number})"
                        Text(title, color = GbcTextDark, fontWeight = FontWeight.Bold, fontSize = 15.sp)
                        Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.padding(top = 4.dp)) {
                            Text("${v.category_seats}-Seater", color = GbcMuted, fontSize = 13.sp)
                            Spacer(Modifier.width(8.dp))
                            com.gobycab.app.ui.components.StatusPill(v.status)
                        }
                        if (v.status == "rejected" && !v.rejection_reason.isNullOrBlank()) {
                            Text("Reason: ${v.rejection_reason}", color = GbcMuted, fontSize = 12.sp, modifier = Modifier.padding(top = 2.dp))
                        }
                    }
                }
            }
        }
    }
}

/** Edit (or delete) one vehicle's details. */
@Composable
fun EditVehicleScreen(session: Session, vehicleId: Int, onBack: () -> Unit, onSaved: () -> Unit, onDeleted: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    var loaded by remember { mutableStateOf(false) }
    var vehicleNumber by remember { mutableStateOf("") }
    var carName by remember { mutableStateOf("") }
    var categories by remember { mutableStateOf<List<com.gobycab.app.data.VehicleCategory>>(emptyList()) }
    var category by remember { mutableStateOf(0) }
    var error by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }
    var showDeleteConfirm by remember { mutableStateOf(false) }

    LaunchedEffect(vehicleId) {
        safeApiCall { api.myVehicles() }.onSuccess { resp ->
            resp.vehicles.find { it.id == vehicleId }?.let { v ->
                vehicleNumber = v.vehicle_number
                carName = v.car_name ?: ""
                category = v.category_seats
            }
            loaded = true
        }.onFailure { error = it.message; loaded = true }
        safeApiCall { api.vehicleCategories() }.onSuccess { resp ->
            // Keep the vehicle's current category selectable even if admin
            // has since disabled it, so an older vehicle can still be edited.
            categories = if (resp.categories.any { it.seats == category }) {
                resp.categories
            } else {
                resp.categories + com.gobycab.app.data.VehicleCategory(category, "$category-Seater")
            }
        }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        TopBarRow("Edit Vehicle", onBack)
        if (!loaded) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }
            return@Column
        }
        Column(Modifier.padding(20.dp)) {
            OutlinedTextField(value = vehicleNumber, onValueChange = { vehicleNumber = it.uppercase() }, label = { Text("Vehicle number") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(10.dp))
            OutlinedTextField(value = carName, onValueChange = { if (it.length <= 60) carName = it }, label = { Text("Car name (e.g. Maruti Suzuki Ertiga)") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(10.dp))
            Text("Car category", color = GbcMuted, fontSize = 12.sp)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp), modifier = Modifier.padding(top = 4.dp)) {
                categories.forEach { c -> ChoiceChipPublic(c.label, category == c.seats) { category = c.seats } }
            }
            Spacer(Modifier.height(16.dp))
            if (error != null) Text(error ?: "", color = MaterialTheme.colorScheme.error)
            PrimaryButton("Save Changes", loading = loading, onClick = {
                if (vehicleNumber.isBlank()) { error = "Vehicle number is required."; return@PrimaryButton }
                if (carName.isBlank()) { error = "Car name is required."; return@PrimaryButton }
                loading = true
                scope.launch {
                    val result = safeApiCall { api.updateVehicle(UpdateVehicleRequest(vehicleId, vehicleNumber, carName, category)) }
                    loading = false
                    result.onSuccess { onSaved() }.onFailure { error = it.message }
                }
            })
            Spacer(Modifier.height(14.dp))
            TextButton(onClick = { showDeleteConfirm = true }) {
                Text("Delete this vehicle", color = MaterialTheme.colorScheme.error)
            }
        }
    }

    if (showDeleteConfirm) {
        AlertDialog(
            onDismissRequest = { showDeleteConfirm = false },
            title = { Text("Delete vehicle?") },
            text = { Text("This cannot be undone.") },
            confirmButton = {
                TextButton(onClick = {
                    showDeleteConfirm = false
                    scope.launch {
                        val result = safeApiCall { api.deleteVehicle(DeleteVehicleRequest(vehicleId)) }
                        result.onSuccess { onDeleted() }.onFailure { error = it.message }
                    }
                }) { Text("Delete", color = MaterialTheme.colorScheme.error) }
            },
            dismissButton = { TextButton(onClick = { showDeleteConfirm = false }) { Text("Cancel") } },
        )
    }
}

@Composable
private fun ChoiceChipPublic(label: String, selected: Boolean, onClick: () -> Unit) {
    Box(
        modifier = Modifier
            .background(if (selected) GbcYellow else GbcSurface, RoundedCornerShape(20.dp))
            .clickable(onClick = onClick)
            .padding(horizontal = 14.dp, vertical = 8.dp),
    ) {
        Text(
            label,
            color = if (selected) androidx.compose.ui.graphics.Color.Black else GbcTextDark,
            fontWeight = FontWeight.SemiBold,
            fontSize = 13.sp,
        )
    }
}
