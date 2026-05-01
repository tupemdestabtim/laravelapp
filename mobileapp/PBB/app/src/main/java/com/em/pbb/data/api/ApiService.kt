package com.em.pbb.data.api

import com.em.pbb.data.model.*
import okhttp3.MultipartBody
import okhttp3.RequestBody
import retrofit2.Response
import retrofit2.http.*

interface ApiService {
    @Headers("Accept: application/json")
    @GET("app-settings")
    suspend fun getAppSettings(): Response<AppSettings>

    @Headers("Accept: application/json")
    @POST("login")
    suspend fun login(@Body body: Map<String, String>): Response<LoginResponse>

    @Headers("Accept: application/json")
    @GET("me")
    suspend fun getProfile(@Header("Authorization") token: String): Response<User>

    @Headers("Accept: application/json")
    @GET("wajib-pajak")
    suspend fun getWajibPajak(
        @Header("Authorization") token: String,
        @Query("dusun_id") dusunId: Int?,
        @Query("page") page: Int
    ): Response<PaginatedResponse<WajibPajak>>

    @Headers("Accept: application/json")
    @GET("wajib-pajak/search")
    suspend fun searchWajibPajak(
        @Header("Authorization") token: String,
        @Query("nop") nop: String
    ): Response<WajibPajak>

    @Headers("Accept: application/json")
    @GET("wajib-pajak/{id}")
    suspend fun getWajibPajakDetail(
        @Header("Authorization") token: String,
        @Path("id") id: Int
    ): Response<WajibPajak>

    @Headers("Accept: application/json")
    @GET("metode-pembayaran")
    suspend fun getMetodePembayaran(
        @Header("Authorization") token: String
    ): Response<List<MetodePembayaran>>

    @Multipart
    @POST("transaksi")
    suspend fun postTransaksi(
        @Header("Authorization") token: String,
        @Part("wajib_pajak_id") wpId: RequestBody,
        @Part("nominal_bayar") nominalBayar: RequestBody,
        @Part("metode_pembayaran") metodePembayaran: RequestBody,
        @Part("latitude") lat: RequestBody,
        @Part("longitude") lng: RequestBody,
        @Part fotoBukti: MultipartBody.Part,
        @Part tanda_tangan_wp: MultipartBody.Part,
        @Part tanda_tangan_kadus: MultipartBody.Part,
        @Part buktiTransfer: MultipartBody.Part? = null
    ): Response<Transaksi>

    @Headers("Accept: application/json")
    @GET("transaksi/my")
    suspend fun getMyTransactions(
        @Header("Authorization") token: String,
        @Query("status") status: String? = null,
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null
    ): Response<List<Transaksi>>

    @Headers("Accept: application/json")
    @GET("transaksi/performance")
    suspend fun getPerformance(
        @Header("Authorization") token: String,
        @Query("range") range: String = "all",
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null
    ): Response<PerformanceStats>

    @Headers("Accept: application/json")
    @GET("notifications")
    suspend fun getNotifications(
        @Header("Authorization") token: String,
        @Query("page") page: Int
    ): Response<PaginatedResponse<NotificationModel>>

    @Headers("Accept: application/json")
    @POST("notifications/{id}/read")
    suspend fun markNotificationRead(
        @Header("Authorization") token: String,
        @Path("id") id: String
    ): Response<Map<String, String>>

    @Streaming
    @GET("transaksi/{id}/kwitansi")
    suspend fun downloadKwitansi(
        @Header("Authorization") token: String,
        @Path("id") id: Int
    ): Response<okhttp3.ResponseBody>
}
