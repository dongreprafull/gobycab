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
import android.app.Activity
import androidx.activity.ComponentActivity
import androidx.credentials.CredentialManager
import androidx.credentials.CustomCredential
import androidx.credentials.GetCredentialRequest
import androidx.credentials.exceptions.GetCredentialException
import com.facebook.CallbackManager
import com.facebook.FacebookCallback
import com.facebook.FacebookException
import com.facebook.login.LoginManager
import com.facebook.login.LoginResult
import com.google.android.libraries.identity.googleid.GetGoogleIdOption
import com.google.android.libraries.identity.googleid.GoogleIdTokenCredential
import com.gobycab.app.BuildConfig
import com.gobycab.app.auth.FacebookAuthManager
import com.gobycab.app.data.ApiClient
import com.gobycab.app.data.CompleteProfileRequest
import com.gobycab.app.data.FacebookLoginRequest
import com.gobycab.app.data.GoogleLoginRequest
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
    val activity = context as? Activity
    val componentActivity = context as? ComponentActivity
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    val credentialManager = remember { CredentialManager.create(context) }

    var error by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }

    fun finishLogin(token: String?, user: com.gobycab.app.data.User?, fallbackError: String?) {
        loading = false
        if (token != null && user != null) {
            scope.launch {
                session.save(token, user)
                onLoggedIn(!user.profile_complete)
            }
        } else {
            error = fallbackError ?: "Login failed, please try again."
        }
    }

    fun signInWithGoogle() {
        if (activity == null) return
        error = null
        loading = true
        val googleIdOption = GetGoogleIdOption.Builder()
            .setFilterByAuthorizedAccounts(false)
            .setServerClientId(BuildConfig.GOOGLE_WEB_CLIENT_ID)
            .build()
        val request = GetCredentialRequest.Builder().addCredentialOption(googleIdOption).build()
        scope.launch {
            try {
                val result = credentialManager.getCredential(activity, request)
                val credential = result.credential
                if (credential is CustomCredential && credential.type == GoogleIdTokenCredential.TYPE_GOOGLE_ID_TOKEN_CREDENTIAL) {
                    val idToken = GoogleIdTokenCredential.createFrom(credential.data).idToken
                    val apiResult = safeApiCall { api.googleLogin(GoogleLoginRequest(idToken)) }
                    apiResult.onSuccess { finishLogin(it.token, it.user, it.error) }
                        .onFailure { loading = false; error = it.message }
                } else {
                    loading = false
                    error = "Unexpected credential type from Google."
                }
            } catch (e: GetCredentialException) {
                loading = false
                // Surface the real reason instead of a generic message -- e.g. "no
                // Google account on this device", "user cancelled", or (if the
                // app's signing cert / SHA-1 isn't registered as an Android OAuth
                // client for this project) a not-verified style error.
                error = "Google sign-in failed: " + (e.message ?: e.javaClass.simpleName)
                android.util.Log.e("GoByCabAuth", "Google sign-in failed", e)
            }
        }
    }

    fun signInWithFacebook() {
        if (componentActivity == null) return
        error = null
        loading = true
        val callbackManager: CallbackManager = FacebookAuthManager.callbackManager
        LoginManager.getInstance().registerCallback(callbackManager, object : FacebookCallback<LoginResult> {
            override fun onSuccess(result: LoginResult) {
                val accessToken = result.accessToken.token
                scope.launch {
                    val apiResult = safeApiCall { api.facebookLogin(FacebookLoginRequest(accessToken)) }
                    apiResult.onSuccess { finishLogin(it.token, it.user, it.error) }
                        .onFailure { loading = false; error = it.message }
                }
            }
            override fun onCancel() { loading = false }
            override fun onError(error2: FacebookException) { loading = false; error = "Facebook sign-in failed." }
        })
        LoginManager.getInstance().logIn(componentActivity, callbackManager, listOf("email", "public_profile"))
    }

    Box(modifier = Modifier.fillMaxSize().background(GbcBg).padding(24.dp), contentAlignment = Alignment.Center) {
        Column(modifier = Modifier.fillMaxWidth()) {
            Text("Login", color = GbcTextDark, fontSize = 26.sp, fontWeight = FontWeight.ExtraBold)
            Text(
                "Continue with Google or Facebook to post a ride or book a seat.",
                color = GbcMuted, fontSize = 14.sp, modifier = Modifier.padding(top = 6.dp, bottom = 20.dp)
            )

            if (error != null) {
                Text(error ?: "", color = MaterialTheme.colorScheme.error, modifier = Modifier.padding(bottom = 10.dp))
            }

            PrimaryButton("Continue with Google", loading = loading, onClick = { signInWithGoogle() })
            Spacer(Modifier.height(12.dp))
            PrimaryButton("Continue with Facebook", loading = loading, onClick = { signInWithFacebook() })
        }
    }
}

@Composable
fun CompleteProfileScreen(session: Session, onDone: () -> Unit) {
    val context = LocalContext.current
    val api = remember { ApiClient.get(context, session) }
    val scope = rememberCoroutineScope()
    var name by remember { mutableStateOf("") }
    var mobile by remember { mutableStateOf("") }
    var error by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }

    Box(modifier = Modifier.fillMaxSize().background(GbcBg).padding(24.dp), contentAlignment = Alignment.Center) {
        Column(modifier = Modifier.fillMaxWidth()) {
            Text("Complete your profile", color = GbcTextDark, fontSize = 22.sp, fontWeight = FontWeight.Bold)
            Text(
                "Your mobile number so a driver/passenger can contact you.",
                color = GbcMuted, fontSize = 13.sp, modifier = Modifier.padding(top = 4.dp, bottom = 10.dp),
            )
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
            PrimaryButton("Save & Continue", loading = loading, onClick = {
                if (name.isBlank()) { error = "Name is required."; return@PrimaryButton }
                if (!mobile.matches(Regex("^[6-9]\\d{9}$"))) { error = "Please enter a valid 10-digit mobile number."; return@PrimaryButton }
                loading = true
                scope.launch {
                    val result = safeApiCall { api.completeProfile(CompleteProfileRequest(name, mobile)) }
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
