package com.logcat.omnishelf.classes

data class MediaDetail(
    val id: Int,
    val title: String,
    val type: String,
    val creator: String,
    val release_year: Int,
    val description: String? = null,
    val poster_url: String,
    val banner_url: String,
    val avg_rating: Double = 0.0,
    val rating_count: Int = 0,
    val rating_sum: Int? = null,
    val created_at: String? = null,
    val metadata: MediaMetadata? = null,
    val genres: ArrayList<Genre> = ArrayList(),
    val my_rating: Int? = null,
    val my_review: String? = null,
    val shelf_status: String? = null,
    val collection_ids: ArrayList<Int>? = null,
    val personal_notes: ArrayList<PersonalNotes>? = null
)
