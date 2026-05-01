package com.em.pbb.utils

import java.text.NumberFormat
import java.util.Locale

/**
 * Extension untuk mengubah tipe data Any? (String, Int, Double) ke Double secara aman.
 */
fun Any?.toSafeDouble(): Double {
    return when (this) {
        is Number -> this.toDouble()
        is String -> this.toDoubleOrNull() ?: 0.0
        else -> 0.0
    }
}

/**
 * Helper untuk format angka dengan ribuan standar Indonesia.
 * Contoh: 82330 -> 82.330
 */
fun formatNumberId(value: Any?): String {
    val amount = value.toSafeDouble()
    val formatter = NumberFormat.getInstance(Locale("id", "ID"))
    return formatter.format(amount)
}

/**
 * Helper untuk format Rupiah secara aman dari berbagai tipe data.
 * Contoh: "82330" -> Rp 82.330
 */
fun Any?.formatRupiah(): String {
    val amount = this.toSafeDouble()
    val localeID = Locale("id", "ID")
    val numberFormat = NumberFormat.getCurrencyInstance(localeID)
    numberFormat.maximumFractionDigits = 0
    
    val formatted = numberFormat.format(amount)
    return if (!formatted.contains("Rp ")) {
        formatted.replace("Rp", "Rp ")
    } else {
        formatted
    }
}
