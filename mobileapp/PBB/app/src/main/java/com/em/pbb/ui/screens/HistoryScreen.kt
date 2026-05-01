package com.em.pbb.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.navigation.NavController
import com.em.pbb.data.api.RetrofitClient
import com.em.pbb.data.model.Transaksi
import com.em.pbb.ui.Screen
import com.em.pbb.utils.SessionManager
import com.em.pbb.utils.formatRupiah
import java.text.SimpleDateFormat
import java.util.*

import androidx.compose.material3.pulltorefresh.rememberPullToRefreshState        
import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun HistoryScreen(navController: NavController) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val sessionManager = remember { SessionManager(context) }
    val token = "Bearer ${sessionManager.fetchAuthToken()}"

    var transactions by remember { mutableStateOf<List<Transaksi>>(emptyList()) } 
    var isLoading by remember { mutableStateOf(true) }
    var isRefreshing by remember { mutableStateOf(false) }
    var selectedStatus by remember { mutableStateOf<String?>(null) }

    val statuses = listOf(
        null to "Semua",
        "lunas" to "Lunas",
        "proses" to "Proses",
        "ditolak" to "Ditolak"
    )

    val fetchHistory = suspend {
        try {
            val response = RetrofitClient.instance.getMyTransactions(token, selectedStatus)
            if (response.isSuccessful) {
                transactions = response.body() ?: emptyList()
            } else {
                android.util.Log.e("HISTORY_API", "Error: ${response.code()} - ${response.errorBody()?.string()}")
            }
        } catch (e: Exception) {
            android.util.Log.e("HISTORY_API", "Exception: ${e.message}")
        }
    }

    LaunchedEffect(selectedStatus) {
        isLoading = true
        fetchHistory()
        isLoading = false
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Riwayat Penagihan", fontWeight = FontWeight.Black) },
                navigationIcon = {
                    IconButton(onClick = { navController.popBackStack() }) {      
                        Icon(Icons.Default.ArrowBack, contentDescription = "Kembali")
                    }
                },
                actions = {
                    IconButton(onClick = { navController.navigate(Screen.Performance.route) }) {
                        Icon(Icons.Default.BarChart, contentDescription = "Performa", tint = Color(0xFF4F46E5))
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
            // Status Filter
            ScrollableTabRow(
                selectedTabIndex = statuses.indexOfFirst { it.first == selectedStatus },
                edgePadding = 16.dp,
                containerColor = Color.White,
                contentColor = Color(0xFF4F46E5),
                divider = {}
            ) {
                statuses.forEach { status ->
                    Tab(
                        selected = selectedStatus == status.first,
                        onClick = { selectedStatus = status.first },
                        text = { Text(status.second, fontSize = 12.sp, fontWeight = FontWeight.Bold) }
                    )
                }
            }

            PullToRefreshBox(
                isRefreshing = isRefreshing,
                onRefresh = {
                    isRefreshing = true
                    scope.launch {
                        fetchHistory()
                        isRefreshing = false
                    }
                }
            ) {
                if (isLoading) {
                    Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        CircularProgressIndicator(color = Color(0xFF4F46E5))      
                    }
                } else if (transactions.isEmpty()) {
                    Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        Column(horizontalAlignment = Alignment.CenterHorizontally) {
                            Icon(Icons.Default.History, contentDescription = null, modifier = Modifier.size(64.dp), tint = Color.LightGray)
                            Spacer(modifier = Modifier.height(16.dp))
                            Text("Belum ada riwayat penagihan.", color = Color.Gray)
                        }
                    }
                } else {
                    LazyColumn(
                        modifier = Modifier.fillMaxSize(),
                        contentPadding = PaddingValues(24.dp),
                        verticalArrangement = Arrangement.spacedBy(16.dp)
                    ) {
                        items(transactions) { transaksi ->
                            TransactionItem(transaksi) {
                                navController.navigate(Screen.Kwitansi.createRoute(transaksi.id))
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun TransactionItem(transaksi: Transaksi, onClick: () -> Unit) {
    val dateFormat = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss.SSSSSS'Z'", Locale.getDefault())
    val displayFormat = SimpleDateFormat("dd MMM yyyy, HH:mm", Locale("id", "ID"))
    val dateStr = try {
        val date = dateFormat.parse(transaksi.createdAt)
        date?.let { displayFormat.format(it) } ?: transaksi.createdAt
    } catch (e: Exception) {
        transaksi.createdAt
    }

    val nominalFormatted = transaksi.nominalBayar.formatRupiah()

    Surface(
        modifier = Modifier
            .fillMaxWidth()
            .clickable { onClick() },
        shape = RoundedCornerShape(16.dp),
        color = Color.White,
        shadowElevation = 2.dp
    ) {
        Row(
            modifier = Modifier.padding(16.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Surface(
                modifier = Modifier.size(48.dp),
                shape = RoundedCornerShape(12.dp),
                color = Color(0xFFEEF2FF)
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Icon(Icons.Default.Article, contentDescription = null, tint = Color(0xFF4F46E5))
                }
            }
            Spacer(modifier = Modifier.width(16.dp))
            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = transaksi.wajibPajak?.nama ?: "Wajib Pajak",
                    fontWeight = FontWeight.Bold,
                    fontSize = 15.sp,
                    color = Color(0xFF1E293B)
                )
                Text(
                    text = "NOP: ${transaksi.wajibPajak?.nop ?: "-"} (${transaksi.wajibPajak?.dusun ?: "-"})",
                    fontSize = 11.sp,
                    color = Color(0xFF64748B)
                )
                Spacer(modifier = Modifier.height(4.dp))
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        text = nominalFormatted,
                        fontSize = 13.sp,
                        fontWeight = FontWeight.Black,
                        color = Color(0xFF10B981)
                    )
                    Spacer(modifier = Modifier.width(8.dp))
                    Text(
                        text = "•",
                        fontSize = 13.sp,
                        color = Color(0xFFCBD5E1)
                    )
                    Spacer(modifier = Modifier.width(8.dp))
                    Text(
                        text = dateStr,
                        fontSize = 10.sp,
                        color = Color(0xFF94A3B8)
                    )
                }
            }
            IconButton(onClick = onClick) {
                Icon(
                    Icons.Default.PictureAsPdf,
                    contentDescription = "Lihat PDF",
                    tint = Color(0xFFEF4444)
                )
            }
        }
    }
}
