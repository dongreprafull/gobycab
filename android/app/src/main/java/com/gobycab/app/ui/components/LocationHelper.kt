package com.gobycab.app.ui.components

import android.Manifest
import android.content.pm.PackageManager
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.MyLocation
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.unit.dp
import androidx.core.content.ContextCompat
import com.gobycab.app.data.NominatimClient
import com.gobycab.app.ui.theme.GbcTextDark
import com.gobycab.app.ui.theme.GbcYellow
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.Priority
import kotlinx.coroutines.launch
import kotlinx.coroutines.tasks.await
import org.osmdroid.util.GeoPoint

/**
 * Small "Use current location" text button. On tap it asks for location
 * permission if needed, fetches the device's last/fresh GPS fix via Fused
 * Location, reverse-geocodes it to a city name (free Nominatim), and reports
 * both the city name and the GeoPoint back to the caller -- best-effort,
 * silently reports an error string if location or geocoding fails.
 */
@Composable
fun UseCurrentLocationButton(
    modifier: Modifier = Modifier,
    onResolved: (cityName: String, point: GeoPoint) -> Unit,
    onError: (String) -> Unit = {},
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var loading by remember { mutableStateOf(false) }

    fun fetchLocation() {
        loading = true
        scope.launch {
            try {
                val fused = LocationServices.getFusedLocationProviderClient(context)
                val hasFine = ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
                val hasCoarse = ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED
                if (!hasFine && !hasCoarse) {
                    loading = false
                    onError("Location permission is required.")
                    return@launch
                }
                val location = fused.getCurrentLocation(Priority.PRIORITY_BALANCED_POWER_ACCURACY, null).await()
                if (location == null) {
                    loading = false
                    onError("Could not get your location. Please turn on GPS and try again.")
                    return@launch
                }
                val point = GeoPoint(location.latitude, location.longitude)
                val nominatim = NominatimClient.get()
                val result = runCatching { nominatim.reverse(location.latitude, location.longitude) }.getOrNull()
                val label = result?.address?.bestLabel() ?: result?.display_name
                loading = false
                if (label != null) onResolved(label, point) else onError("Could not determine the city for your location.")
            } catch (e: SecurityException) {
                loading = false
                onError("Location permission is required.")
            } catch (e: Exception) {
                loading = false
                onError(e.message ?: "Could not fetch your location.")
            }
        }
    }

    val permissionLauncher = androidx.activity.compose.rememberLauncherForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions(),
    ) { granted ->
        if (granted.values.any { it }) fetchLocation() else onError("Location permission is required.")
    }

    TextButton(
        onClick = {
            val hasFine = ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED
            val hasCoarse = ContextCompat.checkSelfPermission(context, Manifest.permission.ACCESS_COARSE_LOCATION) == PackageManager.PERMISSION_GRANTED
            if (hasFine || hasCoarse) {
                fetchLocation()
            } else {
                permissionLauncher.launch(arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION))
            }
        },
        modifier = modifier,
    ) {
        if (loading) {
            CircularProgressIndicator(modifier = Modifier.padding(end = 6.dp).size(14.dp), color = GbcYellow, strokeWidth = 2.dp)
        } else {
            Icon(Icons.Filled.MyLocation, contentDescription = null, tint = GbcYellow, modifier = Modifier.size(16.dp))
        }
        Text(" Use current location", color = GbcTextDark)
    }
}

/** Debounced geocoding of a free-text city name into a GeoPoint, for live map previews. */
suspend fun geocodeCity(city: String): GeoPoint? {
    if (city.isBlank()) return null
    val nominatim = NominatimClient.get()
    return runCatching { nominatim.search("$city, India") }.getOrNull()?.firstOrNull()?.let {
        GeoPoint(it.lat.toDouble(), it.lon.toDouble())
    }
}
