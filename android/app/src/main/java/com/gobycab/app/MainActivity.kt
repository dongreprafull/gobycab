package com.gobycab.app

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.material3.Surface
import androidx.compose.ui.Modifier
import com.gobycab.app.data.Session
import com.gobycab.app.ui.nav.GoByCabNavHost
import com.gobycab.app.ui.theme.GoByCabTheme

class MainActivity : ComponentActivity() {
    @OptIn(androidx.compose.foundation.layout.ExperimentalLayoutApi::class)
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        val session = Session(applicationContext)
        setContent {
            GoByCabTheme {
                Surface(modifier = Modifier.fillMaxSize()) {
                    GoByCabNavHost(session)
                }
            }
        }
    }
}
