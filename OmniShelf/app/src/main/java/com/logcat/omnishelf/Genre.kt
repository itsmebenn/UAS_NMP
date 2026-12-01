package com.logcat.omnishelf

import android.os.Parcelable
import java.io.Serializable

data class Genre(
    val id: Int,
    val name: String,
    var isSelected: Boolean = false
) : Serializable
