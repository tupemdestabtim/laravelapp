package com.em.pbb.data.model

import com.google.gson.annotations.SerializedName

data class PerformanceStats(
    val target: Double,
    val realisasi: Double,
    val persentase: Double,
    @SerializedName("wp_total") val wpTotal: Int,
    @SerializedName("wp_lunas") val wpLunas: Int,
    @SerializedName("wp_proses") val wpProses: Int,
    val range: String,
    @SerializedName("start_date") val startDate: String?,
    @SerializedName("end_date") val endDate: String?
)
