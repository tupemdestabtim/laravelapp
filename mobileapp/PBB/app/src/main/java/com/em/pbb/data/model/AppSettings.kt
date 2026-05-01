package com.em.pbb.data.model

import com.google.gson.annotations.SerializedName

data class AppSettings(
    @SerializedName("nama_desa") val namaDesa: String,
    @SerializedName("app_logo_url") val appLogoUrl: String?,
    @SerializedName("version_code") val versionCode: Int,
    @SerializedName("force_update") val forceUpdate: Boolean,
    @SerializedName("download_url") val downloadUrl: String?
)
