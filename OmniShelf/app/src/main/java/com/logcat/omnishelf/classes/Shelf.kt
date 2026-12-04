package com.logcat.omnishelf.classes

data class Shelf(
    val status: String,
    val item_count: Int = 0,
    val poster_url: String? = null,
    val banner_url: String? = null,
    val user_id: Int? = null,
    val visibility: String? = null,
    val updated_at: String? = null,
    val owner_username: String? = null,
    val owner_name: String? = null,
    val owner_avatar_url: String? = null,
    val items: List<MediaItem>? = null
)
