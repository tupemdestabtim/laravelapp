package com.em.pbb.data.model

import com.google.gson.annotations.SerializedName

data class Transaksi(
    val id: Int,
    @SerializedName("nomor_dokumen")   val nomorDokumen: String? = null,
    @SerializedName("wajib_pajak_id")  val wajibPajakId: Int? = null,
    @SerializedName("user_id")         val userId: Int? = null,
    @SerializedName("nominal_bayar")   val nominalBayar: String? = null,
    @SerializedName("is_kurang_bayar") val isKurangBayar: Boolean = false,
    @SerializedName("metode_pembayaran") val metodePembayaran: String? = null,
    @SerializedName("foto_bukti")      val fotoBukti: String? = null,
    val status: String,
    @SerializedName("status_setoran")  val statusSetoran: String? = null,
    val latitude: Double? = null,
    val longitude: Double? = null,
    @SerializedName("created_at")      val createdAt: String,
    @SerializedName("wajib_pajak")     val wajibPajak: WajibPajakHistory? = null
)

data class WajibPajakHistory(
    val nama: String?,
    val nop: String?,
    val dusun: String?
)
