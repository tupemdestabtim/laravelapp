package com.em.pbb.ui.screens

import android.Manifest
import android.os.Build
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.navigation.NavController
import com.em.pbb.ui.Screen
import com.em.pbb.utils.SessionManager
import com.em.pbb.utils.formatNumberId
import com.em.pbb.utils.formatRupiah
import com.em.pbb.utils.toSafeDouble

import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.material3.pulltorefresh.rememberPullToRefreshState        
import kotlinx.coroutines.launch
import com.em.pbb.data.api.RetrofitClient

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun HomeScreen(navController: NavController) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val sessionManager = remember { SessionManager(context) }
    val user = sessionManager.fetchUser()
    val token = "Bearer ${sessionManager.fetchAuthToken()}"

    var isRefreshing by remember { mutableStateOf(false) }
    var stats by remember { mutableStateOf(sessionManager.fetchStats()) }
    var unreadNotifications by remember { mutableStateOf(0) }
    var lastNotificationId by remember { mutableStateOf<String?>(null) }

    // Izin Massal (Kamera, Lokasi, Galeri)
    val permissions = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
        arrayOf(
            Manifest.permission.CAMERA,
            Manifest.permission.ACCESS_FINE_LOCATION,
            Manifest.permission.ACCESS_COARSE_LOCATION,
            Manifest.permission.READ_MEDIA_IMAGES
        )
    } else {
        arrayOf(
            Manifest.permission.CAMERA,
            Manifest.permission.ACCESS_FINE_LOCATION,
            Manifest.permission.ACCESS_COARSE_LOCATION,
            Manifest.permission.READ_EXTERNAL_STORAGE
        )
    }

    val launcher = rememberLauncherForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions()
    ) { _ -> }

    // Check for Notifications on Load
    LaunchedEffect(Unit) {
        launcher.launch(permissions)
        try {
            val response = RetrofitClient.instance.getNotifications(token, 1)
            if (response.isSuccessful) {
                unreadNotifications = response.body()?.data?.count { it.readAt == null } ?: 0
            }
        } catch (e: Exception) {}
    }

    val fetchDashboardData = suspend {
        try {
            // Refresh stats
            val response = RetrofitClient.instance.getPerformance(token, "all")
            if (response.isSuccessful && response.body() != null) {
                val data = response.body()!!
                val statsMap = mapOf(
                    "target_idr" to data.target.toString(),
                    "realisasi_idr" to data.realisasi.toString(),
                    "total_wp" to data.wpTotal.toString(),
                    "lunas_wp" to data.wpLunas.toString(),
                    "proses_wp" to data.wpProses.toString(),
                    "belum_bayar_wp" to (data.wpTotal - data.wpLunas - data.wpProses).toString()
                )
                sessionManager.saveStats(statsMap)
                stats = statsMap
            }
            
            // Refresh notification count manually
            val notifResponse = RetrofitClient.instance.getNotifications(token, 1)
            if (notifResponse.isSuccessful) {
                unreadNotifications = notifResponse.body()?.data?.count { it.readAt == null } ?: 0
            }
        } catch (e: Exception) {}
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Dashboard Kadus", fontWeight = FontWeight.Bold) },
                actions = {
                    IconButton(onClick = { navController.navigate(Screen.Notifications.route) }) {
                        BadgedBox(
                            badge = {
                                if (unreadNotifications > 0) {
                                    Badge { Text(unreadNotifications.toString()) }
                                }
                            }
                        ) {
                            Icon(Icons.Default.Notifications, contentDescription = "Notifikasi")
                        }
                    }
                    IconButton(onClick = {
                        sessionManager.logout()
                        navController.navigate(Screen.Login.route) {
                            popUpTo(0)
                        }
                    }) {
                        Icon(Icons.Default.ExitToApp, contentDescription = "Logout", tint = Color.Red)
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(containerColor = Color.White)
            )
        }
    ) { padding ->
        PullToRefreshBox(
            isRefreshing = isRefreshing,
            onRefresh = {
                isRefreshing = true
                scope.launch {
                    fetchDashboardData()
                    isRefreshing = false
                }
            },
            modifier = Modifier.padding(padding)
        ) {
            androidx.compose.foundation.lazy.LazyColumn(
                modifier = Modifier
                    .fillMaxSize()
                    .background(Color(0xFFF8FAFC)),
                contentPadding = PaddingValues(24.dp)
            ) {
                item {
                    // Welcome Card
                    Surface(
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(24.dp),
                        color = Color(0xFF1E293B)
                    ) {
                        Row(
                            modifier = Modifier.padding(24.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Surface(
                                modifier = Modifier.size(56.dp),
                                shape = RoundedCornerShape(16.dp),
                                color = Color(0xFF4F46E5).copy(alpha = 0.2f)      
                            ) {
                                Box(contentAlignment = Alignment.Center) {        
                                    Icon(Icons.Default.Person, contentDescription = null, tint = Color(0xFF818CF8), modifier = Modifier.size(32.dp))
                                }
                            }
                            Spacer(modifier = Modifier.width(16.dp))
                            Column {
                                Text(text = "Selamat Datang,", color = Color.White.copy(alpha = 0.6f), fontSize = 12.sp)
                                Text(text = user?.name ?: "Petugas", color = Color.White, fontSize = 18.sp, fontWeight = FontWeight.Bold)
                                Text(
                                    text = "Wilayah: ${user?.dusun?.namaDusun ?: "Seluruh Desa"}",
                                    color = Color(0xFF818CF8),
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Black,
                                    modifier = Modifier.padding(top = 4.dp)       
                                )
                            }
                        }
                    }

                    Spacer(modifier = Modifier.height(32.dp))
                    Text(text = "Menu Utama", fontSize = 14.sp, fontWeight = FontWeight.Black, color = Color(0xFF64748B), letterSpacing = 1.sp)
                    Spacer(modifier = Modifier.height(16.dp))

                    Row(modifier = Modifier.fillMaxWidth()) {
                        MenuCard(
                            title = "Cari WP",
                            subtitle = "Mulai Penagihan",
                            icon = Icons.Default.Search,
                            color = Color(0xFF4F46E5),
                            modifier = Modifier.weight(1f),
                            onClick = { navController.navigate(Screen.WajibPajakList.route) }
                        )
                        Spacer(modifier = Modifier.width(16.dp))
                        MenuCard(
                            title = "Riwayat",
                            subtitle = "Laporan Saya",
                            icon = Icons.Default.List,
                            color = Color(0xFF0F172A),
                            modifier = Modifier.weight(1f),
                            onClick = { navController.navigate(Screen.History.route) }
                        )
                    }

                    Spacer(modifier = Modifier.height(32.dp))

                    // Stats Section
                    if (stats != null) {
                        Text(text = "Performa Penagihan", fontSize = 14.sp, fontWeight = FontWeight.Black, color = Color(0xFF64748B), letterSpacing = 1.sp)
                        Spacer(modifier = Modifier.height(16.dp))

                        Surface(
                            modifier = Modifier.fillMaxWidth(),
                            shape = RoundedCornerShape(24.dp),
                            color = Color.White,
                            shadowElevation = 1.dp
                        ) {
                            Column(modifier = Modifier.padding(24.dp)) {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Column {
                                        Text(text = "Total Realisasi", fontSize = 11.sp, fontWeight = FontWeight.Bold, color = Color(0xFF94A3B8))
                                        Text(
                                            text = stats!!["realisasi_idr"].formatRupiah(),
                                            fontSize = 20.sp,
                                            fontWeight = FontWeight.Black,        
                                            color = Color(0xFF10B981)
                                        )
                                    }
                                    val target = stats!!["target_idr"].toSafeDouble().coerceAtLeast(1.0)
                                    val realisasi = stats!!["realisasi_idr"].toSafeDouble()
                                    val percentage = (realisasi / target * 100).toInt()

                                    Box(contentAlignment = Alignment.Center) {    
                                        CircularProgressIndicator(
                                            progress = { percentage / 100f },     
                                            modifier = Modifier.size(56.dp),      
                                            color = Color(0xFF4F46E5),
                                            strokeWidth = 6.dp,
                                            trackColor = Color(0xFFF1F5F9),       
                                        )
                                        Text(text = "$percentage%", fontSize = 12.sp, fontWeight = FontWeight.Black, color = Color(0xFF4F46E5))
                                    }
                                }

                                Spacer(modifier = Modifier.height(24.dp))
                                Divider(color = Color(0xFFF1F5F9))
                                Spacer(modifier = Modifier.height(24.dp))

                                Row(modifier = Modifier.fillMaxWidth()) {
                                    StatMiniItem(
                                        label = "WP Lunas",
                                        value = stats!!["lunas_wp"].toSafeDouble().toInt().toString(),
                                        icon = Icons.Default.CheckCircle,
                                        color = Color(0xFF10B981),
                                        modifier = Modifier.weight(1f)
                                    )
                                    StatMiniItem(
                                        label = "Sisa NOP",
                                        value = (stats!!["total_wp"].toSafeDouble() - stats!!["lunas_wp"].toSafeDouble()).toInt().toString(),
                                        icon = Icons.Default.Info,
                                        color = Color(0xFFF59E0B),
                                        modifier = Modifier.weight(1f)
                                    )
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun StatMiniItem(
    label: String,
    value: String,
    icon: ImageVector,
    color: Color,
    modifier: Modifier = Modifier
) {
    Row(
        modifier = modifier,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Surface(
            modifier = Modifier.size(32.dp),
            shape = RoundedCornerShape(8.dp),
            color = color.copy(alpha = 0.1f)
        ) {
            Box(contentAlignment = Alignment.Center) {
                Icon(icon, contentDescription = null, tint = color, modifier = Modifier.size(16.dp))
            }
        }
        Spacer(modifier = Modifier.width(12.dp))
        Column {
            Text(text = label, fontSize = 9.sp, fontWeight = FontWeight.Bold, color = Color(0xFF94A3B8))
            Text(text = value, fontSize = 14.sp, fontWeight = FontWeight.Black, color = Color(0xFF1E293B))
        }
    }
}

@Composable
fun MenuCard(
    title: String,
    subtitle: String,
    icon: ImageVector,
    color: Color,
    modifier: Modifier = Modifier,
    onClick: () -> Unit
) {
    Surface(
        modifier = modifier
            .height(160.dp)
            .clickable { onClick() },
        shape = RoundedCornerShape(24.dp),
        color = Color.White,
        shadowElevation = 2.dp
    ) {
        Column(
            modifier = Modifier.padding(20.dp),
            verticalArrangement = Arrangement.SpaceBetween
        ) {
            Surface(
                modifier = Modifier.size(40.dp),
                shape = RoundedCornerShape(12.dp),
                color = color.copy(alpha = 0.1f)
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Icon(icon, contentDescription = null, tint = color, modifier = Modifier.size(20.dp))
                }
            }
            Column {
                Text(text = title, fontWeight = FontWeight.Black, fontSize = 16.sp, color = Color(0xFF1E293B))
                Text(text = subtitle, fontSize = 10.sp, color = Color(0xFF94A3B8), fontWeight = FontWeight.Bold)
            }
        }
    }
}
