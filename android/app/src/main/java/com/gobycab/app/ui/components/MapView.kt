package com.gobycab.app.ui.components

import android.graphics.Color as AndroidColor
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.unit.dp
import androidx.compose.ui.viewinterop.AndroidView
import org.osmdroid.util.GeoPoint
import org.osmdroid.views.MapView
import org.osmdroid.views.overlay.Marker
import org.osmdroid.views.overlay.Polyline

/** A free OpenStreetMap view (osmdroid, no API key) showing a from/to route with two pins. */
@Composable
fun RouteMap(
    from: GeoPoint?,
    to: GeoPoint?,
    fromLabel: String,
    toLabel: String,
    modifier: Modifier = Modifier,
) {
    AndroidView(
        modifier = modifier.fillMaxWidth().height(220.dp).clip(RoundedCornerShape(16.dp)),
        factory = { ctx ->
            MapView(ctx).apply {
                setMultiTouchControls(true)
                controller.setZoom(5.0)
                controller.setCenter(GeoPoint(22.0, 79.0)) // India default
            }
        },
        update = { map ->
            map.overlays.clear()
            if (from != null) {
                val m = Marker(map)
                m.position = from
                m.title = fromLabel
                map.overlays.add(m)
            }
            if (to != null) {
                val m = Marker(map)
                m.position = to
                m.title = toLabel
                map.overlays.add(m)
            }
            if (from != null && to != null) {
                val line = Polyline(map)
                line.setPoints(listOf(from, to))
                line.outlinePaint.color = AndroidColor.parseColor("#FFC107")
                line.outlinePaint.strokeWidth = 6f
                map.overlays.add(line)

                val midLat = (from.latitude + to.latitude) / 2
                val midLon = (from.longitude + to.longitude) / 2
                map.controller.setCenter(GeoPoint(midLat, midLon))
                val latSpan = kotlin.math.abs(from.latitude - to.latitude)
                val lonSpan = kotlin.math.abs(from.longitude - to.longitude)
                val span = kotlin.math.max(latSpan, lonSpan)
                val zoom = when {
                    span > 10 -> 4.5
                    span > 4 -> 6.0
                    span > 1 -> 8.0
                    span > 0.2 -> 10.0
                    else -> 12.0
                }
                map.controller.setZoom(zoom)
            } else if (from != null) {
                map.controller.setCenter(from)
                map.controller.setZoom(10.0)
            }
            map.invalidate()
        },
    )
}
