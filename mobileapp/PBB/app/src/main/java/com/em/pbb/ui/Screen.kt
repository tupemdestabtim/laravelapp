package com.em.pbb.ui

sealed class Screen(val route: String) {
    object Login : Screen("login")
    object Home : Screen("home")
    object WajibPajakList : Screen("wajib_pajak_list")
    object PenagihanForm : Screen("penagihan_form/{wpId}") {
        fun createRoute(wpId: Int) = "penagihan_form/$wpId"
    }
    object Kwitansi : Screen("kwitansi/{transaksiId}") {
        fun createRoute(transaksiId: Int) = "kwitansi/$transaksiId"
    }
    object History : Screen("history")
    object Performance : Screen("performance")
    object Notifications : Screen("notifications")
}
