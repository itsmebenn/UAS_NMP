package com.logcat.omnishelf.classes

import java.io.Serializable

data class Genre(
    val id: Int,
    val name: String,
    var isSelected: Boolean = false
) : Serializable
