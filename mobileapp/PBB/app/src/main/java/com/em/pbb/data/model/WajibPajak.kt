package com.em.pbb.data.model

import com.google.gson.annotations.SerializedName

data class WajibPajak(
    val id: Int,
    @SerializedName("id_client") val idClient: String? = null,
    val nama: String? = "",
    val nop: String? = "",
    @SerializedName("nominal_pajak") val pokok: String? = "0",
    val denda: String? = "0",
    val total: String? = "0",
    val tahun: String? = "",
    @SerializedName("status_pembayaran") val status: String? = "Belum Bayar",
    val dusun: Dusun? = null,
    @SerializedName("latest_transaksi") val latestTransaksi: LatestTransaksi? = null
)

data class LatestTransaksi(
    val status: String?,
    @SerializedName("catatan_verifikasi") val catatanVerifikasi: String?
)

data class Dusun(
    val id: Int,
    @SerializedName("nama_dusun") val namaDusun: String? = ""
)
