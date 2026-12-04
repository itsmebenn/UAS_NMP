package com.logcat.omnishelf.classes

data class Feed(
    val id: Int,
    val action_type: String,
    val created_at: String,
    val user: UserProfile,
    val media: MediaItem,
    val review: Review? = null,
    var my_shelf_status: String? = null,
    var my_collection_id: ArrayList<Int>? = null
)
