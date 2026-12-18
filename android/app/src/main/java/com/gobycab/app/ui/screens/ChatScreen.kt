package com.gobycab.app.ui.screens

import android.content.Intent
import android.net.Uri
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.navigationBarsPadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Call
import androidx.compose.material.icons.filled.Send
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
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
import com.gobycab.app.data.BookingIdRequest
import com.gobycab.app.data.ChatMessage
import com.gobycab.app.data.RespondPhoneRequest
import com.gobycab.app.data.SendMessageRequest
import com.gobycab.app.data.Session
import com.gobycab.app.data.safeApiCall
import com.gobycab.app.ui.components.EmptyState
import com.gobycab.app.ui.components.PrimaryButton
import com.gobycab.app.ui.theme.GbcBg
import com.gobycab.app.ui.theme.GbcBlack
import com.gobycab.app.ui.theme.GbcGreen
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcSurface
import com.gobycab.app.ui.theme.GbcTextDark
import com.gobycab.app.ui.theme.GbcYellow
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

@Composable
fun ChatScreen(session: Session, bookingId: Int, onBack: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    val listState = rememberLazyListState()

    var messages by remember { mutableStateOf<List<ChatMessage>>(emptyList()) }
    var phoneStatus by remember { mutableStateOf("none") }
    var requestedByMe by remember { mutableStateOf(false) }
    var canRespond by remember { mutableStateOf(false) }
    var otherMobile by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(true) }
    var input by remember { mutableStateOf("") }
    var error by remember { mutableStateOf<String?>(null) }

    suspend fun reload(scrollToEnd: Boolean = false) {
        val result = safeApiCall { api.chatThread(bookingId) }
        result.onSuccess {
            messages = it.messages
            phoneStatus = it.phone_status
            requestedByMe = it.phone_requested_by_me
            canRespond = it.can_respond
            otherMobile = it.other_mobile
            loading = false
            if (scrollToEnd && messages.isNotEmpty()) listState.animateScrollToItem(messages.size - 1)
        }.onFailure { error = it.message; loading = false }
    }

    // Initial load, then light polling so both sides see new messages/approvals.
    LaunchedEffect(bookingId) {
        reload(scrollToEnd = true)
        while (true) {
            delay(4000)
            reload()
        }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg).imePadding().navigationBarsPadding()) {
        TopBarRow("Chat", onBack)

        when (phoneStatus) {
            "approved" -> otherMobile?.let { number ->
                PhoneCard(number) {
                    context.startActivity(Intent(Intent.ACTION_DIAL, Uri.parse("tel:$number")))
                }
            }
            "requested" -> if (canRespond) {
                PhoneRequestCard(
                    onApprove = { scope.launch { safeApiCall { api.respondPhone(RespondPhoneRequest(bookingId, true)) }; reload() } },
                    onDecline = { scope.launch { safeApiCall { api.respondPhone(RespondPhoneRequest(bookingId, false)) }; reload() } },
                )
            } else if (requestedByMe) {
                Box(Modifier.fillMaxWidth().padding(12.dp)) {
                    Text("Phone number request sent, waiting for approval.", color = GbcMuted, fontSize = 12.sp)
                }
            }
            "none", "declined" -> Box(Modifier.fillMaxWidth().padding(12.dp)) {
                PrimaryButton("Request Phone Number", onClick = {
                    scope.launch { safeApiCall { api.requestPhone(BookingIdRequest(bookingId)) }; reload() }
                })
            }
        }

        when {
            loading -> Box(Modifier.weight(1f).fillMaxWidth(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }
            error != null && messages.isEmpty() -> Box(Modifier.weight(1f)) { EmptyState(error ?: "") }
            else -> LazyColumn(state = listState, modifier = Modifier.weight(1f).fillMaxWidth().padding(horizontal = 12.dp)) {
                items(messages) { m -> MessageBubble(m); Spacer(Modifier.height(8.dp)) }
            }
        }

        Row(modifier = Modifier.fillMaxWidth().padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
            OutlinedTextField(
                value = input,
                onValueChange = { input = it },
                placeholder = { Text("Type a message...") },
                colors = fieldColors(),
                modifier = Modifier.weight(1f),
            )
            Spacer(Modifier.width(8.dp))
            IconButton(onClick = {
                val text = input.trim()
                if (text.isNotEmpty()) {
                    input = ""
                    scope.launch {
                        safeApiCall { api.sendMessage(SendMessageRequest(bookingId, text)) }
                        reload(scrollToEnd = true)
                    }
                }
            }) {
                Icon(Icons.Filled.Send, contentDescription = "Send", tint = GbcYellow)
            }
        }
    }
}

@Composable
private fun PhoneCard(number: String, onCall: () -> Unit) {
    Card(shape = RoundedCornerShape(12.dp), colors = CardDefaults.cardColors(containerColor = GbcGreen.copy(alpha = 0.15f)), modifier = Modifier.fillMaxWidth().padding(12.dp)) {
        Row(Modifier.padding(14.dp).fillMaxWidth(), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.SpaceBetween) {
            Column {
                Text("Number shared", color = GbcMuted, fontSize = 11.sp)
                Text(number, color = GbcTextDark, fontWeight = FontWeight.Bold, fontSize = 16.sp)
            }
            IconButton(onClick = onCall) {
                Box(modifier = Modifier.background(GbcGreen, RoundedCornerShape(50)).padding(10.dp)) {
                    Icon(Icons.Filled.Call, contentDescription = "Call", tint = Color.Black)
                }
            }
        }
    }
}

@Composable
private fun PhoneRequestCard(onApprove: () -> Unit, onDecline: () -> Unit) {
    Card(shape = RoundedCornerShape(12.dp), colors = CardDefaults.cardColors(containerColor = GbcSurface), modifier = Modifier.fillMaxWidth().padding(12.dp)) {
        Column(Modifier.padding(14.dp)) {
            Text("The other user has requested your phone number.", color = GbcTextDark, fontSize = 13.sp)
            Spacer(Modifier.height(8.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                Box(modifier = Modifier.weight(1f)) { PrimaryButton("Approve", onClick = onApprove) }
                Box(modifier = Modifier.weight(1f)) {
                    androidx.compose.material3.OutlinedButton(onClick = onDecline, modifier = Modifier.fillMaxWidth().height(50.dp), shape = RoundedCornerShape(12.dp)) {
                        Text("Decline", color = GbcMuted)
                    }
                }
            }
        }
    }
}

@Composable
private fun MessageBubble(m: ChatMessage) {
    val alignment = if (m.from_me) Alignment.CenterEnd else Alignment.CenterStart
    val bg = if (m.from_me) GbcYellow else GbcSurface
    val textColor = if (m.from_me) Color.Black else GbcTextDark

    Box(modifier = Modifier.fillMaxWidth(), contentAlignment = alignment) {
        when (m.kind) {
            "text" -> Box(
                modifier = Modifier
                    .widthIn(max = 280.dp)
                    .background(bg, RoundedCornerShape(14.dp))
                    .padding(horizontal = 14.dp, vertical = 10.dp),
            ) {
                Text(m.message ?: "", color = textColor, fontSize = 14.sp)
            }
            "phone_request" -> SystemNote("${if (m.from_me) "You" else m.sender_name} requested the phone number")
            "phone_approved" -> SystemNote("${if (m.from_me) "You" else m.sender_name} approved the phone number request")
            "phone_declined" -> SystemNote("${if (m.from_me) "You" else m.sender_name} declined the phone number request")
        }
    }
}

@Composable
private fun SystemNote(text: String) {
    Box(modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp), contentAlignment = Alignment.Center) {
        Text(text, color = GbcMuted, fontSize = 11.sp)
    }
}

/** "Inbox" tab -- every booking chat thread the current user is part of, newest activity first. */
@Composable
fun InboxScreen(session: com.gobycab.app.data.Session, onOpenChat: (Int) -> Unit) {
    val context = androidx.compose.ui.platform.LocalContext.current
    val api = remember { com.gobycab.app.data.ApiClient.get(context, session) }
    var threads by remember { mutableStateOf<List<com.gobycab.app.data.ChatThread>>(emptyList()) }
    var loading by remember { mutableStateOf(true) }
    var error by remember { mutableStateOf<String?>(null) }

    LaunchedEffect(Unit) {
        val result = com.gobycab.app.data.safeApiCall { api.chatInbox() }
        loading = false
        result.onSuccess { threads = it.threads }.onFailure { error = it.message }
    }

    Column(modifier = Modifier.fillMaxSize().background(GbcBg)) {
        Text("Inbox", color = GbcTextDark, fontSize = 20.sp, fontWeight = androidx.compose.ui.text.font.FontWeight.Bold, modifier = Modifier.padding(20.dp))
        when {
            loading -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator(color = GbcYellow) }
            error != null -> com.gobycab.app.ui.components.EmptyState(error ?: "Something went wrong.")
            threads.isEmpty() -> com.gobycab.app.ui.components.EmptyState("No conversations yet. Chats will appear here after a booking.")
            else -> LazyColumn(modifier = Modifier.padding(horizontal = 16.dp)) {
                items(threads) { t ->
                    Card(
                        onClick = { onOpenChat(t.booking_id) },
                        shape = RoundedCornerShape(14.dp),
                        colors = CardDefaults.cardColors(containerColor = com.gobycab.app.ui.theme.GbcSurface),
                        modifier = Modifier.fillMaxWidth().padding(bottom = 10.dp),
                    ) {
                        Column(Modifier.padding(14.dp)) {
                            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Text(t.other_name, color = GbcTextDark, fontWeight = androidx.compose.ui.text.font.FontWeight.Bold, fontSize = 15.sp)
                                    if (t.unread_count > 0) {
                                        Spacer(Modifier.width(6.dp))
                                        Box(
                                            modifier = Modifier
                                                .background(Color(0xFFE63946), RoundedCornerShape(50))
                                                .padding(horizontal = 6.dp, vertical = 2.dp),
                                        ) {
                                            Text(
                                                if (t.unread_count > 99) "99+" else t.unread_count.toString(),
                                                color = Color.White, fontSize = 10.sp, fontWeight = FontWeight.Bold,
                                            )
                                        }
                                    }
                                }
                                Text("${t.from_city} → ${t.to_city}", color = GbcMuted, fontSize = 11.sp)
                            }
                            if (t.last_message != null) {
                                Spacer(Modifier.height(4.dp))
                                Text(
                                    t.last_message, color = GbcMuted, fontSize = 13.sp, maxLines = 1,
                                    fontWeight = if (t.unread_count > 0) FontWeight.Bold else FontWeight.Normal,
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}
