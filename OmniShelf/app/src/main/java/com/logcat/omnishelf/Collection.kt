package com.logcat.omnishelf

data class Collection(
    val id: Int,
    val name: String,
    val item_count: Int = 0,
    val visibility: String = "private",
    val poster_url: String? = null,
    val banner_url: String? = null,
    val description: String? = null,
    val user_id: Int? = null,
    val created_at: String? = null,
    val updated_at: String? = null,
    val owner_username: String? = null,
    val owner_name: String? = null,
    val owner_avatar_url: String? = null,
    val items: List<MediaItem>? = null,
    var isSelected: Boolean = false
)
