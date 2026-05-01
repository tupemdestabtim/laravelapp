package com.em.pbb.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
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
import com.em.pbb.data.api.RetrofitClient
import com.em.pbb.data.model.PerformanceStats
import com.em.pbb.utils.SessionManager
import com.em.pbb.utils.formatRupiah
import com.em.pbb.utils.toSafeDouble

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PerformanceScreen(navController: NavController) {
    val context = LocalContext.current
    val sessionManager = remember { SessionManager(context) }
    val token = "Bearer ${sessionManager.fetchAuthToken()}"

    var stats by remember { mutableStateOf<PerformanceStats?>(null) }
    var isLoading by remember { mutableStateOf(true) }
    var selectedRange by remember { mutableStateOf("all") }

    val ranges = listOf(
        "all" to "Semua",
        "today" to "Hari Ini",
        "3days" to "3 Hari",
        "7days" to "7 Hari",
        "30days" to "30 Hari",
        "year" to "Tahunan"
    )

    LaunchedEffect(selectedRange) {
        isLoading = true
        try {
            val response = RetrofitClient.instance.getPerformance(token, selectedRange)
            if (response.isSuccessful) {
                stats = response.body()
            }
        } catch (e: Exception) {
            // handle error
        } finally {
            isLoading = false
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Performa Penagihan", fontWeight = FontWeight.Black) },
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
        ) {
            // Range Filter
            ScrollableTabRow(
                selectedTabIndex = ranges.indexOfFirst { it.first == selectedRange },
                edgePadding = 16.dp,
                containerColor = Color.White,
                contentColor = Color(0xFF4F46E5),
                divider = {}
            ) {
                ranges.forEach { range ->
                    Tab(
                        selected = selectedRange == range.first,
                        onClick = { selectedRange = range.first },
                        text = { Text(range.second, fontSize = 12.sp, fontWeight = FontWeight.Bold) }
                    )
                }
            }

            if (isLoading) {
                Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                    CircularProgressIndicator(color = Color(0xFF4F46E5))
                }
            } else if (stats != null) {
                LazyColumn(
                    modifier = Modifier.fillMaxSize(),
                    contentPadding = PaddingValues(24.dp),
                    verticalArrangement = Arrangement.spacedBy(24.dp)
                ) {
                    item {
                        // Main Progress Card
                        Surface(
                            modifier = Modifier.fillMaxWidth(),
                            shape = RoundedCornerShape(32.dp),
                            color = Color(0xFF1E293B)
                        ) {
                            Column(
                                modifier = Modifier.padding(32.dp),
                                horizontalAlignment = Alignment.CenterHorizontally
                            ) {
                                Box(contentAlignment = Alignment.Center) {
                                    CircularProgressIndicator(
                                        progress = { (stats!!.persentase / 100).toFloat() },
                                        modifier = Modifier.size(140.dp),
                                        color = Color(0xFF818CF8),
                                        strokeWidth = 12.dp,
                                        trackColor = Color.White.copy(alpha = 0.1f)
                                    )
                                    Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                        Text(
                                            text = "${stats!!.persentase}%",
                                            color = Color.White,
                                            fontSize = 28.sp,
                                            fontWeight = FontWeight.Black
                                        )
                                        Text(
                                            text = "Realisasi",
                                            color = Color.White.copy(alpha = 0.6f),
                                            fontSize = 10.sp,
                                            fontWeight = FontWeight.Bold
                                        )
                                    }
                                }
                                
                                Spacer(modifier = Modifier.height(32.dp))
                                
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween
                                ) {
                                    Column {
                                        Text("Target Wilayah", color = Color.White.copy(alpha = 0.5f), fontSize = 10.sp)
                                        Text(stats!!.target.formatRupiah(), color = Color.White, fontSize = 15.sp, fontWeight = FontWeight.Bold)
                                    }
                                    Column(horizontalAlignment = Alignment.End) {
                                        Text("Capaian Anda", color = Color.White.copy(alpha = 0.5f), fontSize = 10.sp)
                                        Text(stats!!.realisasi.formatRupiah(), color = Color(0xFF10B981), fontSize = 15.sp, fontWeight = FontWeight.Bold)
                                    }
                                }
                            }
                        }
                    }

                    item {
                        Text(
                            text = "Rincian Objek Pajak",
                            fontSize = 14.sp,
                            fontWeight = FontWeight.Black,
                            color = Color(0xFF64748B),
                            letterSpacing = 1.sp
                        )
                    }

                    item {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(16.dp)) {
                            PerformanceMiniCard(
                                label = "Total NOP",
                                value = stats!!.wpTotal.toString(),
                                icon = Icons.Default.People,
                                color = Color(0xFF4F46E5),
                                modifier = Modifier.weight(1f)
                            )
                            PerformanceMiniCard(
                                label = "WP Lunas",
                                value = stats!!.wpLunas.toString(),
                                icon = Icons.Default.CheckCircle,
                                color = Color(0xFF10B981),
                                modifier = Modifier.weight(1f)
                            )
                        }
                    }

                    item {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(16.dp)) {
                            PerformanceMiniCard(
                                label = "Dalam Proses",
                                value = stats!!.wpProses.toString(),
                                icon = Icons.Default.Pending,
                                color = Color(0xFFF59E0B),
                                modifier = Modifier.weight(1f)
                            )
                            PerformanceMiniCard(
                                label = "Belum Bayar",
                                value = (stats!!.wpTotal - stats!!.wpLunas - stats!!.wpProses).toString(),
                                icon = Icons.Default.Info,
                                color = Color(0xFFEF4444),
                                modifier = Modifier.weight(1f)
                            )
                        }
                    }
                    
                    item {
                        Spacer(modifier = Modifier.height(16.dp))
                        Surface(
                            modifier = Modifier.fillMaxWidth(),
                            shape = RoundedCornerShape(20.dp),
                            color = Color(0xFFEEF2FF)
                        ) {
                            Row(
                                modifier = Modifier.padding(16.dp),
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Icon(Icons.Default.Stars, contentDescription = null, tint = Color(0xFF4F46E5))
                                Spacer(modifier = Modifier.width(12.dp))
                                Text(
                                    text = "Terus tingkatkan penagihan untuk mencapai target desa!",
                                    fontSize = 11.sp,
                                    color = Color(0xFF4F46E5),
                                    fontWeight = FontWeight.Bold
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun PerformanceMiniCard(
    label: String,
    value: String,
    icon: ImageVector,
    color: Color,
    modifier: Modifier = Modifier
) {
    Surface(
        modifier = modifier,
        shape = RoundedCornerShape(24.dp),
        color = Color.White,
        shadowElevation = 1.dp
    ) {
        Column(modifier = Modifier.padding(20.dp)) {
            Surface(
                modifier = Modifier.size(40.dp),
                shape = RoundedCornerShape(12.dp),
                color = color.copy(alpha = 0.1f)
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Icon(icon, contentDescription = null, tint = color, modifier = Modifier.size(20.dp))
                }
            }
            Spacer(modifier = Modifier.height(16.dp))
            Text(text = label, fontSize = 10.sp, fontWeight = FontWeight.Bold, color = Color(0xFF94A3B8))
            Text(text = value, fontSize = 20.sp, fontWeight = FontWeight.Black, color = Color(0xFF1E293B))
        }
    }
}
