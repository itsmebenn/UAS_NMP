package com.logcat.omnishelf
import android.graphics.ColorMatrix
import android.graphics.ColorMatrixColorFilter
import android.os.Bundle
import android.util.Log
import android.widget.ImageView
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.databinding.ActivityMediaDetailBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject

class MediaDetailActivity : AppCompatActivity() {
    private lateinit var binding: ActivityMediaDetailBinding
    var reviewList = ArrayList<Review>()
    var genreList = ArrayList<Genre>()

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
                userRating = index + 1 // index 0 -> bintang 1, dst.
                renderStars(stars, userRating.toDouble())
                // binding.txtGiveRating.text = "Your rating: $userRating / 5"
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
                    // Jika tidak pakai ikon setengah bintang, ganti saja dengan ic_star_empty
                    stars[i].setImageResource(R.drawable.ic_star_empty)
                }
                else -> {
                    stars[i].setImageResource(R.drawable.ic_star_empty)
                }
            }
        }
    }
    // Menangani Rating End

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityMediaDetailBinding.inflate(layoutInflater)
        setContentView(binding.root)

        val id = intent.getIntExtra("id",134)
        val shared = getSharedPreferences(packageName, MODE_PRIVATE)
        val idUserLogin = shared.getInt("idUserLogin", -1)

        setupInteractiveRating()

        //get data volley
        // media details data
        var q = Volley.newRequestQueue(this)
        val mediaUrl = "http://70.153.25.84/omnishelf/get_media.php?id=$id&show_extended=true&user_id=$idUserLogin"
        var stringRequest = StringRequest(
            Request.Method.GET, mediaUrl,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    //berhasil
                    val data = obj.getJSONArray("data").getJSONObject(0)
                    // Jika pakai gson
                    //proses gson
                    val sType = object : TypeToken<MediaDetail>() { }.type
                    val newMedia = Gson().fromJson(data.toString(), sType) as MediaDetail
                    Log.d("apiresult", newMedia.toString())

                    //set data
                    Picasso.get().load(newMedia.poster_url).into(binding.imgPoster)
                    // gelapin dan blur header img
                    val cm = ColorMatrix().apply {
                        setSaturation(0.8f)

                        val scale = 0.5f // 1.0f = normal, < 1.0f = lebih gelap
                        val brightnessMatrix = ColorMatrix().apply {
                            setScale(scale, scale, scale, 1f) // Parameter ke-4 adalah Alpha (biarkan 1f)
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
                    binding.txtCreator.text = newMedia.creator + " • " + newMedia.release_year.toString()
                    binding.txtDescription.text = newMedia.description
                    binding.txtReviewScore.text = newMedia.avg_rating.toString()
                    binding.txtReviewCount.text = "(" + newMedia.rating_count.toString() + ")"

                    genreList = newMedia.genres
                    setupGenreList()

                    when (newMedia.type) {
                        "movie" -> {
                            binding.txtType.text = "🎥 Movie"
                            // ubah style card
                            binding.cardViewType.setCardBackgroundColor(getColor(R.color.badge_movie_bg))
                            binding.txtType.setTextColor(getColor(R.color.badge_movie_text))
                        }
                        "book" -> {
                            binding.txtType.text = "📘 Book"
                            binding.cardViewType.setCardBackgroundColor(getColor(R.color.badge_book_bg))
                            binding.txtType.setTextColor(getColor(R.color.badge_book_text))
                        }
                        "music" -> {
                            binding.txtType.text = "🎵 Music"
                            binding.cardViewType.setCardBackgroundColor(getColor(R.color.badge_music_bg))
                            binding.txtType.setTextColor(getColor(R.color.badge_music_text))
                        }
                        "game" -> {
                            binding.txtType.text = "🎮 Game"
                            binding.cardViewType.setCardBackgroundColor(getColor(R.color.badge_game_bg))
                            binding.txtType.setTextColor(getColor(R.color.badge_game_text))
                        }
                    }
                } else {
                    Log.d("apiresult", "failed")
                    // Trigger error
                }
            },
            {
                Log.d("apiresult", it.message.toString())
            }
        )
        q.add(stringRequest)

        // reviews data
        q = Volley.newRequestQueue(this)
        val url = "http://70.153.25.84/omnishelf/get_reviews.php?id_media=$id"
        stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    //berhasil
                    val data = obj.getJSONArray("data")
                    //proses gson
                    val sType = object : TypeToken<List<Review>>() { }.type
                    reviewList = Gson().fromJson(data.toString(), sType) as
                            ArrayList<Review>
                    Log.d("apiresult", reviewList.toString())
                    setupMovieList()
                } else {
                    Log.d("apiresult", "failed")
                    // Trigger error
                }
            },
            {
                Log.d("apiresult", it.message.toString())
            }
        )
        q.add(stringRequest)

    }
    private fun setupMovieList(){
        val lm = LinearLayoutManager(this)
        binding.recReviews.layoutManager = lm
        binding.recReviews.setHasFixedSize(true)
        binding.recReviews.adapter = ReviewAdapter(reviewList)
    }

    private fun setupGenreList(){
        val lm = LinearLayoutManager(this, LinearLayoutManager.HORIZONTAL, false)
        binding.recGenre.layoutManager = lm
        binding.recGenre.setHasFixedSize(true)
        binding.recGenre.adapter = GenreBadgeAdapter(genreList)
    }
}