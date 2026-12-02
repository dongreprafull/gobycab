package com.gobycab.app.ui.components

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.text.BasicTextField
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.Icon
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.SolidColor
import androidx.compose.ui.layout.onGloballyPositioned
import androidx.compose.ui.platform.LocalDensity
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.window.PopupProperties
import com.gobycab.app.data.NominatimClient
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcTextDark
import com.gobycab.app.ui.theme.GbcYellow
import kotlinx.coroutines.delay
import org.osmdroid.util.GeoPoint

/** One Google-Maps-style autocomplete suggestion: a short label to show in the field
 * and fill it with, a fuller label to show in the dropdown row, and the resolved point. */
data class PlaceSuggestion(val shortLabel: String, val fullLabel: String, val point: GeoPoint)

/**
 * Debounced "as you type" place search against the free Nominatim geocoder, mirroring
 * Google Maps' autocomplete: waits for the person to pause typing, then fetches a handful
 * of matching places with coordinates attached so a tap can drop a precise pin.
 */
@Composable
private fun rememberPlaceSuggestions(query: String): List<PlaceSuggestion> {
    var suggestions by remember { mutableStateOf<List<PlaceSuggestion>>(emptyList()) }
    LaunchedEffect(query) {
        if (query.length < 3) {
            suggestions = emptyList()
            return@LaunchedEffect
        }
        delay(350)
        val results = runCatching { NominatimClient.get().search("$query, India", limit = 5) }.getOrNull().orEmpty()
        suggestions = results.mapNotNull { r ->
            val lat = r.lat.toDoubleOrNull()
            val lon = r.lon.toDoubleOrNull()
            val full = r.display_name
            if (lat == null || lon == null || full.isNullOrBlank()) null
            else {
                // Always fill the field with the CITY name, not the specific road/landmark --
                // ride search matches on city, so a precise pickup point inside, say, Pune must
                // still save and search as "Pune", even though the pin itself sits exactly
                // where the person picked.
                val city = r.address?.bestLabel() ?: full.substringBefore(",").trim().ifBlank { full }
                PlaceSuggestion(city, full, GeoPoint(lat, lon))
            }
        }
    }
    return suggestions
}

/** Compact, label-above-value field styled to match the Home search card's FROM/TO rows,
 * with a Google-Maps-style suggestions dropdown while typing. Picking a suggestion also
 * reports the resolved [GeoPoint] so a map pin can be dropped exactly on it. */
@Composable
fun PlaceAutocompleteRow(
    label: String,
    value: String,
    placeholder: String,
    onChange: (String) -> Unit,
    onPlaceSelected: (String, GeoPoint) -> Unit,
    modifier: Modifier = Modifier,
) {
    var expanded by remember { mutableStateOf(false) }
    var fieldWidthDp by remember { mutableStateOf(0.dp) }
    val density = LocalDensity.current
    val suggestions = rememberPlaceSuggestions(value)
    LaunchedEffect(suggestions) { expanded = suggestions.isNotEmpty() }

    Box(modifier) {
        Column(
            Modifier
                .padding(vertical = 8.dp)
                .onGloballyPositioned { fieldWidthDp = with(density) { it.size.width.toDp() } },
        ) {
            Text(label, color = GbcMuted, fontSize = 11.sp, fontWeight = androidx.compose.ui.text.font.FontWeight.Bold)
            BasicTextField(
                value = value,
                onValueChange = { expanded = false; onChange(it) },
                singleLine = true,
                textStyle = TextStyle(color = GbcTextDark, fontSize = 17.sp),
                cursorBrush = SolidColor(GbcYellow),
                decorationBox = { inner ->
                    if (value.isEmpty()) Text(placeholder, color = GbcMuted, fontSize = 17.sp)
                    inner()
                },
                modifier = Modifier.fillMaxWidth().padding(top = 2.dp),
            )
        }
        DropdownMenu(
            expanded = expanded,
            onDismissRequest = { expanded = false },
            properties = PopupProperties(focusable = false),
            modifier = Modifier.width(fieldWidthDp),
        ) {
            suggestions.forEach { s ->
                DropdownMenuItem(
                    leadingIcon = { Icon(Icons.Filled.LocationOn, contentDescription = null, tint = GbcMuted) },
                    text = { Text(s.fullLabel, color = GbcTextDark, fontSize = 13.sp, maxLines = 2) },
                    onClick = {
                        expanded = false
                        onChange(s.shortLabel)
                        onPlaceSelected(s.shortLabel, s.point)
                    },
                )
            }
        }
    }
}

/** Standard outlined text field (matches the Register Vehicle / Add Trip form style) with
 * the same Google-Maps-style suggestions dropdown. */
@Composable
fun OutlinedPlaceField(
    label: String,
    value: String,
    onChange: (String) -> Unit,
    onPlaceSelected: (String, GeoPoint) -> Unit,
    modifier: Modifier = Modifier,
) {
    var expanded by remember { mutableStateOf(false) }
    var fieldWidthDp by remember { mutableStateOf(0.dp) }
    val density = LocalDensity.current
    val suggestions = rememberPlaceSuggestions(value)
    LaunchedEffect(suggestions) { expanded = suggestions.isNotEmpty() }

    Box(modifier) {
        OutlinedTextField(
            value = value,
            onValueChange = { expanded = false; onChange(it) },
            label = { Text(label) },
            singleLine = true,
            colors = com.gobycab.app.ui.screens.fieldColors(),
            modifier = Modifier.fillMaxWidth().onGloballyPositioned { fieldWidthDp = with(density) { it.size.width.toDp() } },
        )
        DropdownMenu(
            expanded = expanded,
            onDismissRequest = { expanded = false },
            properties = PopupProperties(focusable = false),
            modifier = Modifier.width(fieldWidthDp),
        ) {
            suggestions.forEach { s ->
                DropdownMenuItem(
                    leadingIcon = { Icon(Icons.Filled.LocationOn, contentDescription = null, tint = GbcMuted) },
                    text = { Text(s.fullLabel, color = GbcTextDark, fontSize = 13.sp, maxLines = 2) },
                    onClick = {
                        expanded = false
                        onChange(s.shortLabel)
                        onPlaceSelected(s.shortLabel, s.point)
                    },
                )
            }
        }
    }
}
