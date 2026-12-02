package com.gobycab.app.ui.components

import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.DateRange
import androidx.compose.material.icons.filled.Schedule
import androidx.compose.material3.DatePicker
import androidx.compose.material3.DatePickerDialog
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TimePicker
import androidx.compose.material3.rememberDatePickerState
import androidx.compose.material3.rememberTimePickerState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcSurface
import com.gobycab.app.ui.theme.GbcTextDark
import com.gobycab.app.ui.theme.GbcYellow
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Locale

/** Read-only field that opens a Material3 date picker; writes back "YYYY-MM-DD". */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun DateField(label: String, value: String, onChange: (String) -> Unit) {
    var open by remember { mutableStateOf(false) }

    OutlinedTextField(
        value = value,
        onValueChange = {},
        readOnly = true,
        label = { Text(label) },
        trailingIcon = {
            IconButton(onClick = { open = true }) {
                Icon(Icons.Filled.DateRange, contentDescription = "Pick date", tint = GbcYellow)
            }
        },
        interactionSource = remember { MutableInteractionSource() }.also { source ->
            androidx.compose.runtime.LaunchedEffect(source) {
                source.interactions.collect {
                    if (it is androidx.compose.foundation.interaction.PressInteraction.Release) open = true
                }
            }
        },
        colors = com.gobycab.app.ui.screens.fieldColors(),
        modifier = Modifier.fillMaxWidth(),
    )

    if (open) {
        val today = Calendar.getInstance().apply {
            if (value.isNotBlank()) {
                runCatching { SimpleDateFormat("yyyy-MM-dd", Locale.US).parse(value) }.getOrNull()?.let { time = it }
            }
        }
        val state = rememberDatePickerState(initialSelectedDateMillis = today.timeInMillis)
        DatePickerDialog(
            onDismissRequest = { open = false },
            confirmButton = {
                TextButton(onClick = {
                    state.selectedDateMillis?.let { millis ->
                        val fmt = SimpleDateFormat("yyyy-MM-dd", Locale.US)
                        fmt.timeZone = java.util.TimeZone.getTimeZone("UTC")
                        onChange(fmt.format(java.util.Date(millis)))
                    }
                    open = false
                }) { Text("OK", color = GbcTextDark) }
            },
            dismissButton = { TextButton(onClick = { open = false }) { Text("Cancel", color = GbcMuted) } },
            colors = androidx.compose.material3.DatePickerDefaults.colors(containerColor = GbcSurface),
        ) {
            DatePicker(state = state, colors = androidx.compose.material3.DatePickerDefaults.colors(containerColor = GbcSurface))
        }
    }
}

/** Read-only field that opens a Material3 time picker; writes back "HH:MM" (24h). */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun TimeField(label: String, value: String, onChange: (String) -> Unit) {
    var open by remember { mutableStateOf(false) }

    OutlinedTextField(
        value = value,
        onValueChange = {},
        readOnly = true,
        label = { Text(label) },
        trailingIcon = {
            IconButton(onClick = { open = true }) {
                Icon(Icons.Filled.Schedule, contentDescription = "Pick time", tint = GbcYellow)
            }
        },
        interactionSource = remember { MutableInteractionSource() }.also { source ->
            androidx.compose.runtime.LaunchedEffect(source) {
                source.interactions.collect {
                    if (it is androidx.compose.foundation.interaction.PressInteraction.Release) open = true
                }
            }
        },
        colors = com.gobycab.app.ui.screens.fieldColors(),
        modifier = Modifier.fillMaxWidth(),
    )

    if (open) {
        val parts = value.split(":").mapNotNull { it.toIntOrNull() }
        val initHour = parts.getOrNull(0) ?: 9
        val initMinute = parts.getOrNull(1) ?: 0
        val state = rememberTimePickerState(initialHour = initHour, initialMinute = initMinute, is24Hour = true)
        androidx.compose.material3.AlertDialog(
            onDismissRequest = { open = false },
            containerColor = GbcSurface,
            title = { Text("Select time", color = com.gobycab.app.ui.theme.GbcTextDark) },
            text = { TimePicker(state = state) },
            confirmButton = {
                TextButton(onClick = {
                    onChange("%02d:%02d".format(state.hour, state.minute))
                    open = false
                }) { Text("OK", color = GbcTextDark) }
            },
            dismissButton = { TextButton(onClick = { open = false }) { Text("Cancel", color = GbcMuted) } },
        )
    }
}
