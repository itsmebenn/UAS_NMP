package com.logcat.omnishelf.activity

import android.content.ActivityNotFoundException
import android.content.Intent
import android.graphics.Color
import android.graphics.ColorMatrix
import android.graphics.ColorMatrixColorFilter
import android.net.Uri
import android.os.Bundle
import android.util.Log
import android.view.Menu
import android.view.MenuItem
import android.view.View
import android.view.ViewGroup
import android.view.inputmethod.InputMethodManager
import android.widget.ImageView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.core.widget.doOnTextChanged
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.android.material.button.MaterialButton
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.fragment.CollectionDialogFragment
import com.logcat.omnishelf.classes.Genre
import com.logcat.omnishelf.classes.MediaDetail
import com.logcat.omnishelf.R
import com.logcat.omnishelf.classes.Review
import com.logcat.omnishelf.adapter.ReviewAdapter
import com.logcat.omnishelf.fragment.StatusDialogFragment
import com.logcat.omnishelf.adapter.GenreBadgeAdapter
import java.util.Locale
import com.logcat.omnishelf.databinding.ActivityMediaDetailBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject

class MediaDetailActivity : AppCompatActivity() {
    private lateinit var binding: ActivityMediaDetailBinding
    var reviewList = ArrayList<Review>()
    var genreList = ArrayList<Genre>()
    var isEditingReview = false

    var userReviewBackup = ""
    var userRatingBackup = 0
    var userNotesBackup = ""

    var media_id = 0
    var idUserLogin = 0

    var selectedMedia: MediaDetail = MediaDetail(0, "", "", "", 0, "", "", "", 0.0, 0)

    // Menangani Rating Start
    private var userRating: Int = 0
    private fun setupInteractiveRating() {
        val stars = listOf(
            binding.imgStar1,
            binding.imgStar2,
            binding.imgStar3,
            binding.imgStar4,
            binding.imgStar5
        )
        stars.forEachIndexed { index, imageView ->
            imageView.setOnClickListener {
                if (isEditingReview) {
                    if (index+1 == userRating) {
                        userRating = 0
                        renderStars(stars, userRating.toDouble())
                        binding.txtRating.text = "Give a rating"
                    } else {
                        userRating = index + 1 // index 0 -> bintang 1, dst.
                        renderStars(stars, userRating.toDouble())
                        when (userRating) {
                            1 -> binding.txtRating.text = "Very bad"
                            2 -> binding.txtRating.text = "Poor"
                            3 -> binding.txtRating.text = "Mid"
                            4 -> binding.txtRating.text = "Good"
                            5 -> binding.txtRating.text = "Excellent"
                        }
                    }
                    if (userRating > 0 || !binding.editTextReview.text.isNullOrBlank()) {
                        binding.btnSubmitReview.visibility = View.VISIBLE
                    } else {
                        binding.btnSubmitReview.visibility = View.GONE
                    }
                }
            }
        }
    }

    private fun renderStars(stars: List<ImageView>, rating: Double) {
        for (i in stars.indices) {
            val starNumber = i + 1
            when {
                rating >= starNumber -> {
                    stars[i].setImageResource(R.drawable.ic_star_filled)
                }
                rating >= starNumber - 0.5 -> {
                    stars[i].setImageResource(R.drawable.ic_star_empty)
                }
                else -> {
                    stars[i].setImageResource(R.drawable.ic_star_empty)
                }
            }
        }
    }

    private var toolbarMenu: Menu? = null

    override fun onCreateOptionsMenu(menu: Menu?): Boolean {
        menuInflater.inflate(R.menu.mediadetail_toolbar_menu, menu)
        toolbarMenu = menu
        updateToolbarIconColors(binding.nestedScrollView.scrollY > 600)
        return true
    }

    private fun updateToolbarIconColors(isPastHeader: Boolean) {
        val color = if (isPastHeader) {
            getColor(R.color.md_theme_onSurface)
        } else {
            Color.WHITE
        }
        binding.toolbar.navigationIcon?.setTint(color)
        toolbarMenu?.findItem(R.id.itemShare)?.icon?.setTint(color)
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when (item.itemId) {
            R.id.itemShare-> {
                // build a string according to media detail
                var stringSend = ""

                when (selectedMedia.type) {
                    "movie" -> stringSend += "Let's watch " + selectedMedia.title
                    "book" -> stringSend += "Let's read " + selectedMedia.title
                    "music" -> stringSend += "Listen to " + selectedMedia.title
                    "game" -> stringSend += "Let's play " + selectedMedia.title
                }

                stringSend += " by " + selectedMedia.creator + "\n" + selectedMedia.metadata?.external_url

                val sendIntent: Intent = Intent()
                sendIntent.action = Intent.ACTION_SEND
                sendIntent.putExtra(Intent.EXTRA_TEXT, stringSend)
                sendIntent.type = "text/plain"
                val shareIntent =
                    Intent.createChooser(sendIntent,"Send to")
                startActivity(shareIntent)
            }
            android.R.id.home -> onBackPressed()
        }
        return true
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityMediaDetailBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.txtNoReviews.visibility = View.GONE

        binding.layoutContent.setOnClickListener {
            binding.editTextNotes.clearFocus()
            binding.editTextReview.clearFocus()

            // 2. Turunkan keyboard (CARA TAMBAHAN)
            val imm = getSystemService(INPUT_METHOD_SERVICE) as InputMethodManager
            imm.hideSoftInputFromWindow(binding.editTextNotes.windowToken, 0)
        }

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = ""

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        // Mengubah warna background toolbar & icon saat di-scroll (CARA TAMBAHAN)
        binding.nestedScrollView.setOnScrollChangeListener { _, _, scrollY, _, _ ->
            val threshold = 600 // Ambang batas piksel saat scroll melewati header
            val isPastHeader = scrollY > threshold

            if (isPastHeader) {
                binding.toolbar.setBackgroundColor(getColor(R.color.md_theme_surface))
            } else {
                binding.toolbar.setBackgroundColor(Color.TRANSPARENT)
            }

            if (scrollY > 1000) {
                supportActionBar?.title = selectedMedia.title
            } else {
                supportActionBar?.title = ""
            }

            updateToolbarIconColors(isPastHeader)
        }

        media_id = intent.getIntExtra("media_id", 111)

        val shared = getSharedPreferences(packageName, MODE_PRIVATE)
        idUserLogin = shared.getInt("idUserLogin", 1)

        setupInteractiveRating()

        fetchMediaData()
        fetchReviewsData()

        binding.btnDeleteReview.setOnClickListener {
            val q = Volley.newRequestQueue(it.context)
            val url = "http://70.153.25.84/omnishelf/delete_reviews.php"
            val stringRequest = object : StringRequest(
                Method.POST, url,
                Response.Listener { response ->
                    Log.d("apiresult", response)
                    try {
                        val obj = JSONObject(response)
                        if (obj.getString("status") == "SUCCESS") {
                            Toast.makeText(this, "Review deleted", Toast.LENGTH_SHORT).show()

                            userRating = 0
                            userRatingBackup = 0
                            userReviewBackup = ""
                            isEditingReview = true
                            binding.editTextReview.setText("")
                            binding.txtRating.text = "Give a rating"

                            val stars = listOf(
                                binding.imgStar1,
                                binding.imgStar2,
                                binding.imgStar3,
                                binding.imgStar4,
                                binding.imgStar5
                            )
                            renderStars(stars, 0.0)

                            binding.btnDeleteReview.visibility = View.GONE
                            binding.btnEditReview.visibility = View.GONE
                            binding.btnSubmitReview.visibility = View.GONE
                            binding.textInputLayoutReview.isEnabled = true

                            fetchMediaData()
                            fetchReviewsData()
                        } else {
                            Toast.makeText(this, "Failed to delete review", Toast.LENGTH_SHORT).show()
                        }
                    } catch (e: Exception) {
                        Toast.makeText(this, "Error deleting review", Toast.LENGTH_SHORT).show()
                    }
                },
                Response.ErrorListener { error ->
                    Log.d("apiresult", error.message.toString())
                    Toast.makeText(this, "Failed to delete review", Toast.LENGTH_SHORT).show()
                }
            ) {
                override fun getParams() = hashMapOf(
                    "user_id" to idUserLogin.toString(),
                    "media_id" to media_id.toString(),
                )
            }
            q.add(stringRequest)
        }

        binding.btnEditReview.setOnClickListener {
            if (isEditingReview) {
                userRating = userRatingBackup
                if (userReviewBackup == "null" || userReviewBackup.isBlank()){
                    binding.editTextReview.setText("")
                } else {
                    binding.editTextReview.setText(userReviewBackup)
                }

                val stars = listOf(
                    binding.imgStar1,
                    binding.imgStar2,
                    binding.imgStar3,
                    binding.imgStar4,
                    binding.imgStar5
                )
                when (userRatingBackup) {
                    1 -> binding.txtRating.text = "Very bad"
                    2 -> binding.txtRating.text = "Poor"
                    3 -> binding.txtRating.text = "Mid"
                    4 -> binding.txtRating.text = "Good"
                    5 -> binding.txtRating.text = "Excellent"
                }
                renderStars(stars, userRatingBackup.toDouble())

                isEditingReview = false
                binding.btnEditReview.setText("Edit")
                binding.textInputLayoutReview.isEnabled = false
                binding.btnSubmitReview.visibility = View.GONE
            } else {
                isEditingReview = true
                binding.btnSubmitReview.visibility = View.VISIBLE
                binding.btnEditReview.setText("Cancel")
                binding.textInputLayoutReview.isEnabled = true
            }
        }

        binding.btnEditCancelNotes.setOnClickListener {
            if (binding.btnEditCancelNotes.text == "Edit") {
                binding.btnSaveNotes.visibility = View.VISIBLE
                binding.btnEditCancelNotes.setText("Cancel")
                binding.textInputLayoutNotes.isEnabled = true
                binding.textInputLayoutNotes.requestFocus()
            } else {
                binding.textInputLayoutNotes.isEnabled = false
                binding.btnEditCancelNotes.setText("Edit")
                binding.btnSaveNotes.visibility = View.GONE
                binding.editTextNotes.setText(userNotesBackup)
            }
        }

        binding.btnSaveNotes.setOnClickListener {
            val q = Volley.newRequestQueue(it.context)
            val existingNote = selectedMedia.personal_notes?.firstOrNull()?.notes
            val hasExistingNote = !existingNote.isNullOrBlank() && existingNote != "null"
            val newNoteText = binding.editTextNotes.text.toString().trim()

            val url = when {
                hasExistingNote && newNoteText.isEmpty() -> {
                    "http://70.153.25.84/omnishelf/delete_notes.php?media_id=$media_id&user_id=$idUserLogin"
                }
                hasExistingNote -> {
                    "http://70.153.25.84/omnishelf/update_notes.php"
                }
                else -> {
                    "http://70.153.25.84/omnishelf/add_notes.php"
                }
            }
            val stringRequest = object : StringRequest(
                Method.POST, url,
                Response.Listener { response ->
                    Log.d("apiresult", response)
                    val obj = JSONObject(response)
                    if (obj.getString("status") == "SUCCESS") {
                        Log.d("apiresult", "success: $obj")

                        if (selectedMedia.personal_notes?.get(0)?.notes != null && !newNoteText.isEmpty()) {
                            Toast.makeText(this, "Notes updated", Toast.LENGTH_SHORT).show()
                        } else if (newNoteText.isNotEmpty()) {
                            Toast.makeText(this, "Notes added", Toast.LENGTH_SHORT).show()
                        } else {
                            userNotesBackup = ""
                            Toast.makeText(this, "Notes deleted", Toast.LENGTH_SHORT).show()
                        }

                        binding.textInputLayoutNotes.isEnabled = false
                        binding.btnEditCancelNotes.setText("Edit")
                        fetchMediaData()
                        fetchReviewsData()
                        binding.btnSaveNotes.visibility = View.GONE

                    } else {
                        Log.d("apiresult", "failed")
                        Toast.makeText(this, "Failed to save notes", Toast.LENGTH_SHORT).show()
                    }
                },
                Response.ErrorListener { error ->
                    Log.d("apiresult", error.message.toString())
                    Toast.makeText(this, "Failed to save review", Toast.LENGTH_SHORT).show()
                }
            ) {
                override fun getParams() = hashMapOf(
                    "user_id" to idUserLogin.toString(),
                    "media_id" to media_id.toString(),
                    "notes" to binding.editTextNotes.text.toString()
                )
            }
            q.add(stringRequest)
        }

        binding.btnSubmitReview.setOnClickListener {
            if (userRating != 0) {
                val q = Volley.newRequestQueue(it.context)
                val url = if (selectedMedia.my_rating != null) {
                    "http://70.153.25.84/omnishelf/update_reviews.php"
                } else {
                    "http://70.153.25.84/omnishelf/add_reviews.php"
                }
                val stringRequest = object : StringRequest(
                    Method.POST, url,
                    Response.Listener { response ->
                        Log.d("apiresult", response)
                        val obj = JSONObject(response)
                        if (obj.getString("status") == "SUCCESS") {
                            Log.d("apiresult", "success: $obj")

                            if (selectedMedia.my_rating != null) {
                                Toast.makeText(this, "Review updated", Toast.LENGTH_SHORT).show()
                            } else {
                                Toast.makeText(this, "Review added", Toast.LENGTH_SHORT).show()
                            }

                            isEditingReview = false
                            binding.btnEditReview.setText("Edit")
                            binding.textInputLayoutReview.isEnabled = false
                            binding.btnSubmitReview.visibility = View.GONE

                            fetchMediaData()
                            fetchReviewsData()

                        } else {
                            Log.d("apiresult", "failed")
                            Toast.makeText(this, "Failed to save review", Toast.LENGTH_SHORT).show()
                        }
                    },
                    Response.ErrorListener { error ->
                        Log.d("apiresult", error.message.toString())
                        Toast.makeText(this, "Failed to save review", Toast.LENGTH_SHORT).show()
                    }
                ) {
                    override fun getParams() = hashMapOf(
                        "user_id" to idUserLogin.toString(),
                        "media_id" to media_id.toString(),
                        "rating" to userRating.toString(),
                        "comment" to binding.editTextReview.text.toString()
                    )
                }
                q.add(stringRequest)
            } else {
                Toast.makeText(this, "Please select a rating", Toast.LENGTH_SHORT).show()
            }
        }

        binding.editTextNotes.doOnTextChanged { text, _, _, _ ->
            if (binding.textInputLayoutNotes.isEnabled) {
                if (text.isNullOrBlank() && (userNotesBackup == "" || userNotesBackup == "null")) {
                    binding.btnSaveNotes.visibility = View.GONE
                } else {
                    binding.btnSaveNotes.visibility = View.VISIBLE
                }
            }
        }

        binding.editTextReview.doOnTextChanged { text, _, _, _ ->
            if (binding.textInputLayoutReview.isEnabled) {
                if (text.isNullOrBlank() && userRating == 0) {
                    binding.btnSubmitReview.visibility = View.GONE
                } else {
                    binding.btnSubmitReview.visibility = View.VISIBLE
                }
            }
        }

        binding.btnAddTo.setOnClickListener {
            val detailFragment = StatusDialogFragment.newInstance(idUserLogin, media_id, selectedMedia.shelf_status.toString())
            detailFragment.show(supportFragmentManager, "dialog")
        }

        binding.btnSaveToCollection.setOnClickListener {
            val detailFragment = CollectionDialogFragment.newInstance(
                selectedMedia.collection_ids?: ArrayList<Int>(), idUserLogin, media_id)
            detailFragment.show(supportFragmentManager, "dialog")
        }
    }

    fun fetchMediaData() {
        val q = Volley.newRequestQueue(this)
        val mediaUrl = "http://70.153.25.84/omnishelf/get_media.php?id=$media_id&show_extended=true&user_id=$idUserLogin"
        val stringRequest = StringRequest(
            Request.Method.GET, mediaUrl,
            { response ->
                Log.d("apiresult", response)
                val obj = JSONObject(response)
                if (obj.getString("status") == "SUCCESS") {
                    val data = obj.getJSONArray("data").getJSONObject(0)
                    val sType = object : TypeToken<MediaDetail>() {}.type
                    val newMedia = Gson().fromJson(data.toString(), sType) as MediaDetail
                    selectedMedia = newMedia


                    Log.d("apiresult", newMedia.toString())

                    Picasso.get().load(newMedia.poster_url).into(binding.imgPoster)
                    val cm = ColorMatrix().apply {
                        setSaturation(0.8f)
                        val scale = 0.5f
                        val brightnessMatrix = ColorMatrix().apply {
                            setScale(scale, scale, scale, 1f)
                        }
                        postConcat(brightnessMatrix)
                    }
                    val cf = ColorMatrixColorFilter(cm)
                    binding.imgHeader.colorFilter = cf

                    val headerStars = listOf(
                        binding.smallStar1,
                        binding.smallStar2,
                        binding.smallStar3,
                        binding.smallStar4,
                        binding.smallStar5
                    )
                    renderStars(headerStars, newMedia.avg_rating)

                    Picasso.get().load(newMedia.banner_url).into(binding.imgHeader)
                    binding.txtTitle.text = newMedia.title

                    val minutes = newMedia.metadata?.duration_minutes?.rem(60)
                    val hours = newMedia.metadata?.duration_minutes?.minus(minutes!!)?.div(60)

                    binding.txtDescription.text = newMedia.description
                    binding.txtReviewScore.text = newMedia.avg_rating.toString()
                    binding.txtReviewCount.text = "(" + newMedia.rating_count.toString() + ")"

                    if (!newMedia.personal_notes.isNullOrEmpty()) {
                        binding.textInputLayoutNotes.isEnabled = false
                        binding.btnEditCancelNotes.visibility = View.VISIBLE
                        binding.btnEditCancelNotes.setText("Edit")
                        binding.editTextNotes.setText(newMedia.personal_notes[0].notes)
                        userNotesBackup = newMedia.personal_notes[0].notes
                        binding.btnSaveNotes.visibility = View.GONE
                    } else {
                        userNotesBackup = ""
                        binding.textInputLayoutNotes.isEnabled = true
                        binding.btnEditCancelNotes.visibility = View.GONE
                        binding.btnSaveNotes.visibility = View.GONE
                    }

                    if (newMedia.my_rating != null) {
                        isEditingReview = false
                        binding.btnEditReview.visibility = View.VISIBLE
                        binding.btnDeleteReview.visibility = View.VISIBLE
                        binding.btnEditReview.setText("Edit")
                        binding.btnSubmitReview.visibility = View.GONE
                        binding.textInputLayoutReview.isEnabled = false

                        userRating = newMedia.my_rating
                        userRatingBackup = newMedia.my_rating
                        userReviewBackup = newMedia.my_review.toString()

                        val stars = listOf(
                            binding.imgStar1,
                            binding.imgStar2,
                            binding.imgStar3,
                            binding.imgStar4,
                            binding.imgStar5
                        )
                        when (userRating) {
                            1 -> binding.txtRating.text = "Very bad"
                            2 -> binding.txtRating.text = "Poor"
                            3 -> binding.txtRating.text = "Mid"
                            4 -> binding.txtRating.text = "Good"
                            5 -> binding.txtRating.text = "Excellent"
                        }
                        renderStars(stars, newMedia.my_rating.toDouble())
                    } else {
                        isEditingReview = true
                        binding.btnEditReview.visibility = View.GONE
                        binding.btnDeleteReview.visibility = View.GONE
                        binding.btnSubmitReview.visibility = View.GONE
                        binding.textInputLayoutReview.isEnabled = true
                    }

                    if (!newMedia.my_review.isNullOrEmpty()) {
                        binding.editTextReview.setText(newMedia.my_review)
                    }

                    genreList = newMedia.genres
                    setupGenreList()

                    binding.btnViewTrailer.visibility = View.GONE
                    binding.btnExternalLink.visibility = View.GONE

                    when (newMedia.shelf_status) {
                        "wishlist" -> binding.btnAddTo.setText("In Wishlist")
                        "in_progress" -> binding.btnAddTo.setText("In Progress")
                        "finished" -> binding.btnAddTo.setText("Finished")
                        else -> binding.btnAddTo.setText("Add to")
                    }

                    when (newMedia.type) {
                        "movie" -> {
                            binding.txtCreator.text = newMedia.creator + "\n" + newMedia.release_year.toString() +
                                    " • " + hours + "h " + minutes + " min"

                            binding.txtAdditionalMetadata.text = "Studio:\n" + newMedia.metadata?.studio + "\n\n" +
                                    "Age Rating:\n" + newMedia.metadata?.age_rating + "\n\n" +
                                    "Cast:\n" + newMedia.metadata?.cast

                            binding.txtType.text = "🎥 Movie"
                            binding.cardViewType.setCardBackgroundColor(getColor(R.color.badge_movie_bg))
                            binding.txtType.setTextColor(getColor(R.color.badge_movie_text))

                            if (!newMedia.metadata?.external_url.isNullOrEmpty()) {
                                binding.btnExternalLink.visibility = View.VISIBLE
                                binding.btnExternalLink.text = "Watch on " + detectPlatformName(newMedia.metadata?.external_url!!)
                                binding.btnExternalLink.setOnClickListener {
                                    openUrl(newMedia.metadata?.external_url!!)
                                }
                                val params = binding.btnViewTrailer.layoutParams as ViewGroup.MarginLayoutParams
                                val margin8dp = (16 * resources.displayMetrics.density).toInt()
                                params.setMargins(margin8dp, 0, 0, 0)
                                binding.btnViewTrailer.layoutParams = params
                            } else {
                                binding.btnExternalLink.visibility = View.GONE
                                val params = binding.btnViewTrailer.layoutParams as ViewGroup.MarginLayoutParams
                                params.width = ViewGroup.LayoutParams.MATCH_PARENT
                                params.setMargins(0, 0, 0, 0)
                                binding.btnViewTrailer.layoutParams = params
                            }

                            if (!newMedia.metadata?.trailer_url.isNullOrEmpty()) {
                                binding.btnViewTrailer.visibility = View.VISIBLE
                                binding.btnViewTrailer.setOnClickListener {
                                    openUrl(newMedia.metadata?.trailer_url!!)
                                }
                            }
                        }
                        "book" -> {
                            binding.txtCreator.text = newMedia.creator + "\n" + newMedia.release_year.toString() + " • " + newMedia.metadata?.page_count + " Pages"
                            binding.txtAdditionalMetadata.text = "Publisher:\n" + newMedia.metadata?.publisher + "\n\n" +
                                    "ISBN:\n" + newMedia.metadata?.isbn

                            binding.txtType.text = "📘 Book"
                            binding.cardViewType.setCardBackgroundColor(getColor(R.color.badge_book_bg))
                            binding.txtType.setTextColor(getColor(R.color.badge_book_text))

                            if (!newMedia.metadata?.external_url.isNullOrEmpty()) {
                                binding.btnExternalLink.visibility = View.VISIBLE
                                binding.btnExternalLink.text = "Read on " + detectPlatformName(newMedia.metadata?.external_url!!)
                                binding.btnExternalLink.setOnClickListener {
                                    openUrl(newMedia.metadata?.external_url!!)
                                }
                            } else {
                                binding.btnExternalLink.visibility = View.GONE
                            }
                        }
                        "music" -> {
                            val totalSeconds = newMedia.metadata?.duration_seconds
                            val formattedDuration = if (totalSeconds != null) {
                                String.format(Locale.US, "%d:%02d", totalSeconds / 60, totalSeconds % 60)
                            } else {
                                "-"
                            }

                            binding.txtAdditionalMetadata.text = "Record Label:\n" + newMedia.metadata?.record_label
                            binding.txtCreator.text = newMedia.creator + "\n" + newMedia.release_year.toString() + " • " + formattedDuration

                            binding.txtType.text = "🎵 Music"
                            binding.cardViewType.setCardBackgroundColor(getColor(R.color.badge_music_bg))
                            binding.txtType.setTextColor(getColor(R.color.badge_music_text))

                            if (!newMedia.metadata?.external_url.isNullOrEmpty()) {
                                binding.btnExternalLink.visibility = View.VISIBLE
                                binding.btnExternalLink.text = "Listen on " + detectPlatformName(newMedia.metadata?.external_url!!)
                                binding.btnExternalLink.setOnClickListener {
                                    openUrl(newMedia.metadata?.external_url!!)
                                }
                            } else {
                                binding.btnExternalLink.visibility = View.GONE
                            }
                        }
                        "game" -> {
                            binding.txtType.text = "🎮 Game"
                            binding.cardViewType.setCardBackgroundColor(getColor(R.color.badge_game_bg))
                            binding.txtType.setTextColor(getColor(R.color.badge_game_text))
                            var textCreator = newMedia.creator + "\n" + newMedia.release_year.toString()
                            if (newMedia.metadata?.estimated_hours != null) {
                               textCreator += " • ~" + newMedia.metadata?.estimated_hours + " hours"
                            }
                            binding.txtCreator.setText(textCreator)

                            binding.txtAdditionalMetadata.text = "Publisher:\n" + newMedia.metadata?.publisher + "\n\n" +
                                    "Platform:\n" + newMedia.metadata?.platform

                            if (!newMedia.metadata?.external_url.isNullOrEmpty()) {
                                binding.btnExternalLink.visibility = View.VISIBLE
                                binding.btnExternalLink.text = "View on " + detectPlatformName(newMedia.metadata?.external_url!!)
                                binding.btnExternalLink.setOnClickListener {
                                    openUrl(newMedia.metadata?.external_url!!)
                                }
                            } else {
                                binding.btnExternalLink.visibility = View.GONE
                            }
                        }
                    }

                    val btn = binding.btnSaveToCollection as MaterialButton
                    if (!newMedia.collection_ids.isNullOrEmpty()) {
                        btn.setIconResource(R.drawable.baseline_bookmark_24)
                    } else {
                        btn.setIconResource(R.drawable.baseline_bookmark_border_24)
                    }
                } else {
                    Log.d("apiresult", "failed")
                }
            },
            { error ->
                Log.d("apiresult", error.message.toString())
            }
        )
        q.add(stringRequest)
    }

    fun fetchReviewsData() {
        val q = Volley.newRequestQueue(this)
        val url = "http://70.153.25.84/omnishelf/get_reviews.php?id_media=$media_id"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            { response ->
                Log.d("apiresult", response)
                try {
                    val obj = JSONObject(response)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")
                        val sType = object : TypeToken<List<Review>>() {}.type
                        reviewList = Gson().fromJson(data.toString(), sType) as ArrayList<Review>
                        reviewList.removeIf { it.id_user == idUserLogin }

                        if (reviewList.isEmpty()) {
                            binding.recReviews.visibility = View.GONE
                            binding.txtNoReviews.visibility = View.VISIBLE
                        } else {
                            binding.recReviews.visibility = View.VISIBLE
                            binding.txtNoReviews.visibility = View.GONE
                        }
                        Log.d("apiresult", reviewList.toString())
                        setupMovieList()
                    } else {
                        reviewList.clear()
                        binding.recReviews.visibility = View.GONE
                        binding.txtNoReviews.visibility = View.VISIBLE
                        setupMovieList()
                    }
                } catch (e: Exception) {
                    reviewList.clear()
                    binding.recReviews.visibility = View.GONE
                    binding.txtNoReviews.visibility = View.VISIBLE
                    setupMovieList()
                }
            },
            { error ->
                Log.d("apiresult", error.message.toString())
                reviewList.clear()
                binding.recReviews.visibility = View.GONE
                binding.txtNoReviews.visibility = View.VISIBLE
                setupMovieList()
            }
        )
        q.add(stringRequest)
    }

    private fun setupMovieList() {
        val lm = LinearLayoutManager(this)
        binding.recReviews.layoutManager = lm
        binding.recReviews.setHasFixedSize(true)
        binding.recReviews.adapter = ReviewAdapter(reviewList)
    }

    private fun setupGenreList() {
        val lm = LinearLayoutManager(this, LinearLayoutManager.HORIZONTAL, false)
        binding.recGenre.layoutManager = lm
        binding.recGenre.setHasFixedSize(true)
        binding.recGenre.adapter = GenreBadgeAdapter(genreList)
    }

    private fun openUrl(url: String) {
        val intent = Intent()
        intent.action = Intent.ACTION_VIEW
        intent.data = Uri.parse(url)

        try {
            val chooser = Intent.createChooser(intent, "Open with")
            startActivity(chooser)
        } catch (e: ActivityNotFoundException) {
            Toast.makeText(this, "Tidak ada aplikasi yang dapat membuka link ini", Toast.LENGTH_SHORT).show()
        }
    }

    private fun detectPlatformName(url: String): String = when {
        url.contains("netflix", ignoreCase = true) -> "Netflix"
        url.contains("steampowered", ignoreCase = true) -> "Steam"
        url.contains("play.google.com", ignoreCase = true) -> "Play Books"
        url.contains("spotify", ignoreCase = true) -> "Spotify"
        url.contains("youtube", ignoreCase = true) || url.contains("youtu.be", ignoreCase = true) -> "YouTube"
        else -> "Website"
    }
}