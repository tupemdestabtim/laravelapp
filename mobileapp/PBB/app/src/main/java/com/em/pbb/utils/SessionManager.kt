package com.em.pbb.utils

import android.content.Context
import android.content.SharedPreferences
import com.em.pbb.data.model.User
import com.em.pbb.data.model.AppSettings
import com.google.gson.Gson

class SessionManager(context: Context) {
    private val prefs: SharedPreferences = context.getSharedPreferences("pbb_prefs", Context.MODE_PRIVATE)
    private val gson = Gson()

    fun saveAuthToken(token: String) {
        prefs.edit().putString("auth_token", token).apply()
    }

    fun fetchAuthToken(): String? {
        return prefs.getString("auth_token", null)
    }

    fun saveUser(user: User) {
        val json = gson.toJson(user)
        prefs.edit().putString("user_data", json).apply()
    }

    fun fetchUser(): User? {
        val json = prefs.getString("user_data", null)
        return if (json != null) gson.fromJson(json, User::class.java) else null  
    }

    fun saveStats(stats: Map<String, Any>) {
        val json = gson.toJson(stats)
        prefs.edit().putString("performance_stats", json).apply()
    }

    fun fetchStats(): Map<String, Any>? {
        val json = prefs.getString("performance_stats", null)
        return if (json != null) gson.fromJson(json, Map::class.java) as? Map<String, Any> else null
    }

    fun saveSettings(settings: AppSettings) {
        val json = gson.toJson(settings)
        prefs.edit().putString("app_settings", json).apply()
    }

    fun fetchSettings(): AppSettings? {
        val json = prefs.getString("app_settings", null)
        return if (json != null) gson.fromJson(json, AppSettings::class.java) else null
    }

    fun logout() {
        prefs.edit().clear().apply()
    }
}
