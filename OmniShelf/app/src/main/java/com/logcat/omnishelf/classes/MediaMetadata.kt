package com.logcat.omnishelf.classes

data class MediaMetadata(
    val external_url: String? = null,
    // Movie
    val duration_minutes: Int? = null,
    val trailer_url: String? = null,
    val cast: String? = null,
    val age_rating: String? = null,
    val studio: String? = null,
    // Book & Game
    val publisher: String? = null,
    // Book
    val page_count: Int? = null,
    val isbn: String? = null,
    // Music
    val duration_seconds: Int? = null,
    val record_label: String? = null,
    // Game
    val platform: String? = null,
    val estimated_hours: Int? = null
)
