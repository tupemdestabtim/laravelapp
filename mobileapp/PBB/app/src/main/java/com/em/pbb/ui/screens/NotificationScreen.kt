package com.em.pbb.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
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
import com.em.pbb.data.model.NotificationModel
import com.em.pbb.ui.Screen
import com.em.pbb.utils.SessionManager
import kotlinx.coroutines.launch
import java.text.SimpleDateFormat
import java.util.*

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun NotificationScreen(navController: NavController) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val sessionManager = remember { SessionManager(context) }
    val token = "Bearer ${sessionManager.fetchAuthToken()}"

    var notifications by remember { mutableStateOf<List<NotificationModel>>(emptyList()) }
    var isLoading by remember { mutableStateOf(true) }

    val fetchNotifications = suspend {
        try {
            val response = RetrofitClient.instance.getNotifications(token, 1)
            if (response.isSuccessful) {
                notifications = response.body()?.data ?: emptyList()
            }
        } catch (e: Exception) {
            // Error handling
        }
    }

    LaunchedEffect(Unit) {
        isLoading = true
        fetchNotifications()
        isLoading = false
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Notifikasi", fontWeight = FontWeight.Black) },
                navigationIcon = {
                    IconButton(onClick = { navController.popBackStack() }) {
                        Icon(Icons.Default.ArrowBack, contentDescription = "Kembali")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(containerColor = Color.White)
            )
        }
    ) { padding ->
        if (isLoading) {
            Box(modifier = Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Color(0xFF4F46E5))
            }
        } else if (notifications.isEmpty()) {
            Box(modifier = Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                Column(horizontalAlignment = Alignment.CenterHorizontally) {
                    Icon(
                        imageVector = Icons.Default.NotificationsOff,
                        contentDescription = null,
                        modifier = Modifier.size(64.dp),
                        tint = Color.LightGray
                    )
                    Spacer(modifier = Modifier.height(16.dp))
                    Text("Belum ada notifikasi.", color = Color.Gray)
                }
            }
        } else {
            LazyColumn(
                modifier = Modifier.fillMaxSize().padding(padding).background(Color(0xFFF8FAFC)),
                contentPadding = PaddingValues(24.dp),
                verticalArrangement = Arrangement.spacedBy(16.dp)
            ) {
                items(notifications) { notification ->
                    NotificationItem(notification) {
                        scope.launch {
                            RetrofitClient.instance.markNotificationRead(token, notification.id)
                            fetchNotifications()
                        }
                        // Navigate if it's a transaction notification
                        notification.data.transaksiId?.let { id ->
                            navController.navigate(Screen.Kwitansi.createRoute(id))
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun NotificationItem(notification: NotificationModel, onClick: () -> Unit) {
    val isRead = notification.readAt != null
    
    Surface(
        modifier = Modifier
            .fillMaxWidth()
            .clickable { onClick() },
        shape = RoundedCornerShape(16.dp),
        color = if (isRead) Color.White else Color(0xFFEEF2FF),
        shadowElevation = if (isRead) 1.dp else 2.dp
    ) {
        Row(
            modifier = Modifier.padding(16.dp),
            verticalAlignment = Alignment.Top
        ) {
            Surface(
                modifier = Modifier.size(40.dp),
                shape = CircleShape,
                color = if (notification.data.type == "incoming") Color(0xFF10B981).copy(alpha = 0.1f) else Color(0xFF4F46E5).copy(alpha = 0.1f)
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Icon(
                        imageVector = if (notification.data.type == "incoming") Icons.Default.ArrowDownward else Icons.Default.Info,
                        contentDescription = null,
                        tint = if (notification.data.type == "incoming") Color(0xFF10B981) else Color(0xFF4F46E5),
                        modifier = Modifier.size(20.dp)
                    )
                }
            }
            
            Spacer(modifier = Modifier.width(16.dp))
            
            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = notification.data.title,
                    fontWeight = FontWeight.Bold,
                    fontSize = 14.sp,
                    color = Color(0xFF1E293B)
                )
                Text(
                    text = notification.data.message,
                    fontSize = 12.sp,
                    color = Color(0xFF64748B),
                    lineHeight = 18.sp
                )
                Spacer(modifier = Modifier.height(4.dp))
                Text(
                    text = formatNotificationTime(notification.createdAt),
                    fontSize = 10.sp,
                    color = Color(0xFF94A3B8)
                )
            }
            
            if (!isRead) {
                Box(
                    modifier = Modifier
                        .size(8.dp)
                        .background(Color(0xFF4F46E5), CircleShape)
                )
            }
        }
    }
}

fun formatNotificationTime(dateStr: String): String {
    return try {
        val sdf = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss.SSSSSS'Z'", Locale.getDefault())
        val date = sdf.parse(dateStr)
        val outSdf = SimpleDateFormat("dd MMM, HH:mm", Locale.getDefault())
        outSdf.format(date ?: Date())
    } catch (e: Exception) {
        dateStr
    }
}
