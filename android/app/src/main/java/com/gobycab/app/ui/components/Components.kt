package com.gobycab.app.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.gobycab.app.ui.theme.GbcBlack
import com.gobycab.app.ui.theme.GbcGreen
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcSurface
import com.gobycab.app.ui.theme.GbcYellow

@Composable
fun PrimaryButton(text: String, modifier: Modifier = Modifier, enabled: Boolean = true, loading: Boolean = false, onClick: () -> Unit) {
    Button(
        onClick = onClick,
        enabled = enabled && !loading,
        modifier = modifier.fillMaxWidth().height(50.dp),
        shape = RoundedCornerShape(12.dp),
        colors = ButtonDefaults.buttonColors(containerColor = GbcYellow, contentColor = GbcBlack, disabledContainerColor = GbcYellow.copy(alpha = 0.4f)),
    ) {
        if (loading) {
            CircularProgressIndicator(modifier = Modifier.size(20.dp), color = GbcBlack, strokeWidth = 2.dp)
        } else {
            Text(text, fontWeight = FontWeight.Bold, fontSize = 15.sp)
        }
    }
}

@Composable
fun SecondaryButton(text: String, modifier: Modifier = Modifier, onClick: () -> Unit) {
    OutlinedButton(
        onClick = onClick,
        modifier = modifier.fillMaxWidth().height(50.dp),
        shape = RoundedCornerShape(12.dp),
        border = androidx.compose.foundation.BorderStroke(1.dp, Color(0xFFDDDDDD)),
        colors = ButtonDefaults.outlinedButtonColors(containerColor = Color.White, contentColor = com.gobycab.app.ui.theme.GbcTextDark),
    ) {
        Text(text, fontWeight = FontWeight.SemiBold)
    }
}

@Composable
fun SectionCard(modifier: Modifier = Modifier, content: @Composable ColumnScopeAlias.() -> Unit) {
    Column(
        modifier = modifier
            .fillMaxWidth()
            .background(GbcSurface, RoundedCornerShape(16.dp))
            .padding(16.dp),
        content = content,
    )
}

typealias ColumnScopeAlias = androidx.compose.foundation.layout.ColumnScope

@Composable
fun AcBadge(acType: String) {
    val isAc = acType == "AC"
    Box(
        modifier = Modifier
            .background(if (isAc) GbcYellow else Color(0xFFECECEC), RoundedCornerShape(20.dp))
            .padding(horizontal = 10.dp, vertical = 3.dp)
    ) {
        Text(
            if (isAc) "AC" else "NON-AC",
            color = if (isAc) GbcBlack else GbcMuted,
            fontSize = 11.sp,
            fontWeight = FontWeight.Bold,
        )
    }
}

@Composable
fun StatusPill(status: String) {
    val color = when (status) {
        "completed", "accepted" -> GbcGreen
        "cancelled", "rejected" -> MaterialTheme.colorScheme.error
        else -> GbcYellow
    }
    Box(
        modifier = Modifier.background(color.copy(alpha = 0.18f), RoundedCornerShape(20.dp)).padding(horizontal = 10.dp, vertical = 4.dp)
    ) {
        Text(status.replaceFirstChar { it.uppercase() }, color = color, fontSize = 11.sp, fontWeight = FontWeight.Bold)
    }
}

@Composable
fun SeatChip(label: String, available: Boolean, selected: Boolean, onClick: () -> Unit) {
    val bg = when {
        !available -> Color(0xFFE0E0E0)
        selected -> GbcYellow
        else -> GbcBlack
    }
    val border = when {
        !available -> Color(0xFFCCCCCC)
        selected -> GbcYellow
        else -> GbcYellow
    }
    val textColor = when {
        !available -> GbcMuted
        selected -> GbcBlack
        else -> GbcYellow
    }
    Box(
        modifier = Modifier
            .size(54.dp)
            .background(bg, RoundedCornerShape(10.dp))
            .border(2.dp, border, RoundedCornerShape(10.dp))
            .then(if (available) Modifier.clickable(onClick = onClick) else Modifier),
        contentAlignment = Alignment.Center,
    ) {
        Text(label, color = textColor, fontWeight = FontWeight.Bold)
    }
}

@Composable
fun EmptyState(message: String) {
    Box(modifier = Modifier.fillMaxWidth().padding(32.dp), contentAlignment = Alignment.Center) {
        Text(message, color = GbcMuted, textAlign = androidx.compose.ui.text.style.TextAlign.Center)
    }
}

@Composable
fun SuccessTick(size: Int = 72) {
    Icon(Icons.Filled.CheckCircle, contentDescription = null, tint = GbcGreen, modifier = Modifier.size(size.dp))
}
