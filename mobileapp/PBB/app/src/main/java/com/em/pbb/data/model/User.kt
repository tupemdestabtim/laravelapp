package com.em.pbb.data.model

import com.google.gson.annotations.SerializedName

data class User(
    val id: Int,
    val name: String,
    val email: String,
    val role: String,
    @SerializedName("dusun_id") val dusunId: Int?,
    val dusun: Dusun? = null
)

data class LoginResponse(
    val token: String,
    val user: User,
    val stats: Map<String, Any>? = null
)

data class UserProfileResponse(
    val user: User,
    val stats: Map<String, Any>
)
