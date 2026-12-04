package com.logcat.omnishelf.classes

import android.app.Application
import androidx.appcompat.app.AppCompatDelegate

class OmniShelfApp : Application() {
    override fun onCreate() {
        super.onCreate()
        val shared = getSharedPreferences(packageName, MODE_PRIVATE)
        val isDarkMode = shared.getBoolean("isDarkMode", true)
        if (isDarkMode) {
            AppCompatDelegate.setDefaultNightMode(AppCompatDelegate.MODE_NIGHT_YES)
        } else {
            AppCompatDelegate.setDefaultNightMode(AppCompatDelegate.MODE_NIGHT_NO)
        }
    }
}