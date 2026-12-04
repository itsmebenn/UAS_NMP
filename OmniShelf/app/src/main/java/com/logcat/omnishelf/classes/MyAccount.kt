package com.logcat.omnishelf.classes

data class MyAccount(
    val id: Int,
    val username: String,
    val name: String,
    val email: String,
    val avatar_url: String? = null,
    val bio: String? = null,
    val show_wishlist: Boolean = true,
    val show_in_progress: Boolean = true,
    val show_completed: Boolean = true,
    val created_at: String? = null,
    val followers_count: Int = 0,
    val following_count: Int = 0,
    val reviews_count: Int = 0,
    val collections_count: Int = 0,
    val public_collections_count: Int = 0,
    val shelf_count: Int = 0
)
