package com.em.pbb.ui.screens

import android.util.Log
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.Search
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
import com.em.pbb.ui.Screen
import com.em.pbb.data.api.RetrofitClient
import com.em.pbb.data.model.WajibPajak
import com.em.pbb.utils.SessionManager
import com.em.pbb.utils.formatRupiah
import kotlinx.coroutines.launch

import androidx.compose.material3.pulltorefresh.PullToRefreshBox
import androidx.compose.material3.pulltorefresh.rememberPullToRefreshState

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun WajibPajakListScreen(navController: NavController) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val sessionManager = remember { SessionManager(context) }
    val user = sessionManager.fetchUser()
    val token = "Bearer ${sessionManager.fetchAuthToken()}"
    
    var wpList by remember { mutableStateOf<List<WajibPajak>>(emptyList()) }
    var isLoading by remember { mutableStateOf(false) }
    var isRefreshing by remember { mutableStateOf(false) }
    var errorMsg by remember { mutableStateOf<String?>(null) }
    var page by remember { mutableStateOf(1) }
    var isLastPage by remember { mutableStateOf(false) }
    var searchQuery by remember { mutableStateOf("") }
    
    val listState = rememberLazyListState()

    // Simplified load more trigger
    val shouldLoadMore = remember {
        derivedStateOf {
            val lastItem = listState.layoutInfo.visibleItemsInfo.lastOrNull()
            lastItem != null && lastItem.index >= wpList.size - 1 && !isLoading && !isLastPage && !isRefreshing
        }
    }

    val fetchWajibPajak = suspend {
        try {
            val response = RetrofitClient.instance.getWajibPajak(token, user?.dusunId, page)

            if (response.isSuccessful && response.body() != null) {
                val paginatedResponse = response.body()!!
                val newData = paginatedResponse.data ?: emptyList()

                if (page == 1) wpList = newData else wpList = wpList + newData

                if (newData.isEmpty() || page >= paginatedResponse.last_page) {
                    isLastPage = true
                } else {
                    page++
                }
            } else if (response.code() == 401) {
                errorMsg = "Sesi berakhir. Silakan login kembali."
            } else {
                errorMsg = "Error: ${response.code()}"
            }
        } catch (e: Exception) {
            Log.e("API_ERROR", e.message ?: "Unknown Error")
        }
    }

    LaunchedEffect(shouldLoadMore.value, searchQuery) {
        if (shouldLoadMore.value || wpList.isEmpty()) {
            isLoading = true
            fetchWajibPajak()
            isLoading = false
        }
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Daftar Wajib Pajak", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = { navController.popBackStack() }) {
                        Icon(Icons.Default.ArrowBack, contentDescription = null)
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
            // Search Bar
            Surface(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(24.dp),
                shape = RoundedCornerShape(16.dp),
                color = Color.White,
                shadowElevation = 2.dp
            ) {
                TextField(
                    value = searchQuery,
                    onValueChange = { searchQuery = it },
                    placeholder = { Text("Ketik NOP atau Nama...") },
                    leadingIcon = { Icon(Icons.Default.Search, contentDescription = null, tint = Color(0xFF94A3B8)) },
                    modifier = Modifier.fillMaxWidth(),
                    colors = TextFieldDefaults.colors(
                        focusedContainerColor = Color.Transparent,
                        unfocusedContainerColor = Color.Transparent,
                        focusedIndicatorColor = Color.Transparent,
                        unfocusedIndicatorColor = Color.Transparent
                    ),
                    singleLine = true
                )
            }

            // FILTER DENGAN NULL SAFETY (Perbaikan Error 1 & 2)
            val filteredList = wpList.filter { 
                it.nama?.contains(searchQuery, ignoreCase = true) == true || 
                it.nop?.contains(searchQuery) == true
            }

            PullToRefreshBox(
                isRefreshing = isRefreshing,
                onRefresh = {
                    isRefreshing = true
                    page = 1
                    isLastPage = false
                    scope.launch {
                        fetchWajibPajak()
                        isRefreshing = false
                    }
                }
            ) {
                LazyColumn(
                    state = listState,
                    modifier = Modifier.fillMaxSize(),
                    contentPadding = PaddingValues(horizontal = 24.dp, vertical = 8.dp),
                    verticalArrangement = Arrangement.spacedBy(16.dp)
                ) {
                    items(filteredList) { wp ->
                        WajibPajakCard(wp) {
                            if (wp.latestTransaksi?.status == "lunas") {
                                // Jika lunas, arahkan ke Kwitansi (Sudah tidak boleh edit)
                                wp.id.let { id ->
                                    // Cari ID transaksi lunas jika tersedia, atau arahkan ke history
                                    navController.navigate(Screen.History.route)
                                }
                            } else {
                                // Jika belum lunas (proses/ditolak/belum bayar), masuk ke form
                                navController.navigate(Screen.PenagihanForm.createRoute(wp.id))
                            }
                        }
                    }

                    if (isLoading) {
                        item {
                            Box(modifier = Modifier.fillMaxWidth().padding(16.dp), contentAlignment = Alignment.Center) {
                                CircularProgressIndicator(color = Color(0xFF4F46E5))
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun WajibPajakCard(wp: WajibPajak, onClick: () -> Unit) {
    Surface(
        modifier = Modifier
            .fillMaxWidth()
            .clickable { onClick() },
        shape = RoundedCornerShape(20.dp),
        color = Color.White,
        shadowElevation = 1.dp
    ) {
        Column(modifier = Modifier.padding(20.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(
                    text = wp.nop ?: "-",
                    fontSize = 10.sp,
                    fontWeight = FontWeight.Black,
                    color = Color(0xFF4F46E5),
                    modifier = Modifier
                        .background(Color(0xFFEEF2FF), RoundedCornerShape(4.dp))
                        .padding(horizontal = 6.dp, vertical = 2.dp)
                )
                
                val statusText = when (wp.latestTransaksi?.status) {
                    "lunas" -> "LUNAS"
                    "proses" -> "MENUNGGU AUDIT"
                    "ditolak" -> "DITOLAK"
                    else -> if (wp.status == "Lunas") "LUNAS" else "BELUM BAYAR"
                }

                val statusColor = when (wp.latestTransaksi?.status) {
                    "lunas" -> Color(0xFF059669)
                    "proses" -> Color(0xFFD97706)
                    "ditolak" -> Color(0xFFDC2626)
                    else -> if (wp.status == "Lunas") Color(0xFF059669) else Color(0xFFDC2626)
                }

                val statusBg = when (wp.latestTransaksi?.status) {
                    "lunas" -> Color(0xFFECFDF5)
                    "proses" -> Color(0xFFFEF3C7)
                    "ditolak" -> Color(0xFFFEF2F2)
                    else -> if (wp.status == "Lunas") Color(0xFFECFDF5) else Color(0xFFFEF2F2)
                }

                Text(
                    text = statusText,
                    fontSize = 9.sp,
                    fontWeight = FontWeight.Black,
                    color = statusColor,
                    modifier = Modifier
                        .background(statusBg, RoundedCornerShape(100.dp))
                        .padding(horizontal = 8.dp, vertical = 4.dp)
                )
            }
            Spacer(modifier = Modifier.height(12.dp))
            // FIX NULL SAFETY (Perbaikan Error 3)
            Text(
                text = wp.nama ?: "Tanpa Nama",
                fontSize = 15.sp,
                fontWeight = FontWeight.Bold,
                color = Color(0xFF1E293B)
            )
            Spacer(modifier = Modifier.height(4.dp))
            Text(
                text = "Total: ${wp.total.formatRupiah()}",
                fontSize = 13.sp,
                fontWeight = FontWeight.Black,
                color = Color(0xFF0F172A)
            )
            
            if (wp.latestTransaksi?.status == "ditolak" && !wp.latestTransaksi.catatanVerifikasi.isNullOrEmpty()) {
                Spacer(modifier = Modifier.height(8.dp))
                Text(
                    text = "Alasan Ditolak: ${wp.latestTransaksi.catatanVerifikasi}",
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Medium,
                    color = Color(0xFFDC2626),
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(Color(0xFFFEF2F2), RoundedCornerShape(8.dp))
                        .padding(8.dp)
                )
            }
        }
    }
}
