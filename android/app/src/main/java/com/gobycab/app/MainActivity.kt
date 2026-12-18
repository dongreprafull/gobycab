package com.gobycab.app

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.material3.Surface
import androidx.compose.ui.Modifier
import com.gobycab.app.auth.FacebookAuthManager
import com.gobycab.app.data.Session
import com.gobycab.app.ui.nav.GoByCabNavHost
import com.gobycab.app.ui.theme.GoByCabTheme

class MainActivity : ComponentActivity() {
    // Facebook's login SDK still uses the classic onActivityResult contract;
    // this forwards the result back to whichever callback the login screen
    // registered just before starting the flow.
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: android.content.Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        FacebookAuthManager.callbackManager.onActivityResult(requestCode, resultCode, data)
    }

    @OptIn(androidx.compose.foundation.layout.ExperimentalLayoutApi::class)
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // Status bar sits on top of the app's black brand strip, so keep its icons light.
        enableEdgeToEdge(statusBarStyle = androidx.activity.SystemBarStyle.dark(android.graphics.Color.TRANSPARENT))
        // osmdroid tile cache -> app-private cache dir, so it needs no storage permission.
        org.osmdroid.config.Configuration.getInstance().apply {
            osmdroidBasePath = applicationContext.cacheDir
            osmdroidTileCache = java.io.File(applicationContext.cacheDir, "osmdroid_tiles").apply { mkdirs() }
            userAgentValue = applicationContext.packageName
        }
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
