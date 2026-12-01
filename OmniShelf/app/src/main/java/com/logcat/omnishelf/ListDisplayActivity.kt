package com.logcat.omnishelf

import android.os.Bundle
import android.util.Log
import android.view.Menu
import android.view.MenuItem
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.GridLayoutManager
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.databinding.ActivityListDisplayBinding
import org.json.JSONObject

class ListDisplayActivity : AppCompatActivity() {
    private lateinit var binding: ActivityListDisplayBinding
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        val jenis = intent.getStringExtra("displayType") // Untuk mengecek jenis nya mau tampilin apa

        binding = ActivityListDisplayBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // Mengubah warna background toolbar & icon saat di-scroll (CARA TAMBAHAN)
//        binding.nestedScrollView.setOnScrollChangeListener { _, _, scrollY, _, _ ->
//            val thresholdPx = (48 * resources.displayMetrics.density).toInt()
//            if (scrollY > thresholdPx) {
//                when (jenis){
//                    "genre" -> supportActionBar?.title = "All Genres"
//                    "book" -> supportActionBar?.title = "All Books"
//                    "game" -> supportActionBar?.title = "All Games"
//                    "movie" -> supportActionBar?.title = "All Movies"
//                    "music" -> supportActionBar?.title = "All Musics"
//                }
//            } else {
//                supportActionBar?.title = ""
//            }
//        }

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = ""

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        if (jenis == "genre"){
            var genreList: ArrayList<Genre> = ArrayList<Genre>()

            // get all genre from db
            val q = Volley.newRequestQueue(this)
            val url = "http://70.153.25.84/omnishelf/get_genre.php"
            val stringRequest = StringRequest(
                Request.Method.GET, url,
                { response ->

                    try {
                        val obj = JSONObject(response)
                        if (obj.getString("status") == "SUCCESS") {

                            val data = obj.getJSONArray("data")
                            val sType = object : TypeToken<ArrayList<Genre>>() {}.type
                            genreList = Gson().fromJson(data.toString(), sType) as ArrayList<Genre>

                            binding.recDisplay.layoutManager = LinearLayoutManager(this)
                            binding.recDisplay.setHasFixedSize(true) // untuk tinggi kartunya yang sama semua. aktifkan biar performanya lebih bagus
                            binding.recDisplay.adapter = ListItemAdapter("genre", genres = genreList)
                            
                            binding.toolbar.setTitle("All Genres")

                        } else {

                        }
                    } catch (e: Exception) {

                    }
                },
                { error ->
                    Log.d("apiresult", error.message.toString())

                }
            )
            q.add(stringRequest)
        }
        else if (jenis == "book"){
            var mediaList: ArrayList<MediaItem> = ArrayList<MediaItem>()

            // get all genre from db
            val q = Volley.newRequestQueue(this)
            val url = "http://70.153.25.84/omnishelf/get_media.php?type=book&sort_by=name"
            val stringRequest = StringRequest(
                Request.Method.GET, url,
                { response ->

                    try {
                        val obj = JSONObject(response)
                        if (obj.getString("status") == "SUCCESS") {

                            val data = obj.getJSONArray("data")
                            val sType = object : TypeToken<ArrayList<MediaItem>>() {}.type
                            mediaList = Gson().fromJson(data.toString(), sType) as ArrayList<MediaItem>

                            binding.recDisplay.layoutManager = GridLayoutManager(this, 3)
                            binding.recDisplay.setHasFixedSize(true) // untuk tinggi kartunya yang sama semua. aktifkan biar performanya lebih bagus
                            binding.recDisplay.adapter = MediaAdapter(mediaList)


                            binding.toolbar.setTitle("All Books")

                        } else {

                        }
                    } catch (e: Exception) {

                    }
                },
                { error ->
                    Log.d("apiresult", error.message.toString())

                }
            )
            q.add(stringRequest)

        } else if (jenis == "movie"){
            var mediaList: ArrayList<MediaItem> = ArrayList<MediaItem>()

            // get all genre from db
            val q = Volley.newRequestQueue(this)
            val url = "http://70.153.25.84/omnishelf/get_media.php?type=movie&sort_by=name"
            val stringRequest = StringRequest(
                Request.Method.GET, url,
                { response ->

                    try {
                        val obj = JSONObject(response)
                        if (obj.getString("status") == "SUCCESS") {

                            val data = obj.getJSONArray("data")
                            val sType = object : TypeToken<ArrayList<MediaItem>>() {}.type
                            mediaList = Gson().fromJson(data.toString(), sType) as ArrayList<MediaItem>

                            binding.recDisplay.layoutManager = GridLayoutManager(this, 3)
                            binding.recDisplay.setHasFixedSize(true) // untuk tinggi kartunya yang sama semua. aktifkan biar performanya lebih bagus
                            binding.recDisplay.adapter = MediaAdapter(mediaList)


                            binding.toolbar.setTitle("All Movies")

                        } else {

                        }
                    } catch (e: Exception) {

                    }
                },
                { error ->
                    Log.d("apiresult", error.message.toString())

                }
            )
            q.add(stringRequest)

        } else if (jenis == "game"){
            var mediaList: ArrayList<MediaItem> = ArrayList<MediaItem>()

            // get all genre from db
            val q = Volley.newRequestQueue(this)
            val url = "http://70.153.25.84/omnishelf/get_media.php?type=game&sort_by=name"
            val stringRequest = StringRequest(
                Request.Method.GET, url,
                { response ->

                    try {
                        val obj = JSONObject(response)
                        if (obj.getString("status") == "SUCCESS") {

                            val data = obj.getJSONArray("data")
                            val sType = object : TypeToken<ArrayList<MediaItem>>() {}.type
                            mediaList = Gson().fromJson(data.toString(), sType) as ArrayList<MediaItem>

                            binding.recDisplay.layoutManager = GridLayoutManager(this, 3)
                            binding.recDisplay.setHasFixedSize(true) // untuk tinggi kartunya yang sama semua. aktifkan biar performanya lebih bagus
                            binding.recDisplay.adapter = MediaAdapter(mediaList)


                            binding.toolbar.setTitle("All Games")

                        } else {

                        }
                    } catch (e: Exception) {

                    }
                },
                { error ->
                    Log.d("apiresult", error.message.toString())

                }
            )
            q.add(stringRequest)

        } else if (jenis == "music"){
            var mediaList: ArrayList<MediaItem> = ArrayList<MediaItem>()

            // get all genre from db
            val q = Volley.newRequestQueue(this)
            val url = "http://70.153.25.84/omnishelf/get_media.php?type=music&sort_by=name"
            val stringRequest = StringRequest(
                Request.Method.GET, url,
                { response ->

                    try {
                        val obj = JSONObject(response)
                        if (obj.getString("status") == "SUCCESS") {

                            val data = obj.getJSONArray("data")
                            val sType = object : TypeToken<ArrayList<MediaItem>>() {}.type
                            mediaList = Gson().fromJson(data.toString(), sType) as ArrayList<MediaItem>

                            binding.recDisplay.layoutManager = GridLayoutManager(this, 3)
                            binding.recDisplay.setHasFixedSize(true) // untuk tinggi kartunya yang sama semua. aktifkan biar performanya lebih bagus
                            binding.recDisplay.adapter = MediaAdapter(mediaList)


                            binding.toolbar.setTitle("All Musics")

                        } else {

                        }
                    } catch (e: Exception) {

                    }
                },
                { error ->
                    Log.d("apiresult", error.message.toString())

                }
            )
            q.add(stringRequest)
        } else if (jenis == "curatedList"){
            var objCurList: CuratedList
            val curListId = intent.getIntExtra("curListId", -1)

            // get all genre from db
            val q = Volley.newRequestQueue(this)
            val url = "http://70.153.25.84/omnishelf/get_curated_list.php?id=$curListId&show_extended=true&list_sort_by=title"
            val stringRequest = StringRequest(
                Request.Method.GET, url,
                { response ->
                    try {
                        val obj = JSONObject(response)
                        if (obj.getString("status") == "SUCCESS") {

                            val data = obj.getJSONArray("data").getJSONObject(0)
                            val sType = object : TypeToken<CuratedList>() {}.type
                            objCurList = Gson().fromJson(data.toString(), sType) as CuratedList

                            binding.recDisplay.layoutManager = GridLayoutManager(this, 3)
                            binding.recDisplay.setHasFixedSize(true) // untuk tinggi kartunya yang sama semua. aktifkan biar performanya lebih bagus
                            binding.recDisplay.adapter = MediaAdapter(objCurList.items ?: ArrayList<MediaItem>())

                            binding.toolbar.setTitle(objCurList.title)
                            Log.d("apiresult",objCurList.toString())

                        } else {

                        }
                    } catch (e: Exception) {

                    }
                },
                { error ->
                    Log.d("apiresult", error.message.toString())

                }
            )
            q.add(stringRequest)
        } else if (jenis == "genreItems"){
            // get all genre from db
            val genreId = intent.getIntExtra("genreId", -1)
            val genreName = intent.getStringExtra("genreName")

            var mediaList = ArrayList<MediaItem>()


            val q = Volley.newRequestQueue(this)
            val url = "http://70.153.25.84/omnishelf/get_media.php?genre_id=$genreId&sort_by=name"
            val stringRequest = StringRequest(
                Request.Method.GET, url,
                { response ->
                    try {
                        val obj = JSONObject(response)
                        if (obj.getString("status") == "SUCCESS") {

                            val data = obj.getJSONArray("data")
                            val sType = object : TypeToken<ArrayList<MediaItem>>() {}.type
                            mediaList = Gson().fromJson(data.toString(), sType) as ArrayList<MediaItem>

                            binding.recDisplay.layoutManager = GridLayoutManager(this, 3)
                            binding.recDisplay.setHasFixedSize(true) // untuk tinggi kartunya yang sama semua. aktifkan biar performanya lebih bagus
                            binding.recDisplay.adapter = MediaAdapter(mediaList)


                            binding.toolbar.setTitle(genreName)

                        } else {

                        }
                    } catch (e: Exception) {

                    }
                },
                { error ->
                    Log.d("apiresult", error.message.toString())

                }
            )
            q.add(stringRequest)
        }
    }

    override fun onCreateOptionsMenu(menu: Menu?): Boolean {
        menuInflater.inflate(R.menu.list_display_toolbar_menu, menu)
        return true
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when (item.itemId) {
            android.R.id.home -> onBackPressed()
        }
        return true
    }
}