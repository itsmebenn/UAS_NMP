package com.logcat.omnishelf.classes

data class MediaItem(
    val id: Int,
    val title: String,
    val poster_url: String,
    val banner_url: String,
    val type: String? = null,
    val creator: String? = null,
    val release_year: Int? = null,
    val description: String? = null,
    val avg_rating: Double? = null,
    val rating_count: Int? = null
) {
    override fun toString(): String {
        return "MediaItem(id=$id, title='$title', cover_url='$poster_url', " +
                "type=$type, creator=$creator, release_year=$release_year, " +
                "description=$description, avg_rating=$avg_rating, rating_count=$rating_count)"
    }
}
