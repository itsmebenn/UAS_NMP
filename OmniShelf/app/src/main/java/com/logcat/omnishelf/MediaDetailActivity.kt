package com.logcat.omnishelf
import android.os.Bundle
import android.util.Log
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

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityMediaDetailBinding.inflate(layoutInflater)
        setContentView(binding.root)

        val id = intent.getIntExtra("id", 100)

        //get data volley
        // media details data
        var q = Volley.newRequestQueue(this)
        val mediaUrl = "http://70.153.25.84/omnishelf/get_media.php?id=$id&show_extended=true"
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
                    Picasso.get().load(newMedia.banner_url).into(binding.imgHeader)
                    binding.txtTitle.text = newMedia.title
                    binding.txtCreator.text = newMedia.creator
                    binding.txtDescription.text = newMedia.description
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
}