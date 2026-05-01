package com.em.pbb.ui.screens

import android.Manifest
import android.location.Geocoder
import android.net.Uri
import android.os.Environment
import android.util.Log
import android.widget.Toast
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalClipboardManager
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.AnnotatedString
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.window.Dialog
import androidx.compose.ui.window.DialogProperties
import androidx.core.content.FileProvider
import androidx.navigation.NavController
import coil.compose.rememberAsyncImagePainter
import com.em.pbb.data.api.RetrofitClient
import com.em.pbb.data.model.MetodePembayaran
import com.em.pbb.data.model.WajibPajak
import com.em.pbb.ui.components.SignaturePad
import com.em.pbb.ui.components.signatureToBitmap
import androidx.compose.ui.graphics.Path
import com.em.pbb.utils.SessionManager
import com.google.android.gms.location.LocationServices
import com.google.android.gms.location.Priority
import com.google.android.gms.tasks.CancellationTokenSource
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.asRequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import java.io.ByteArrayOutputStream
import java.io.File
import java.io.FileOutputStream
import java.text.SimpleDateFormat
import java.util.*

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PenagihanFormScreen(navController: NavController, wpId: Int) {
    val context = LocalContext.current
    val clipboardManager = LocalClipboardManager.current
    val sessionManager = remember { SessionManager(context) }
    val token = "Bearer ${sessionManager.fetchAuthToken()}"
    val scope = rememberCoroutineScope()

    var wp by remember { mutableStateOf<WajibPajak?>(null) }
    var methods by remember { mutableStateOf<List<MetodePembayaran>>(emptyList()) }
    var selectedMethod by remember { mutableStateOf<MetodePembayaran?>(null) }    
    var nominal by remember { mutableStateOf("") }
    var isLoading by remember { mutableStateOf(false) }
    
    // Location States
    var latitude by remember { mutableStateOf(0.0) }
    var longitude by remember { mutableStateOf(0.0) }
    var fullAddress by remember { mutableStateOf("Mencari lokasi...") }
    var isFetchingLocation by remember { mutableStateOf(false) }

    // Modal States
    var showSheet by remember { mutableStateOf(false) }
    var showTtdWpModal by remember { mutableStateOf(false) }
    var showTtdKadusModal by remember { mutableStateOf(false) }
    var isWpSigned by remember { mutableStateOf(false) }
    var isKadusSigned by remember { mutableStateOf(false) }

    // Signature paths captured from SignaturePad
    val wpPathState = remember { mutableStateOf(Path()) }
    val kadusPathState = remember { mutableStateOf(Path()) }

    // Image URIs
    var fotoBuktiUri by remember { mutableStateOf<Uri?>(null) }
    var fotoTransferUri by remember { mutableStateOf<Uri?>(null) }
    var currentUri by remember { mutableStateOf<Uri?>(null) }
    var capturingType by remember { mutableStateOf("") }

    val cameraLauncher = rememberLauncherForActivityResult(ActivityResultContracts.TakePicture()) { success ->
        if (success) {
            if (capturingType == "bukti") fotoBuktiUri = currentUri
            else if (capturingType == "transfer") fotoTransferUri = currentUri    
        }
    }
    val galleryLauncher = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri: Uri? ->
        if (uri != null) {
            if (capturingType == "bukti") fotoBuktiUri = uri
            else if (capturingType == "transfer") fotoTransferUri = uri
        }
    }

    fun getAddress(lat: Double, lng: Double) {
        scope.launch(Dispatchers.IO) {
            try {
                val geocoder = Geocoder(context, Locale.getDefault())
                val addresses = geocoder.getFromLocation(lat, lng, 1)
                if (!addresses.isNullOrEmpty()) {
                    val address = addresses[0]
                    val addressText = address.getAddressLine(0) ?: "Alamat tidak ditemukan"
                    withContext(Dispatchers.Main) {
                        fullAddress = addressText
                    }
                } else {
                    withContext(Dispatchers.Main) {
                        fullAddress = "Alamat tidak ditemukan"
                    }
                }
            } catch (e: Exception) {
                withContext(Dispatchers.Main) {
                    fullAddress = "Gagal mengambil nama jalan"
                }
            }
        }
    }

    val refreshLocation = suspend {
        isFetchingLocation = true
        fullAddress = "Memperbarui lokasi..."
        try {
            LocationServices.getFusedLocationProviderClient(context)
                .getCurrentLocation(Priority.PRIORITY_HIGH_ACCURACY, CancellationTokenSource().token)
                .addOnSuccessListener { loc -> 
                    if(loc != null) { 
                        latitude = loc.latitude
                        longitude = loc.longitude
                        getAddress(loc.latitude, loc.longitude)
                    } else {
                        fullAddress = "Gagal mendapatkan GPS. Pastikan GPS aktif."
                    }
                    isFetchingLocation = false
                }
                .addOnFailureListener {
                    fullAddress = "Error GPS: ${it.message}"
                    isFetchingLocation = false
                }
        } catch (e: Exception) {
            fullAddress = "Izin lokasi diperlukan"
            isFetchingLocation = false
        }
    }

    fun createImageUri(): Uri {
        val timeStamp = SimpleDateFormat("yyyyMMdd_HHmmss", Locale.getDefault()).format(Date())
        val storageDir = context.getExternalFilesDir(Environment.DIRECTORY_PICTURES)
        val file = File.createTempFile("IMG_${timeStamp}_", ".jpg", storageDir)   
        return FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", file)
    }

    fun uriToMultipart(uri: Uri, name: String): MultipartBody.Part? {
        return try {
            val inputStream = context.contentResolver.openInputStream(uri)
            val originalBitmap = android.graphics.BitmapFactory.decodeStream(inputStream)
            inputStream?.close()

            if (originalBitmap == null) return null

            // Resize if too large (max 1200px side)
            val maxSide = 1200
            val width = originalBitmap.width
            val height = originalBitmap.height
            val resizedBitmap = if (width > maxSide || height > maxSide) {
                val scale = maxSide.toFloat() / Math.max(width, height)
                android.graphics.Bitmap.createScaledBitmap(
                    originalBitmap,
                    (width * scale).toInt(),
                    (height * scale).toInt(),
                    true
                )
            } else {
                originalBitmap
            }

            val file = File(context.cacheDir, "${name}_${System.currentTimeMillis()}.jpg")
            val outputStream = FileOutputStream(file)
            resizedBitmap.compress(android.graphics.Bitmap.CompressFormat.JPEG, 70, outputStream)
            outputStream.flush()
            outputStream.close()

            val requestFile = file.asRequestBody("image/jpeg".toMediaTypeOrNull())
            MultipartBody.Part.createFormData(name, file.name, requestFile)
        } catch (e: Exception) {
            Log.e("UPLOAD_ERROR", "Gagal kompres: ${e.message}")
            null
        }
    }

    fun bitmapToMultipart(path: Path, name: String): MultipartBody.Part? {        
        return try {
            val bitmap = signatureToBitmap(path) ?: return null
            val file = File(context.cacheDir, "$name.jpg")
            val bos = ByteArrayOutputStream()
            bitmap.compress(android.graphics.Bitmap.CompressFormat.JPEG, 90, bos) 
            file.writeBytes(bos.toByteArray())
            val requestFile = file.asRequestBody("image/jpeg".toMediaTypeOrNull())
            MultipartBody.Part.createFormData(name, file.name, requestFile)       
        } catch (e: Exception) { null }
    }

    LaunchedEffect(Unit) {
        refreshLocation()

        try {
            val wpRes = RetrofitClient.instance.getWajibPajakDetail(token, wpId)  
            if (wpRes.isSuccessful) {
                wp = wpRes.body()
                nominal = wp?.total?.toDoubleOrNull()?.toLong()?.toString() ?: "" 
            }
            val methodRes = RetrofitClient.instance.getMetodePembayaran(token)    
            if (methodRes.isSuccessful) methods = methodRes.body() ?: emptyList() 
        } catch (e: Exception) {}
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Input Penagihan", fontWeight = FontWeight.Black) },
                navigationIcon = {
                    IconButton(onClick = { navController.popBackStack() }) { Icon(Icons.Default.ArrowBack, null) }
                }
            )
        }
    ) { padding ->
        if (wp == null) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) { CircularProgressIndicator() }
        } else {
            Column(modifier = Modifier.fillMaxSize().padding(padding).background(Color(0xFFF8FAFC)).verticalScroll(rememberScrollState()).padding(24.dp)) {
                // Info Card
                Surface(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(24.dp), color = Color(0xFF1E293B)) {
                    Column(modifier = Modifier.padding(24.dp)) {
                        Text(wp?.nama ?: "-", color = Color.White, fontWeight = FontWeight.Black, fontSize = 18.sp)
                        Text("NOP: ${wp?.nop ?: "-"}", color = Color.White.copy(alpha = 0.5f), fontSize = 11.sp)
                        
                        Spacer(Modifier.height(16.dp))
                        Divider(color = Color.White.copy(alpha = 0.1f))
                        Spacer(Modifier.height(16.dp))
                        
                        Row(verticalAlignment = Alignment.Top) {     
                            Icon(Icons.Default.LocationOn, null, tint = Color(0xFF818CF8), modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(12.dp))
                            Column(modifier = Modifier.weight(1f)) {
                                Text(fullAddress, color = Color.White, fontSize = 12.sp, lineHeight = 18.sp)
                                Spacer(Modifier.height(4.dp))
                                Text("$latitude, $longitude", color = Color(0xFF818CF8), fontSize = 10.sp, fontWeight = FontWeight.Bold)
                            }
                            IconButton(
                                onClick = { scope.launch { refreshLocation() } },
                                modifier = Modifier.size(32.dp).background(Color.White.copy(alpha = 0.1f), RoundedCornerShape(8.dp))
                            ) {
                                if (isFetchingLocation) {
                                    CircularProgressIndicator(modifier = Modifier.size(16.dp), strokeWidth = 2.dp, color = Color.White)
                                } else {
                                    Icon(Icons.Default.Refresh, null, tint = Color.White, modifier = Modifier.size(16.dp))
                                }
                            }
                        }
                    }
                }

                Spacer(modifier = Modifier.height(32.dp))

                // Nominal & Validation
                Text("Jumlah Uang Diterima", fontSize = 14.sp, fontWeight = FontWeight.Black, color = Color(0xFF475569))
                Spacer(modifier = Modifier.height(12.dp))
                OutlinedTextField(
                    value = nominal, onValueChange = { nominal = it },
                    modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(16.dp),
                    prefix = { Text("Rp ", fontWeight = FontWeight.Bold) },       
                    colors = OutlinedTextFieldDefaults.colors(focusedContainerColor = Color.White, unfocusedContainerColor = Color.White)
                )

                val currentNominal = nominal.toDoubleOrNull() ?: 0.0
                val target = wp?.total?.toDoubleOrNull() ?: 0.0
                if (currentNominal > 0 && currentNominal < target) {
                    Surface(modifier = Modifier.padding(top = 12.dp), color = Color(0xFFFEF2F2), shape = RoundedCornerShape(12.dp)) {
                        Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Default.Warning, null, tint = Color.Red, modifier = Modifier.size(16.dp))
                            Spacer(modifier = Modifier.width(8.dp))
                            Text("Sistem akan menandai sebagai KURANG BAYAR", color = Color.Red, fontSize = 10.sp, fontWeight = FontWeight.Bold)
                        }
                    }
                }

                Spacer(modifier = Modifier.height(32.dp))

                // PILIHAN METODE
                Text("Metode Pembayaran", fontSize = 14.sp, fontWeight = FontWeight.Black, color = Color(0xFF475569))
                Spacer(modifier = Modifier.height(12.dp))
                Surface(
                    modifier = Modifier.fillMaxWidth().clickable { showSheet = true },
                    shape = RoundedCornerShape(20.dp), color = Color.White,       
                    border = androidx.compose.foundation.BorderStroke(1.dp, Color(0xFFE2E8F0))
                ) {
                    Column(modifier = Modifier.padding(20.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.SpaceBetween, modifier = Modifier.fillMaxWidth()) { 
                            Row(verticalAlignment = Alignment.CenterVertically) { 
                                Icon(Icons.Default.Payments, null, tint = Color(0xFF4F46E5))
                                Spacer(Modifier.width(12.dp))
                                Text(selectedMethod?.nama ?: "Tunai / Cash", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                            }
                            Icon(Icons.Default.UnfoldMore, null, tint = Color.Gray)
                        }

                        if (selectedMethod != null) {
                            Divider(modifier = Modifier.padding(vertical = 16.dp), color = Color(0xFFF1F5F9))
                            
                            Row(verticalAlignment = Alignment.CenterVertically) { 
                                Column(modifier = Modifier.weight(1f)) {
                                    Text("Nomor Rekening", fontSize = 10.sp, fontWeight = FontWeight.Bold, color = Color.Gray)
                                    Text(selectedMethod?.nomor ?: "", fontSize = 18.sp, fontWeight = FontWeight.Black)
                                    Spacer(Modifier.height(4.dp))
                                    Row(verticalAlignment = Alignment.CenterVertically) {
                                        Icon(Icons.Default.Person, null, tint = Color(0xFF4F46E5), modifier = Modifier.size(12.dp))
                                        Spacer(Modifier.width(4.dp))
                                        Text("a.n ${selectedMethod?.pemilik ?: "-"}", fontSize = 11.sp, fontWeight = FontWeight.Bold, color = Color(0xFF4F46E5))
                                    }
                                }
                                Button(onClick = {
                                    clipboardManager.setText(AnnotatedString(selectedMethod?.nomor ?: ""))
                                    Toast.makeText(context, "Salin Berhasil", Toast.LENGTH_SHORT).show()
                                }, colors = ButtonDefaults.buttonColors(containerColor = Color(0xFFEEF2FF), contentColor = Color(0xFF4F46E5)), shape = RoundedCornerShape(12.dp)) {
                                    Icon(Icons.Default.ContentCopy, null, Modifier.size(14.dp))
                                }
                            }
                        }
                    }
                }

                Spacer(modifier = Modifier.height(32.dp))

                // Documentation
                Text("Dokumentasi", fontSize = 14.sp, fontWeight = FontWeight.Black, color = Color(0xFF475569))
                @Suppress("ControlFlowWithEmptyBody")
                Spacer(modifier = Modifier.height(12.dp))
                UploadBox(
                    label = "Foto Bukti Penagihan", icon = Icons.Default.AddAPhoto, imageUri = fotoBuktiUri,
                    onSourceSelect = { isCam ->
                        capturingType = "bukti"
                        if(isCam) { val uri = createImageUri(); currentUri = uri; cameraLauncher.launch(uri) }
                        else galleryLauncher.launch("image/*")
                    }
                )

                if (selectedMethod != null) {
                    Spacer(modifier = Modifier.height(16.dp))
                    UploadBox(
                        label = "Upload Bukti Transfer / Bayar", icon = Icons.Default.CloudUpload, imageUri = fotoTransferUri,
                        color = Color(0xFF4F46E5),
                        onSourceSelect = { isCam ->
                            capturingType = "transfer"
                            if(isCam) { val uri = createImageUri(); currentUri = uri; cameraLauncher.launch(uri) }
                            else galleryLauncher.launch("image/*")
                        }
                    )
                }

                Spacer(modifier = Modifier.height(32.dp))

                // Signature Buttons
                Text("Validasi Tanda Tangan", fontSize = 14.sp, fontWeight = FontWeight.Black, color = Color(0xFF475569))
                Spacer(modifier = Modifier.height(12.dp))
                SignatureButton("Tanda Tangan WP", isWpSigned) { showTtdWpModal = true }
                Spacer(modifier = Modifier.height(12.dp))
                SignatureButton("Tanda Tangan Kadus", isKadusSigned) { showTtdKadusModal = true }

                Spacer(modifier = Modifier.height(48.dp))

                Button(
                    onClick = {
                        if (fotoBuktiUri == null || !isWpSigned || !isKadusSigned) {
                            Toast.makeText(context, "Lengkapi Foto & Tanda Tangan", Toast.LENGTH_SHORT).show()
                            return@Button
                        }
                        if (nominal.isBlank()) {
                            Toast.makeText(context, "Masukkan nominal pembayaran", Toast.LENGTH_SHORT).show()
                            return@Button
                        }
                        isLoading = true
                        scope.launch {
                            try {
                                val fotoPart = uriToMultipart(fotoBuktiUri!!, "foto_bukti")
                                val ttdWpPart = bitmapToMultipart(wpPathState.value, "tanda_tangan_wp")
                                val ttdKadusPart = bitmapToMultipart(kadusPathState.value, "tanda_tangan_kadus")
                                val transferPart = fotoTransferUri?.let { uriToMultipart(it, "bukti_transfer") }

                                if (fotoPart == null || ttdWpPart == null || ttdKadusPart == null) {
                                    Toast.makeText(context, "Gagal memproses gambar, coba lagi", Toast.LENGTH_SHORT).show()
                                    isLoading = false
                                    return@launch
                                }

                                val metodeName = selectedMethod?.nama ?: "Tunai"  
                                val response = RetrofitClient.instance.postTransaksi(
                                    token,
                                    wpId.toString().toRequestBody("text/plain".toMediaTypeOrNull()),
                                    nominal.toRequestBody("text/plain".toMediaTypeOrNull()),
                                    metodeName.toRequestBody("text/plain".toMediaTypeOrNull()),
                                    latitude.toString().toRequestBody("text/plain".toMediaTypeOrNull()),
                                    longitude.toString().toRequestBody("text/plain".toMediaTypeOrNull()),
                                    fotoPart,
                                    ttdWpPart,
                                    ttdKadusPart,
                                    transferPart
                                )
                                if (response.isSuccessful) {
                                    Toast.makeText(context, "Berhasil Kirim Laporan!", Toast.LENGTH_LONG).show()
                                    val trxId = response.body()?.id
                                    if (trxId != null) {
                                        navController.navigate(com.em.pbb.ui.Screen.Kwitansi.createRoute(trxId)) {
                                            popUpTo(com.em.pbb.ui.Screen.Home.route)
                                        }
                                    } else {
                                        navController.popBackStack()
                                    }
                                } else {
                                    Toast.makeText(context, "Gagal: ${response.code()}", Toast.LENGTH_SHORT).show()
                                }
                            } catch (e: Exception) {
                                Toast.makeText(context, "Error: ${e.message}", Toast.LENGTH_SHORT).show()
                            } finally { isLoading = false }
                        }
                    },
                    modifier = Modifier.fillMaxWidth().height(60.dp),
                    shape = RoundedCornerShape(20.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF4F46E5)),
                    enabled = !isLoading
                ) {
                    if (isLoading) CircularProgressIndicator(color = Color.White, modifier = Modifier.size(24.dp))
                    else Text("KIRIM LAPORAN SEKARANG", fontWeight = FontWeight.ExtraBold)
                }
                Spacer(modifier = Modifier.height(48.dp))
            }
        }

        // --- ALL MODALS ---
        if (showTtdWpModal) SignatureModal("Tanda Tangan WP", wpPathState, { showTtdWpModal = false }, { isWpSigned = true; showTtdWpModal = false })
        if (showTtdKadusModal) SignatureModal("Tanda Tangan Petugas", kadusPathState, { showTtdKadusModal = false }, { isKadusSigned = true; showTtdKadusModal = false })

        if (showSheet) {
            ModalBottomSheet(onDismissRequest = { showSheet = false }) {
                Column(modifier = Modifier.padding(start = 24.dp, end = 24.dp, bottom = 48.dp).verticalScroll(rememberScrollState())) {
                    Text("Pilih Metode", fontWeight = FontWeight.Black, fontSize = 20.sp)
                    Spacer(Modifier.height(24.dp))
                    MethodItem("Tunai", "Diterima langsung", Icons.Default.Payments, selectedMethod == null) { selectedMethod = null; showSheet = false }
                    methods.forEach { m ->
                        MethodItem("${m.nama} (a.n ${m.pemilik})", m.nomor, if(m.jenis == "Transfer") Icons.Default.AccountBalance else Icons.Default.Smartphone, selectedMethod?.id == m.id) { selectedMethod = m; showSheet = false }
                    }
                }
            }
        }
    }
}

@Composable
fun SignatureButton(label: String, isSigned: Boolean, onClick: () -> Unit) {      
    Surface(
        modifier = Modifier.fillMaxWidth().clickable { onClick() },
        shape = RoundedCornerShape(16.dp), color = Color.White,
        border = androidx.compose.foundation.BorderStroke(1.dp, if(isSigned) Color(0xFF10B981) else Color(0xFFE2E8F0))
    ) {
        Row(modifier = Modifier.padding(16.dp), verticalAlignment = Alignment.CenterVertically) {
            Icon(if(isSigned) Icons.Default.CheckCircle else Icons.Default.Draw, null, tint = if(isSigned) Color(0xFF10B981) else Color.Gray)
            Spacer(Modifier.width(12.dp))
            Text(label, fontWeight = FontWeight.Bold, fontSize = 14.sp)
        }
    }
}

@Composable
fun SignatureModal(title: String, pathState: androidx.compose.runtime.MutableState<Path>, onClose: () -> Unit, onConfirm: () -> Unit) {
    Dialog(onDismissRequest = onClose, properties = DialogProperties(usePlatformDefaultWidth = false)) {
        Surface(modifier = Modifier.fillMaxSize(), color = Color.White) {
            Column(modifier = Modifier.fillMaxSize().padding(24.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.SpaceBetween, modifier = Modifier.fillMaxWidth()) {
                    Text(title, fontWeight = FontWeight.Black, fontSize = 18.sp)  
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        IconButton(onClick = { pathState.value = androidx.compose.ui.graphics.Path() }) {
                            Icon(Icons.Default.Refresh, contentDescription = "Reset Tanda Tangan", tint = Color(0xFFEF4444))
                        }
                        IconButton(onClick = onClose) { Icon(Icons.Default.Close, null) }
                    }
                }
                Spacer(Modifier.height(24.dp))
                Box(modifier = Modifier.weight(1f).fillMaxWidth().border(2.dp, Color(0xFFF1F5F9), RoundedCornerShape(24.dp))) { SignaturePad(pathState = pathState) }
                Spacer(Modifier.height(24.dp))
                Button(onClick = onConfirm, modifier = Modifier.fillMaxWidth().height(56.dp), shape = RoundedCornerShape(16.dp), colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF4F46E5))) {
                    Text("SIMPAN TANDA TANGAN", fontWeight = FontWeight.ExtraBold)
                }
            }
        }
    }
}

@Composable
fun UploadBox(label: String, icon: androidx.compose.ui.graphics.vector.ImageVector, imageUri: Uri?, color: Color = Color(0xFF64748B), onSourceSelect: (Boolean) -> Unit) {
    var showSourceDialog by remember { mutableStateOf(false) }
    Surface(modifier = Modifier.fillMaxWidth().height(140.dp).clickable { showSourceDialog = true }, shape = RoundedCornerShape(24.dp), color = Color.White, border = androidx.compose.foundation.BorderStroke(1.dp, Color(0xFFE2E8F0))) {
        if (imageUri != null) Image(painter = rememberAsyncImagePainter(imageUri), null, Modifier.fillMaxSize().clip(RoundedCornerShape(24.dp)), contentScale = ContentScale.Crop)
        else Column(horizontalAlignment = Alignment.CenterHorizontally, verticalArrangement = Arrangement.Center) {
            Icon(icon, null, tint = color, modifier = Modifier.size(32.dp))       
            Text(label, fontSize = 12.sp, fontWeight = FontWeight.Bold)
        }
    }
    if (showSourceDialog) {
        AlertDialog(onDismissRequest = { showSourceDialog = false }, title = { Text("Pilih Sumber Foto") },
            confirmButton = { TextButton(onClick = { onSourceSelect(true); showSourceDialog = false }) { Text("KAMERA") } },
            dismissButton = { TextButton(onClick = { onSourceSelect(false); showSourceDialog = false }) { Text("GALERI") } }
        )
    }
}

@Composable
fun MethodItem(name: String, detail: String, icon: androidx.compose.ui.graphics.vector.ImageVector, isSelected: Boolean, onClick: () -> Unit) {
    Surface(modifier = Modifier.fillMaxWidth().padding(bottom = 8.dp).clickable { onClick() }, shape = RoundedCornerShape(16.dp), color = if (isSelected) Color(0xFFEEF2FF) else Color(0xFFF8FAFC), border = if (isSelected) androidx.compose.foundation.BorderStroke(2.dp, Color(0xFF4F46E5)) else null) {
        Row(modifier = Modifier.padding(16.dp), verticalAlignment = Alignment.CenterVertically) {
            Icon(icon, null, tint = if (isSelected) Color(0xFF4F46E5) else Color.Gray)
            Spacer(Modifier.width(12.dp))
            Column { Text(name, fontWeight = FontWeight.Bold, fontSize = 14.sp); Text(detail, fontSize = 10.sp, color = Color.Gray) }
        }
    }
}
