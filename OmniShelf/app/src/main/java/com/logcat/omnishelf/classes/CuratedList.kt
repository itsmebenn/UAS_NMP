package com.logcat.omnishelf.classes

data class CuratedList(
    val id: Int,
    val title: String,
    val description: String? = null,
    val media_type: String = "all",
    val sort_order: Int = 0,
    val item_count: Int = 0,
    val poster_url: String? = null,
    val banner_url: String? = null,
    val created_at: String? = null,
    val items: ArrayList<MediaItem>? = null
)
