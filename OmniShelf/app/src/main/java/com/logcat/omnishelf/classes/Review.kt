package com.logcat.omnishelf.classes

data class Review(
    val id: Int,
    val rating: Int,
    val comment: String? = null,
    val id_user: Int? = null,
    val id_media: Int? = null,
    val updated_at: String? = null,
    val username: String? = null,
    val user_name: String? = null,
    val avatar_url: String? = null,
    val media_title: String? = null,
    val media_type: String? = null,
    val media_creator: String? = null,
    val media_year: Int? = null,
    val media_poster_url: String? = null,
    val media_banner_url: String? = null,
    val shelf_status: String? = null,
)