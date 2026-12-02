package com.logcat.omnishelf

data class Feed(
    val id: Int,
    val action_type: String,
    val created_at: String,
    val user: UserProfile,
    val media: MediaItem,
    val review: Review? = null,
    val my_shelf_status: String? = null
)
