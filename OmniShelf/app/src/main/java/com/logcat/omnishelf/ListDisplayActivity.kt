package com.logcat.omnishelf

import android.os.Bundle
import android.util.Log
import android.view.Menu
import android.view.MenuItem
import android.view.View
import android.widget.AdapterView
import android.widget.ArrayAdapter
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.GridLayoutManager
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.databinding.ActivityListDisplayBinding
import org.json.JSONObject
import java.util.Calendar

class ListDisplayActivity : AppCompatActivity() {
    private var tahunMin = 0
    private var tahunMax = 0

    // variabel untuk searching
    var jenis: String? = null
    var currentSearchQuery: String = ""
    var sortByType = "title"
    var sortDirection = "ascending"
    var types = ArrayList<String>()
    var allGenres: ArrayList<Genre> = ArrayList<Genre>()
    var selectedGenres: ArrayList<Genre> = ArrayList<Genre>()
    var rating = "any"
    var selectedMinYear = 0
    var selectedMaxYear = 0

    val MAX_DISPLAY = 2
    private lateinit var binding: ActivityListDisplayBinding

    var filterState = false

    private fun setupYearSlider(
        minYear: Int = 1700,
        maxYear: Int = Calendar.getInstance().get(Calendar.YEAR),
        initialStart: Int = 2000,
        initialEnd: Int = maxYear
    ) {
        // 1. Pastikan posisi awal selalu berada di dalam rentang [minYear, maxYear]
        val safeStart = initialStart.coerceIn(minYear, maxYear)
        val safeEnd = initialEnd.coerceIn(safeStart, maxYear)

        // 2. Set batas dan posisi awal
        binding.sliderYear.apply {
            valueFrom = minYear.toFloat()
            valueTo = maxYear.toFloat()
            stepSize = 1f
            values = listOf(safeStart.toFloat(), safeEnd.toFloat())

            // Format balon tooltip supaya tidak ada ".0"
            setLabelFormatter { value -> value.toInt().toString() }
        }
    }

    private fun setMinMaxMediaYear(){
        // query in here
        val q = Volley.newRequestQueue(this)
        val url = "http://70.153.25.84/omnishelf/get_year_range.php"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    //berhasil
                    val data = obj.getJSONObject("data")
                    val minYear = data.getString("min_year").toInt()
                    val maxYear = data.getString("max_year").toInt()
                    tahunMin = minYear
                    tahunMax = maxYear
                    selectedMaxYear = maxYear
                    selectedMinYear = minYear
                    setupYearSlider(minYear, maxYear, minYear, maxYear)

                } else {
                    Log.d("apiresult", "error" + obj.toString())
                }
            },
            {
                Log.d("apiresult", it.message.toString())
            }
        )
        q.add(stringRequest)
    }
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityListDisplayBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.cardLayoutFilter.visibility = View.GONE

        jenis = intent.getStringExtra("displayType") // Untuk mengecek jenis nya mau tampilin apa

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = ""

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        if (jenis == "book" || jenis == "movie" || jenis == "game" || jenis == "music"){
            binding.cLType.visibility = View.GONE
        } else {
            binding.cLType.visibility = View.VISIBLE
        }

        setMinMaxMediaYear()
        getGenre()

        //handle spinner
        val items = arrayOf("Title", "Year", "Rating")
        val adapter = ArrayAdapter(this, android.R.layout.simple_spinner_item, items)
        adapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        binding.spinnerSortType.adapter = adapter

        val itemsDirection = arrayOf("Ascending", "Descending")
        val adapterDirection = ArrayAdapter(this, android.R.layout.simple_spinner_item, itemsDirection)
        adapterDirection.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        binding.spinnerSortDirection.adapter = adapterDirection

        val itemsRating = arrayOf("Any", "4.5+","4.0+", "3.5+", "3.0+", "2.5+", "2.0+")
        val adapterRating = ArrayAdapter(this, android.R.layout.simple_spinner_item, itemsRating)
        adapterRating.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        binding.spinnerRating.adapter = adapterRating

        binding.spinnerSortType.onItemSelectedListener = object : AdapterView.OnItemSelectedListener{
            override fun onItemSelected(
                parent: AdapterView<*>?,
                view: View?,
                position: Int,
                id: Long
            ) {
                when (position){
                    0 -> sortByType = "title"
                    1 -> sortByType = "year"
                    2 -> sortByType = "avg_rating"
                }
            }
            override fun onNothingSelected(parent: AdapterView<*>?) { }
        }

        binding.spinnerSortDirection.onItemSelectedListener = object : AdapterView.OnItemSelectedListener{
            override fun onItemSelected(
                parent: AdapterView<*>?,
                view: View?,
                position: Int,
                id: Long
            ) {
                if (position == 0) {
                    sortDirection = "ascending"
                } else {
                    sortDirection = "descending"
                }
            }
            override fun onNothingSelected(parent: AdapterView<*>?) { }
        }

        binding.spinnerRating.onItemSelectedListener = object : AdapterView.OnItemSelectedListener{
            override fun onItemSelected(
                parent: AdapterView<*>?,
                view: View?,
                position: Int,
                id: Long
            ) {
                when (position){
                    0 -> rating = "0"
                    1 -> rating = "4.5"
                    2 -> rating = "4.0"
                    3 -> rating = "3.5"
                    4 -> rating = "3.0"
                    5 -> rating = "2.5"
                    6 -> rating = "2.0"
                }
            }
            override fun onNothingSelected(parent: AdapterView<*>?) { }
        }

        binding.btnSelectGenre.setOnClickListener {
            val genresJson = Gson().toJson(allGenres)
            val dialog = GenreSelectionDialogFragment.newInstance(genresJson)
            this.supportFragmentManager.beginTransaction().let {
                dialog.show(it, "SelectGenre")
                it.addToBackStack(null)
            }
        }

        binding.btnReset.setOnClickListener {
            binding.spinnerRating.setSelection(0)
            binding.spinnerSortDirection.setSelection(0)
            binding.spinnerRating.setSelection(0)
            when (jenis){
                "book" -> {

                }
                "music" ->{

                }
                "movie" ->{

                }
                "game" -> {

                }
                else -> {
                    binding.checkBoxGame.isChecked = false
                    binding.checkBoxBook.isChecked = false
                    binding.checkBoxMovie.isChecked = false
                    binding.checkBoxMusic.isChecked = false
                }
            }
            selectedGenres.clear()
            updateGenreUI()
            setupYearSlider(tahunMin, tahunMax, tahunMin, tahunMax)
        }

        // Listener Callback saat Dialog Select Genre Mengembalikan Data (OK ditekan)
        this.supportFragmentManager.setFragmentResultListener("genre_selection_req", this) { _, bundle ->
            val resultJson = bundle.getString("selected_genres_json")
            if (resultJson != null) {
                val sType = object : TypeToken<ArrayList<Genre>>() {}.type
                allGenres = Gson().fromJson(resultJson, sType)
                // Filter ulang yang terseleksi
                selectedGenres.clear()
                allGenres.filterTo(selectedGenres) { it.isSelected }

                updateGenreUI() // Refresh tampilan genre 3 teratas
            }
        }

        binding.btnApply.setOnClickListener {
            selectedMinYear = binding.sliderYear.values[0].toInt()
            selectedMaxYear = binding.sliderYear.values[1].toInt()
            getMedia()
            binding.cardLayoutFilter.visibility = View.GONE
            filterState = false
        }

        when (jenis) {
            "book" -> binding.toolbar.title = "All Books"
            "movie" -> binding.toolbar.title = "All Movies"
            "game" -> binding.toolbar.title = "All Games"
            "music" -> binding.toolbar.title = "All Musics"
            "genreItems" -> binding.toolbar.title = intent.getStringExtra("genreName") ?: "Genre"
            "genre" -> binding.toolbar.title = "All Genres"
            "curatedList" -> binding.toolbar.title = "Curated List"
        }

        getMedia()
    }

    private fun fetchGenresList() {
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
                        val genreList = Gson().fromJson(data.toString(), sType) as ArrayList<Genre>

                        binding.recDisplay.layoutManager = LinearLayoutManager(this)
                        binding.recDisplay.setHasFixedSize(true)
                        binding.recDisplay.adapter = ListItemAdapter("genre", genres = genreList)
                        binding.toolbar.title = "All Genres"
                    }
                } catch (e: Exception) {
                    Log.d("apiresult", "Error parsing genres: ${e.message}")
                }
            },
            { error -> Log.d("apiresult", error.message.toString()) }
        )
        q.add(stringRequest)
    }

    private fun fetchCuratedList() {
        val curListId = intent.getIntExtra("curListId", -1)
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
                        val objCurList = Gson().fromJson(data.toString(), sType) as CuratedList

                        binding.recDisplay.layoutManager = GridLayoutManager(this, 3)
                        binding.recDisplay.setHasFixedSize(true)
                        binding.recDisplay.adapter = MediaAdapter(objCurList.items ?: ArrayList())
                        binding.toolbar.title = objCurList.title
                    }
                } catch (e: Exception) {
                    Log.d("apiresult", "Error parsing curated list: ${e.message}")
                }
            },
            { error -> Log.d("apiresult", error.message.toString()) }
        )
        q.add(stringRequest)
    }

    fun getMedia(searchQuery: String = currentSearchQuery) {
        currentSearchQuery = searchQuery

        if (jenis == "genre") {
            fetchGenresList()
            return
        }
        if (jenis == "curatedList") {
            fetchCuratedList()
            return
        }

        val q = Volley.newRequestQueue(this)
        val url = "http://70.153.25.84/omnishelf/get_media.php"
        val stringRequest = object : StringRequest(
            Method.POST, url,
            Response.Listener<String> { response ->
                try {
                    val obj = JSONObject(response)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")
                        val sType = object : TypeToken<ArrayList<MediaItem>>() {}.type
                        val mediaList = Gson().fromJson(data.toString(), sType) as ArrayList<MediaItem>

                        binding.recDisplay.layoutManager = GridLayoutManager(this@ListDisplayActivity, 3)
                        binding.recDisplay.setHasFixedSize(true)
                        binding.recDisplay.adapter = MediaAdapter(mediaList)
                    } else {
                        binding.recDisplay.adapter = MediaAdapter(ArrayList())
                    }
                } catch (e: Exception) {
                    Log.d("apiresult", "Error parsing media: ${e.message}")
                }
            },
            Response.ErrorListener { error ->
                Log.d("apiresult", error.message.toString())
            }
        ) {
            override fun getParams(): Map<String, String> {
                val params = hashMapOf(
                    "search" to currentSearchQuery.trim(),
                    "year_min" to selectedMinYear.toString(),
                    "year_max" to selectedMaxYear.toString(),
                    "type" to if (jenis in listOf("book", "movie", "game", "music")) jenis!! else types.joinToString(","),
                    "sort_by" to sortByType,
                    "direction" to sortDirection,
                    "show_extended" to "false",
                    "avg_rating" to rating,
                    "genre_id" to if (jenis == "genreItems") intent.getIntExtra("genreId", -1).toString() else selectedGenres.joinToString(",") { it.id.toString() }
                )
                Log.d("apiresult", "Params: $params")
                return params
            }
        }
        q.add(stringRequest)
    }

    override fun onCreateOptionsMenu(menu: Menu?): Boolean {
        menuInflater.inflate(R.menu.list_display_toolbar_menu, menu)

        val searchItem = menu?.findItem(R.id.app_bar_search)
        val searchView = searchItem?.actionView as? androidx.appcompat.widget.SearchView

        searchView?.setOnQueryTextListener(object : androidx.appcompat.widget.SearchView.OnQueryTextListener {
            override fun onQueryTextChange(newText: String?): Boolean {
                getMedia(newText.orEmpty())
                return true
            }

            override fun onQueryTextSubmit(query: String?): Boolean {
                getMedia(query.orEmpty())
                searchView.clearFocus()
                return true
            }
        })

        return true
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when (item.itemId) {
            android.R.id.home -> {
                onBackPressed()
                return true
            }
            R.id.itemFilter -> {
                if (!filterState){
                    binding.cardLayoutFilter.visibility = View.VISIBLE
                } else {
                    binding.cardLayoutFilter.visibility = View.GONE
                }
                filterState = !filterState
                return true
            }
            R.id.app_bar_search -> {
                Log.d("ListDisplayActivity", "Search clicked")
                return true
            }
        }
        return super.onOptionsItemSelected(item)
    }

    private fun updateGenreUI() {
        val displayList = ArrayList<Genre>()

        // 1. Ambil yang terpilih dulu (maksimal 3)
        for (genre in allGenres) {
            if (selectedGenres.any { it.id == genre.id }) {
                genre.isSelected = true

                if (displayList.size < MAX_DISPLAY) {
                    displayList.add(genre)
                }
            } else {
                genre.isSelected = false
            }
        }

        // 2. Jika belum sampai 3, tambahkan dari allGenres yang belum terpilih
        for (genre in allGenres) {
            if (displayList.size < MAX_DISPLAY && !genre.isSelected) {
                displayList.add(genre)
            }
        }

        // 3. Update Adapter dengan daftar displayList (selalu max 3)
        val lm = GridLayoutManager(this, MAX_DISPLAY, GridLayoutManager.VERTICAL, false)
        binding.recGenre.layoutManager = lm

        binding.recGenre.adapter = ChipGenreFilterAdapter(displayList) { clickedGenre ->
            if (clickedGenre.isSelected) {
                if (!selectedGenres.any { it.id == clickedGenre.id }) {
                    selectedGenres.add(clickedGenre)
                }
            } else {
                selectedGenres.removeIf { it.id == clickedGenre.id }
            }
            updateGenreUI() // Refresh tampilan lagi agar 3 teratas selalu diprioritaskan
        }
    }

    private fun getGenre(){
        allGenres.clear()
        if (types.isEmpty()){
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
                            allGenres = Gson().fromJson(data.toString(), sType) as ArrayList<Genre>
                            val genreCount = allGenres.size - 2
                            binding.txtGenreCount.text = "+$genreCount more"
                            updateGenreUI()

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
        } else {
            // get all genre from db
            val q = Volley.newRequestQueue(this)
            val url = "http://70.153.25.84/omnishelf/get_genre.php?type=${types.joinToString(",")}"
            val stringRequest = StringRequest(
                Request.Method.GET, url,
                { response ->

                    try {
                        val obj = JSONObject(response)
                        if (obj.getString("status") == "SUCCESS") {
                            val data = obj.getJSONArray("data")
                            val sType = object : TypeToken<ArrayList<Genre>>() {}.type
                            allGenres = Gson().fromJson(data.toString(), sType) as ArrayList<Genre>
                            val genreCount = allGenres.size - 2
                            binding.txtGenreCount.text = "+$genreCount more"
                            updateGenreUI()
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
}