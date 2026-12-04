package com.logcat.omnishelf.classes

data class Collection(
    val id: Int,
    var name: String,
    var item_count: Int = 0,
    var visibility: String = "private",
    var poster_url: String? = null,
    var banner_url: String? = null,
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
