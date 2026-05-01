package com.em.pbb

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.Scaffold
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.em.pbb.ui.Screen
import com.em.pbb.ui.theme.PBBTheme
import com.em.pbb.ui.screens.*

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContent {
            PBBTheme {
                val navController = rememberNavController()
                NavHost(
                    navController = navController,
                    startDestination = Screen.Login.route
                ) {
                    composable(Screen.Login.route) {
                        LoginScreen(navController)
                    }
                    composable(Screen.Home.route) {
                        HomeScreen(navController)
                    }
                    composable(Screen.WajibPajakList.route) {
                        WajibPajakListScreen(navController)
                    }
                    composable(
                        route = Screen.PenagihanForm.route,
                        arguments = listOf(navArgument("wpId") { type = NavType.IntType })
                    ) { backStackEntry ->
                        val wpId = backStackEntry.arguments?.getInt("wpId") ?: 0  
                        PenagihanFormScreen(navController, wpId)
                    }
                    composable(Screen.History.route) {
                        HistoryScreen(navController)
                    }
                    composable(Screen.Performance.route) {
                        PerformanceScreen(navController)
                    }
                    composable(Screen.Notifications.route) {
                        NotificationScreen(navController)
                    }
                    composable(
                        route = Screen.Kwitansi.route,
                        arguments = listOf(navArgument("transaksiId") { type = NavType.IntType })
                    ) { backStackEntry ->
                        val transaksiId = backStackEntry.arguments?.getInt("transaksiId") ?: 0
                        KwitansiScreen(navController, transaksiId)
                    }
                }
            }
        }
    }
}
