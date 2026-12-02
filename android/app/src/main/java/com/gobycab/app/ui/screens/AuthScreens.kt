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
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.DirectionsCar
import androidx.compose.material.icons.filled.Group
import androidx.compose.material.icons.filled.Person
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedTextFieldDefaults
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
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.gobycab.app.data.ApiClient
import com.gobycab.app.data.CompleteProfileRequest
import com.gobycab.app.data.OtpSendRequest
import com.gobycab.app.data.OtpVerifyRequest
import com.gobycab.app.data.Session
import com.gobycab.app.data.safeApiCall
import com.gobycab.app.ui.components.PrimaryButton
import com.gobycab.app.ui.theme.GbcBg
import com.gobycab.app.ui.theme.GbcBlack
import com.gobycab.app.ui.theme.GbcMuted
import com.gobycab.app.ui.theme.GbcTextDark
import com.gobycab.app.ui.theme.GbcYellow
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import androidx.compose.ui.platform.LocalContext

@Composable
fun SplashScreen(session: Session, onDone: (loggedIn: Boolean) -> Unit) {
    LaunchedEffect(Unit) {
        val token = session.currentToken()
        delay(900)
        onDone(!token.isNullOrBlank())
    }
    Box(
        modifier = Modifier.fillMaxSize().background(GbcBg),
        contentAlignment = Alignment.Center,
    ) {
        Column(horizontalAlignment = Alignment.CenterHorizontally) {
            androidx.compose.foundation.Image(
                painter = androidx.compose.ui.res.painterResource(com.gobycab.app.R.drawable.logo_gobycab),
                contentDescription = "GoByCab",
                modifier = Modifier.size(180.dp),
            )
            Spacer(Modifier.height(10.dp))
            Text("Book Seats in Verified Tourist Cabs", color = GbcTextDark, fontSize = 14.sp)
        }
    }
}

@Composable
fun OnboardingScreen(onNext: () -> Unit) {
    Box(modifier = Modifier.fillMaxSize().background(GbcBg).padding(28.dp)) {
        Column(modifier = Modifier.fillMaxSize(), verticalArrangement = Arrangement.Center, horizontalAlignment = Alignment.CenterHorizontally) {
            Icon(Icons.Filled.DirectionsCar, contentDescription = null, tint = GbcYellow, modifier = Modifier.size(90.dp))
            Spacer(Modifier.height(24.dp))
            Text("Travel Together,\nSave More", color = GbcTextDark, fontSize = 26.sp, fontWeight = FontWeight.Bold, textAlign = androidx.compose.ui.text.style.TextAlign.Center)
            Spacer(Modifier.height(16.dp))
            listOf("Verified Tourist Vehicles", "Comfortable & Safe Travel", "No Booking Fee for Passengers").forEach {
                Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.padding(vertical = 4.dp)) {
                    Text("✓ ", color = GbcYellow, fontWeight = FontWeight.Bold)
                    Text(it, color = GbcMuted)
                }
            }
            Spacer(Modifier.height(32.dp))
            PrimaryButton("Next", onClick = onNext)
        }
    }
}

@Composable
fun RoleScreen(onPassenger: () -> Unit, onOperator: () -> Unit) {
    Box(modifier = Modifier.fillMaxSize().background(GbcBg).padding(24.dp), contentAlignment = Alignment.Center) {
        Column(modifier = Modifier.fillMaxWidth()) {
            androidx.compose.foundation.Image(
                painter = androidx.compose.ui.res.painterResource(com.gobycab.app.R.drawable.logo_gobycab),
                contentDescription = "GoByCab",
                modifier = Modifier.size(90.dp).padding(bottom = 10.dp),
            )
            Text("Choose Role", color = GbcTextDark, fontSize = 24.sp, fontWeight = FontWeight.Bold)
            Spacer(Modifier.height(20.dp))
            RoleCard("Passenger", "Book seats & travel", Icons.Filled.Group, onPassenger)
            Spacer(Modifier.height(14.dp))
            RoleCard("Operator", "List trips & fill seats", Icons.Filled.Person, onOperator)
        }
    }
}

@Composable
private fun RoleCard(title: String, subtitle: String, icon: androidx.compose.ui.graphics.vector.ImageVector, onClick: () -> Unit) {
    Card(
        onClick = onClick,
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        border = androidx.compose.foundation.BorderStroke(1.dp, Color(0xFFEEEEEE)),
        colors = CardDefaults.cardColors(containerColor = Color.White),
    ) {
        Row(modifier = Modifier.fillMaxWidth().padding(18.dp), verticalAlignment = Alignment.CenterVertically) {
            Box(modifier = Modifier.size(46.dp).background(GbcYellow, CircleShape), contentAlignment = Alignment.Center) {
                Icon(icon, contentDescription = null, tint = GbcTextDark)
            }
            Spacer(Modifier.width(14.dp))
            Column {
                Text(title, color = GbcTextDark, fontWeight = FontWeight.Bold, fontSize = 16.sp)
                Text(subtitle, color = GbcMuted, fontSize = 13.sp)
            }
        }
    }
}

@Composable
fun LoginScreen(session: Session, onLoggedIn: (needsProfile: Boolean) -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()

    var step by remember { mutableStateOf("mobile") } // mobile | otp
    var mobile by remember { mutableStateOf("") }
    var otp by remember { mutableStateOf("") }
    var devOtp by remember { mutableStateOf<String?>(null) }
    var error by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }

    Box(modifier = Modifier.fillMaxSize().background(GbcBg).padding(24.dp), contentAlignment = Alignment.Center) {
        Column(modifier = Modifier.fillMaxWidth()) {
            Text("Login", color = GbcTextDark, fontSize = 26.sp, fontWeight = FontWeight.ExtraBold)
            Text(
                if (step == "mobile") "Enter your mobile number to continue" else "Enter OTP sent to +91 $mobile",
                color = GbcMuted, fontSize = 14.sp, modifier = Modifier.padding(top = 6.dp, bottom = 20.dp)
            )

            if (error != null) {
                Text(error ?: "", color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(bottom = 10.dp))
            }

            if (step == "mobile") {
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
                PrimaryButton("Get OTP", loading = loading, onClick = {
                    error = null
                    if (!mobile.matches(Regex("^[6-9]\\d{9}$"))) {
                        error = "Please enter a valid 10-digit mobile number."
                        return@PrimaryButton
                    }
                    loading = true
                    scope.launch {
                        val result = safeApiCall { api.sendOtp(OtpSendRequest(mobile)) }
                        loading = false
                        result.onSuccess {
                            devOtp = it.dev_otp
                            step = "otp"
                        }.onFailure { error = it.message }
                    }
                })
            } else {
                OutlinedTextField(
                    value = otp,
                    onValueChange = { if (it.length <= 6) otp = it.filter { c -> c.isDigit() } },
                    label = { Text("OTP") },
                    singleLine = true,
                    keyboardOptions = androidx.compose.foundation.text.KeyboardOptions(keyboardType = KeyboardType.Number),
                    colors = fieldColors(),
                    modifier = Modifier.fillMaxWidth(),
                )
                if (devOtp != null) {
                    Text("DEV MODE — OTP: $devOtp", color = GbcTextDark, fontSize = 12.sp, modifier = Modifier.padding(top = 8.dp))
                }
                Spacer(Modifier.height(18.dp))
                PrimaryButton("Verify & Continue", loading = loading, onClick = {
                    error = null
                    loading = true
                    scope.launch {
                        val result = safeApiCall { api.verifyOtp(OtpVerifyRequest(mobile, otp)) }
                        loading = false
                        result.onSuccess { resp ->
                            if (resp.token != null && resp.user != null) {
                                scope.launch {
                                    session.save(resp.token, resp.user)
                                    onLoggedIn(!resp.user.profile_complete)
                                }
                            } else {
                                error = resp.error ?: "Incorrect or expired OTP."
                            }
                        }.onFailure { error = it.message }
                    }
                })
            }
        }
    }
}

@Composable
fun CompleteProfileScreen(session: Session, onDone: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    var name by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var error by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }

    Box(modifier = Modifier.fillMaxSize().background(GbcBg).padding(24.dp), contentAlignment = Alignment.Center) {
        Column(modifier = Modifier.fillMaxWidth()) {
            Text("Complete your profile", color = GbcTextDark, fontSize = 22.sp, fontWeight = FontWeight.Bold)
            Spacer(Modifier.height(18.dp))
            if (error != null) Text(error ?: "", color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(bottom = 10.dp))
            OutlinedTextField(value = name, onValueChange = { name = it }, label = { Text("Full name") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(12.dp))
            OutlinedTextField(value = email, onValueChange = { email = it }, label = { Text("Email (optional)") }, singleLine = true, colors = fieldColors(), modifier = Modifier.fillMaxWidth())
            Spacer(Modifier.height(18.dp))
            PrimaryButton("Save & Continue", loading = loading, onClick = {
                if (name.isBlank()) { error = "Name is required."; return@PrimaryButton }
                loading = true
                scope.launch {
                    val result = safeApiCall { api.completeProfile(CompleteProfileRequest(name, email.ifBlank { null })) }
                    loading = false
                    result.onSuccess {
                        if (it.user != null) {
                            scope.launch { session.updateUser(it.user); onDone() }
                        } else error = it.error
                    }.onFailure { error = it.message }
                }
            })
        }
    }
}

@Composable
fun fieldColors() = OutlinedTextFieldDefaults.colors(
    focusedBorderColor = GbcYellow,
    unfocusedBorderColor = GbcMuted,
    focusedLabelColor = GbcYellow,
    unfocusedLabelColor = GbcMuted,
    focusedTextColor = GbcTextDark,
    unfocusedTextColor = GbcTextDark,
    cursorColor = GbcYellow,
)
