package com.em.pbb.ui.screens

import android.content.Intent
import android.net.Uri
import android.widget.Toast
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.content.FileProvider
import androidx.navigation.NavController
import com.em.pbb.data.api.RetrofitClient
import com.em.pbb.data.model.Transaksi
import com.em.pbb.utils.SessionManager
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.io.File
import java.io.FileOutputStream
import java.net.URLEncoder

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun KwitansiScreen(navController: NavController, transaksiId: Int) {
    val context = LocalContext.current
    val sessionManager = remember { SessionManager(context) }
    val token = "Bearer ${sessionManager.fetchAuthToken()}"
    val scope = rememberCoroutineScope()

    var isDownloading by remember { mutableStateOf(false) }
    var showWaDialog by remember { mutableStateOf(false) }
    var waNumber by remember { mutableStateOf("") }
    
    // Fetch transaction details for WA message
    var transactionDetail by remember { mutableStateOf<Transaksi?>(null) }
    
    LaunchedEffect(Unit) {
        try {
            // Get from history list if possible, or we could add a getDetail API
            // For now, let's assume we can fetch it from the list of 'my' transactions
            val response = RetrofitClient.instance.getMyTransactions(token)
            if (response.isSuccessful) {
                transactionDetail = response.body()?.find { it.id == transaksiId }
            }
        } catch (e: Exception) {}
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Kwitansi Pembayaran", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = { navController.popBackStack() }) {      
                        Icon(Icons.Default.ArrowBack, contentDescription = "Kembali")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(containerColor = Color.White)
            )
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .background(Color(0xFFF8FAFC))
                .padding(24.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.Center
        ) {
            Icon(
                Icons.Default.CheckCircle,
                contentDescription = "Success",
                tint = Color(0xFF10B981),
                modifier = Modifier.size(100.dp)
            )

            Spacer(modifier = Modifier.height(24.dp))

            Text(
                text = "Kwitansi Tersedia",
                fontSize = 24.sp,
                fontWeight = FontWeight.Black,
                color = Color(0xFF1E293B)
            )

            Spacer(modifier = Modifier.height(16.dp))

            Text(
                text = "Dokumen kwitansi PDF sudah diterbitkan secara otomatis dan dapat Anda unduh atau bagikan langsung ke Wajib Pajak via WhatsApp.",
                fontSize = 14.sp,
                color = Color(0xFF64748B),
                textAlign = TextAlign.Center,
                lineHeight = 22.sp
            )

            Spacer(modifier = Modifier.height(48.dp))

            // UNDUH PDF BUTTON
            Button(
                onClick = {
                    isDownloading = true
                    scope.launch {
                        try {
                            val response = RetrofitClient.instance.downloadKwitansi(token, transaksiId)
                            if (response.isSuccessful && response.body() != null) {
                                val file = File(context.cacheDir, "kwitansi_${transaksiId}.pdf")
                                withContext(Dispatchers.IO) {
                                    val inputStream = response.body()!!.byteStream()
                                    val outputStream = FileOutputStream(file)     
                                    inputStream.copyTo(outputStream)
                                    outputStream.close()
                                    inputStream.close()
                                }

                                val uri: Uri = FileProvider.getUriForFile(        
                                    context,
                                    "${context.packageName}.fileprovider",        
                                    file
                                )

                                val intent = Intent(Intent.ACTION_VIEW).apply {   
                                    setDataAndType(uri, "application/pdf")
                                    flags = Intent.FLAG_GRANT_READ_URI_PERMISSION 
                                }

                                try {
                                    context.startActivity(intent)
                                } catch (e: Exception) {
                                    Toast.makeText(context, "Tidak ada aplikasi pembuka PDF.", Toast.LENGTH_LONG).show()
                                }
                            } else {
                                Toast.makeText(context, "Gagal mengunduh kwitansi", Toast.LENGTH_SHORT).show()
                            }
                        } catch (e: Exception) {
                            Toast.makeText(context, "Error: ${e.message}", Toast.LENGTH_SHORT).show()
                        } finally {
                            isDownloading = false
                        }
                    }
                },
                modifier = Modifier
                    .fillMaxWidth()
                    .height(56.dp),
                shape = RoundedCornerShape(16.dp),
                colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF4F46E5)),
                enabled = !isDownloading
            ) {
                if (isDownloading) {
                    CircularProgressIndicator(color = Color.White, modifier = Modifier.size(24.dp))
                } else {
                    Icon(Icons.Default.Download, contentDescription = null, modifier = Modifier.size(20.dp))
                    Spacer(modifier = Modifier.width(8.dp))
                    Text("LIHAT / UNDUH PDF", fontWeight = FontWeight.ExtraBold)  
                }
            }

            Spacer(modifier = Modifier.height(16.dp))

            // SHARE WHATSAPP BUTTON
            OutlinedButton(
                onClick = { showWaDialog = true },
                modifier = Modifier
                    .fillMaxWidth()
                    .height(56.dp),
                shape = RoundedCornerShape(16.dp),
                colors = ButtonDefaults.outlinedButtonColors(contentColor = Color(0xFF25D366)),
                border = androidx.compose.foundation.BorderStroke(2.dp, Color(0xFF25D366))
            ) {
                Icon(Icons.Default.Share, contentDescription = null, modifier = Modifier.size(20.dp))
                Spacer(modifier = Modifier.width(8.dp))
                Text("BAGIKAN KE WHATSAPP", fontWeight = FontWeight.ExtraBold)    
            }
        }

        if (showWaDialog) {
            AlertDialog(
                onDismissRequest = { showWaDialog = false },
                title = { Text("Kirim via WhatsApp", fontWeight = FontWeight.Bold) },
                text = {
                    Column {
                        Text("Masukkan nomor WhatsApp Wajib Pajak (contoh: 0812...)", fontSize = 12.sp, color = Color.Gray)
                        Spacer(Modifier.height(12.dp))
                        OutlinedTextField(
                            value = waNumber,
                            onValueChange = { waNumber = it },
                            placeholder = { Text("08xxxxxxxxxx") },
                            modifier = Modifier.fillMaxWidth(),
                            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                            singleLine = true,
                            shape = RoundedCornerShape(12.dp)
                        )
                    }
                },
                confirmButton = {
                    Button(
                        onClick = {
                            if (waNumber.isBlank()) return@Button
                            
                            val cleanNumber = if (waNumber.startsWith("0")) "62" + waNumber.substring(1) else waNumber
                            val nomorDok = transactionDetail?.nomorDokumen ?: "Kwitansi PBB"
                            val wpNama = transactionDetail?.wajibPajak?.nama ?: "Wajib Pajak"
                            
                            // Base URL from .env or just use the local IP for now
                            // Verification link
                            val verifyUrl = "http://192.168.1.4/pbb/public/kwitansi/verify/$nomorDok"
                            
                            val message = "Halo Bapak/Ibu $wpNama, berikut adalah bukti pembayaran PBB Anda.\n\n" +
                                    "Nomor Dokumen: $nomorDok\n" +
                                    "Lihat Kwitansi Digital: $verifyUrl\n\n" +
                                    "Terima kasih telah melakukan pembayaran."
                            
                            val packageManager = context.packageManager
                            val i = Intent(Intent.ACTION_VIEW)
                            try {
                                val url = "https://api.whatsapp.com/send?phone=$cleanNumber&text=" + URLEncoder.encode(message, "UTF-8")
                                i.setPackage("com.whatsapp")
                                i.data = Uri.parse(url)
                                context.startActivity(i)
                                showWaDialog = false
                            } catch (e: Exception) {
                                Toast.makeText(context, "WhatsApp tidak terinstal.", Toast.LENGTH_SHORT).show()
                            }
                        },
                        colors = ButtonDefaults.buttonColors(containerColor = Color(0xFF25D366))
                    ) {
                        Text("KIRIM PESAN")
                    }
                },
                dismissButton = {
                    TextButton(onClick = { showWaDialog = false }) {
                        Text("BATAL")
                    }
                }
            )
        }
    }
}
