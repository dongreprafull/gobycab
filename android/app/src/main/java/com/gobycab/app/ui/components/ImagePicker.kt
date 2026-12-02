package com.gobycab.app.ui.components

import android.net.Uri
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.platform.LocalContext
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import com.gobycab.app.ui.theme.GbcSurface
import com.gobycab.app.ui.theme.GbcTextDark
import java.io.File

/**
 * Shows a small "Take Photo" / "Choose from Gallery" chooser so photo/document uploads can
 * open the camera directly instead of only the gallery picker. Call the returned lambda
 * wherever the old GetContent launcher used to be launched; [onPicked] receives the resulting
 * JPEG file the same way the old gallery-only flow did.
 */
@Composable
fun rememberImagePicker(onPicked: (File) -> Unit): () -> Unit {
    val context = LocalContext.current
    var showChooser by remember { mutableStateOf(false) }
    var pendingCameraFile by remember { mutableStateOf<File?>(null) }

    fun newCameraFile(): File {
        val imagesDir = File(context.cacheDir, "images").apply { mkdirs() }
        return File(imagesDir, "camera_${System.currentTimeMillis()}.jpg")
    }

    val galleryLauncher = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri: Uri? ->
        if (uri != null) {
            val file = File(context.cacheDir, "pick_${System.currentTimeMillis()}.jpg")
            context.contentResolver.openInputStream(uri)?.use { input -> file.outputStream().use { input.copyTo(it) } }
            onPicked(file)
        }
    }
    val cameraLauncher = rememberLauncherForActivityResult(ActivityResultContracts.TakePicture()) { success ->
        val file = pendingCameraFile
        if (success && file != null) onPicked(file)
    }
    fun launchCamera() {
        val file = newCameraFile()
        pendingCameraFile = file
        val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", file)
        cameraLauncher.launch(uri)
    }
    val cameraPermissionLauncher = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { granted ->
        if (granted) launchCamera()
    }

    if (showChooser) {
        AlertDialog(
            onDismissRequest = { showChooser = false },
            containerColor = GbcSurface,
            title = { Text("Add Photo", color = GbcTextDark) },
            text = { Text("Take a new photo with your camera, or choose an existing one from your gallery.", color = GbcTextDark) },
            confirmButton = {
                TextButton(onClick = {
                    showChooser = false
                    val hasPermission = ContextCompat.checkSelfPermission(context, android.Manifest.permission.CAMERA) ==
                        android.content.pm.PackageManager.PERMISSION_GRANTED
                    if (hasPermission) launchCamera() else cameraPermissionLauncher.launch(android.Manifest.permission.CAMERA)
                }) { Text("Take Photo", color = GbcTextDark) }
            },
            dismissButton = {
                TextButton(onClick = {
                    showChooser = false
                    galleryLauncher.launch("image/*")
                }) { Text("Choose from Gallery", color = GbcTextDark) }
            },
        )
    }

    return { showChooser = true }
}
