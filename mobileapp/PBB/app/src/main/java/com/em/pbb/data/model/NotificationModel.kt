package com.em.pbb.data.model

import com.google.gson.annotations.SerializedName

data class NotificationModel(
    val id: String,
    val data: NotificationData,
    @SerializedName("read_at") val readAt: String?,
    @SerializedName("created_at") val createdAt: String
)

data class NotificationData(
    val title: String,
    val message: String,
    val type: String,
    @SerializedName("transaksi_id") val transaksiId: Int?,
    @SerializedName("nomor_dokumen") val nomorDokumen: String?
)
