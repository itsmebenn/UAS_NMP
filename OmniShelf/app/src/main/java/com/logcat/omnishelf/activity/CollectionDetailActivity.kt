package com.logcat.omnishelf.activity

import android.content.Intent
import android.content.SharedPreferences
import android.os.Bundle
import android.util.Log
import android.view.Menu
import android.view.MenuItem
import android.view.View
import android.widget.AdapterView
import android.widget.ArrayAdapter
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.GridLayoutManager
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.android.material.button.MaterialButton
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.classes.Collection
import com.logcat.omnishelf.fragment.DeleteCollectionFragment
import com.logcat.omnishelf.fragment.EditCollectionFragment
import com.logcat.omnishelf.classes.Genre
import com.logcat.omnishelf.fragment.GenreSelectionDialogFragment
import com.logcat.omnishelf.classes.MediaItem
import com.logcat.omnishelf.R
import com.logcat.omnishelf.classes.Shelf
import com.logcat.omnishelf.adapter.ChipGenreFilterAdapter
import com.logcat.omnishelf.adapter.MediaAdapter
import com.logcat.omnishelf.databinding.ActivityCollectionDetailBinding
import com.logcat.omnishelf.fragment.ProfileFragment
import org.json.JSONObject

class CollectionDetailActivity : AppCompatActivity() {
    private lateinit var binding: ActivityCollectionDetailBinding
    private var otherUserId: Int = -1
    private var userId: Int = -1
    private var collectionId: Int = -1
    private var status: String = ""
    private var mediaList = ArrayList<MediaItem>()
    private var shelf = ArrayList<Shelf>()
    private var collection = ArrayList<Collection>()
    private var isFilterOpen: Boolean = false
    var types = arrayListOf<String>()
    var sortByType = "title"
    var sortDirection = "descending"
    var allGenres: ArrayList<Genre> = ArrayList<Genre>()
    var selectedGenres: ArrayList<Genre> = ArrayList<Genre>()
    val MAX_DISPLAY = 2

    fun loadCompleteCollectionDetail() {
        var q = Volley.newRequestQueue(this)
        if (status == "wishlist" || status == "in_progress" || status == "finished") {
            binding.txtCollectionDescription.visibility = View.GONE

            // isi data saat ini
            var url = ""
            if (otherUserId != -1) {
                url =
                    "http://70.153.25.84/omnishelf/get_shelf.php?user_id=$otherUserId&viewer_id=$userId&status=$status&show_extended=true"
            }
            else {
                url =
                    "http://70.153.25.84/omnishelf/get_shelf.php?user_id=$userId&viewer_id=$userId&status=$status&show_extended=true"
            }
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        val sType = object : TypeToken<List<Shelf>>() {}.type
                        shelf = Gson().fromJson(data.toString(), sType) as ArrayList<Shelf>

                        if (shelf[0].status == "wishlist") {
                            binding.txtCollectionTitle.text = "Wishlist"
                        }
                        else if (shelf[0].status == "in_progress") {
                            binding.txtCollectionTitle.text = "In Progress"
                        }
                        else if (shelf[0].status == "finished") {
                            binding.txtCollectionTitle.text = "Finished"
                        }

                        var visibility = ""
                        if (shelf[0].visibility == "private") {
                            visibility = "Private"
                        }
                        else {
                            visibility = "Public"
                        }
                        binding.txtCollectionNumItems.text = shelf[0].item_count.toString() + " items | " + visibility

                        mediaList = shelf[0].items as ArrayList<MediaItem>
                        updateList()
                        updateUINoItem()

                        Log.d("apiresult", shelf.toString())
                    }
                },
                {
                    Log.e("apiresult", it.message.toString())
                })
            q.add(stringRequest)
        }
        else if (status == "-") {
            // isi data saat ini
            var url = ""
            if (otherUserId != -1) {
                url =
                    "http://70.153.25.84/omnishelf/get_collection.php?id=$collectionId&user_id=$otherUserId&viewer_id=$userId&show_extended=true"
            }
            else {
                url =
                    "http://70.153.25.84/omnishelf/get_collection.php?id=$collectionId&user_id=$userId&viewer_id=$userId&show_extended=true"
            }
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        val sType = object : TypeToken<List<Collection>>() {}.type
                        collection =
                            Gson().fromJson(data.toString(), sType) as ArrayList<Collection>

                        binding.txtCollectionTitle.text = collection[0].name
                        var visibility = ""
                        if (collection[0].visibility == "private") {
                            visibility = "Private"
                        }
                        else {
                            visibility = "Public"
                        }
                        binding.txtCollectionNumItems.text = collection[0].item_count.toString() + " items | " + visibility
                        binding.txtCollectionDescription.text = collection[0].description

                        mediaList = collection[0].items as ArrayList<MediaItem>
                        updateList()
                        updateUINoItem()

                        Log.d("apiresult", collection.toString())
                    }
                },
                {
                    Log.e("apiresult", it.message.toString())
                })
            q.add(stringRequest)
        }
    }

    fun getFilteredMediaItem() {
        var q = Volley.newRequestQueue(this)
        if (status == "wishlist" || status == "in_progress" || status == "finished") {
            var url = ""
            if (otherUserId != -1) {
                url =
                    "http://70.153.25.84/omnishelf/get_shelf.php?user_id=$otherUserId&viewer_id=$userId&status=$status&show_extended=true&sort_by=$sortByType&direction=$sortDirection"
            }
            else {
                url =
                    "http://70.153.25.84/omnishelf/get_shelf.php?user_id=$userId&viewer_id=$userId&status=$status&show_extended=true&sort_by=$sortByType&direction=$sortDirection"
            }
            if (types.size > 0) {
                url += "&type="
                for (i in 0 until types.size) {
                    url += types[i]
                    if (i < types.size - 1) {
                        url += ","
                    }
                }
            }
            if (selectedGenres.size > 0) {
                url += "&genre_id="
                for (i in 0 until selectedGenres.size) {
                    url += selectedGenres[i].id
                    if (i < selectedGenres.size - 1) {
                        url += ","
                    }
                }
            }
            Log.d("apiurl", url)
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        val sType = object : TypeToken<List<Shelf>>() {}.type
                        shelf = Gson().fromJson(data.toString(), sType) as ArrayList<Shelf>

                        mediaList = shelf[0].items as ArrayList<MediaItem>
                        updateList()
                        updateUIFilterNoItem()

                        Log.d("apiresult", shelf.toString())
                    }
                },
                {
                    Log.e("apiresult", it.message.toString())
                })
            q.add(stringRequest)
        }
        else if (status == "-") {
            var url = ""
            if (otherUserId != -1) {
                url =
                    "http://70.153.25.84/omnishelf/get_collection.php?id=$collectionId&user_id=$otherUserId&viewer_id=$userId&show_extended=true&sort_by=$sortByType&direction=$sortDirection"
            }
            else {
                url =
                    "http://70.153.25.84/omnishelf/get_collection.php?id=$collectionId&user_id=$userId&viewer_id=$userId&show_extended=true&sort_by=$sortByType&direction=$sortDirection"
            }
            Log.d("apiurl", url)
            if (types.size > 0) {
                url += "&type="
                for (i in 0 until types.size) {
                    url += types[i]
                    if (i < types.size - 1) {
                        url += ","
                    }
                }
            }
            if (selectedGenres.size > 0) {
                url += "&genre_id="
                for (i in 0 until selectedGenres.size) {
                    url += selectedGenres[i].id
                    if (i < selectedGenres.size - 1) {
                        url += ","
                    }
                }
            }
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        val sType = object : TypeToken<List<Collection>>() {}.type
                        collection =
                            Gson().fromJson(data.toString(), sType) as ArrayList<Collection>

                        mediaList = collection[0].items as ArrayList<MediaItem>
                        updateList()
                        updateUIFilterNoItem()

                        Log.d("apiresult", collection.toString())
                    }
                },
                {
                    Log.e("apiresult", it.message.toString())
                })
            q.add(stringRequest)
        }
    }

    fun updateList() {
        binding.collectionItemsRecView.layoutManager = GridLayoutManager(this, 3)
        binding.collectionItemsRecView.setHasFixedSize(true) // untuk tinggi kartunya yang sama semua. aktifkan biar performanya lebih bagus
        binding.collectionItemsRecView.adapter = MediaAdapter(mediaList)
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

    private fun updateUINoItem() {
        // jika tidak ada item di dalam collection, hide button filter
        if (mediaList.size == 0) {
            binding.btnCollectionFilter.visibility = View.GONE
            binding.txtKosong.visibility = View.VISIBLE
            binding.btnBrowseTitle.visibility = View.VISIBLE
        }
        else {
            binding.txtKosong.visibility = View.GONE
            binding.btnBrowseTitle.visibility = View.GONE
        }
    }

    private fun updateUIFilterNoItem() {
        // jika hasil filter kosong, tampilkan teks kosong
        if (mediaList.size == 0) {
            binding.txtKosong.text = "No matched items."
            binding.txtKosong.visibility = View.VISIBLE
        }
        else {
            binding.txtKosong.visibility = View.GONE
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityCollectionDetailBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = ""

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        // ambil id user yang login saat ini
        val sharedFile = packageName
        val shared: SharedPreferences = getSharedPreferences(sharedFile, MODE_PRIVATE)
        userId = shared.getInt("idUserLogin", -1)

        // ambil intent extra
        collectionId = intent.getIntExtra("collection_id", -1)
        status = intent.getStringExtra("status") ?: ""
        otherUserId = intent.getIntExtra("other_user_id", -1)

        // ambil data collection tsb
        loadCompleteCollectionDetail()

        // by default sembunyikan cardLayoutFilter
        binding.cardLayoutFilter.visibility = View.GONE

        // by default sembunyikan teks info no item (txtKosong) dan btnBrowseTitle
        binding.txtKosong.visibility = View.GONE
        binding.btnBrowseTitle.visibility = View.GONE

        // default filter genre
        getGenre()
        updateGenreUI()

        // handle button filter
        binding.btnCollectionFilter.setOnClickListener {
            if (isFilterOpen == false) {
                binding.cardLayoutFilter.visibility = View.VISIBLE
                (binding.btnCollectionFilter as MaterialButton).setIconResource(R.drawable.baseline_close_24)
                isFilterOpen = true
            }
            else {
                binding.cardLayoutFilter.visibility = View.GONE
                (binding.btnCollectionFilter as MaterialButton).setIconResource(R.drawable.filter)
                isFilterOpen = false
            }
        }

        //handle spinner
        val items = arrayOf("Title", "Year", "Rating", "Date Added")
        val adapter = ArrayAdapter(this, android.R.layout.simple_spinner_item, items)
        adapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        binding.spinnerSortType.adapter = adapter

        val itemsDirection = arrayOf("Ascending", "Descending")
        val adapterDirection = ArrayAdapter(this, android.R.layout.simple_spinner_item, itemsDirection)
        adapterDirection.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        binding.spinnerSortDirection.adapter = adapterDirection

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
                    3 -> sortByType = "added_at"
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

        // handle segala elemen di cardLayoutFilter
        binding.checkBoxBook.setOnCheckedChangeListener { button, bool ->
            val density = button.resources.displayMetrics.density
            if (bool) {
                button.setCompoundDrawablesRelativeWithIntrinsicBounds(
                    R.drawable.ic_chip_check_16, 0, 0, 0
                )
                button.compoundDrawablePadding = (6 * density).toInt()
                button.setPaddingRelative(
                    (10 * density).toInt(),
                    button.paddingTop,
                    button.paddingEnd,
                    button.paddingBottom
                )
                if (!types.contains("book")) {
                    types.add("book")
                }
            } else {
                button.setCompoundDrawablesRelativeWithIntrinsicBounds(0, 0, 0, 0)
                button.setPaddingRelative(
                    (14 * density).toInt(),
                    button.paddingTop,
                    button.paddingEnd,
                    button.paddingBottom
                )
                types.remove("book")
            }
            getGenre()
        }

        binding.checkBoxGame.setOnCheckedChangeListener { button, bool ->
            val density = button.resources.displayMetrics.density
            if (bool) {
                button.setCompoundDrawablesRelativeWithIntrinsicBounds(
                    R.drawable.ic_chip_check_16, 0, 0, 0
                )
                button.compoundDrawablePadding = (6 * density).toInt()
                button.setPaddingRelative(
                    (10 * density).toInt(),
                    button.paddingTop,
                    button.paddingEnd,
                    button.paddingBottom
                )
                if (!types.contains("game")) {
                    types.add("game")
                }
            } else {
                button.setCompoundDrawablesRelativeWithIntrinsicBounds(0, 0, 0, 0)
                button.setPaddingRelative(
                    (14 * density).toInt(),
                    button.paddingTop,
                    button.paddingEnd,
                    button.paddingBottom
                )
                types.remove("game")
            }
            getGenre()
        }

        binding.checkBoxMovie.setOnCheckedChangeListener { button, bool ->
            val density = button.resources.displayMetrics.density
            if (bool) {
                button.setCompoundDrawablesRelativeWithIntrinsicBounds(
                    R.drawable.ic_chip_check_16, 0, 0, 0
                )
                button.compoundDrawablePadding = (6 * density).toInt()
                button.setPaddingRelative(
                    (10 * density).toInt(),
                    button.paddingTop,
                    button.paddingEnd,
                    button.paddingBottom
                )
                if (!types.contains("movie")) {
                    types.add("movie")
                }
            } else {
                button.setCompoundDrawablesRelativeWithIntrinsicBounds(0, 0, 0, 0)
                button.setPaddingRelative(
                    (14 * density).toInt(),
                    button.paddingTop,
                    button.paddingEnd,
                    button.paddingBottom
                )
                types.remove("movie")
            }
            getGenre()
        }

        binding.checkBoxMusic.setOnCheckedChangeListener { button, bool ->
            val density = button.resources.displayMetrics.density
            if (bool) {
                button.setCompoundDrawablesRelativeWithIntrinsicBounds(
                    R.drawable.ic_chip_check_16, 0, 0, 0
                )
                button.compoundDrawablePadding = (6 * density).toInt()
                button.setPaddingRelative(
                    (10 * density).toInt(),
                    button.paddingTop,
                    button.paddingEnd,
                    button.paddingBottom
                )
                if (!types.contains("music")) {
                    types.add("music")
                }
            } else {
                button.setCompoundDrawablesRelativeWithIntrinsicBounds(0, 0, 0, 0)
                button.setPaddingRelative(
                    (14 * density).toInt(),
                    button.paddingTop,
                    button.paddingEnd,
                    button.paddingBottom
                )
                types.remove("music")
            }
            getGenre()
        }

        binding.btnSelectGenre.setOnClickListener {
            val genresJson = Gson().toJson(allGenres)
            val dialog = GenreSelectionDialogFragment.newInstance(genresJson)
            dialog.show(supportFragmentManager, "GenreSelectionDialog")
        }

        // Listener Callback saat Dialog Select Genre Mengembalikan Data (OK ditekan)
        supportFragmentManager.setFragmentResultListener("genre_selection_req", this) { _, bundle ->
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

        binding.btnReset.setOnClickListener {
            binding.spinnerSortType.setSelection(0)
            binding.spinnerSortDirection.setSelection(0)
            binding.checkBoxGame.isChecked = false
            binding.checkBoxBook.isChecked = false
            binding.checkBoxMovie.isChecked = false
            binding.checkBoxMusic.isChecked = false
            selectedGenres.clear()
            updateGenreUI()

            // reset list media (tampilkan seluruhnya)
            if (status == "wishlist" || status == "in_progress" || status == "finished") {
                mediaList = shelf[0].items as ArrayList<MediaItem>
            }
            else if (status == "-") {
                mediaList = collection[0].items as ArrayList<MediaItem>
            }
        }

        binding.btnApply.setOnClickListener {
            binding.cardLayoutFilter.visibility = View.GONE
            (binding.btnCollectionFilter as MaterialButton).setIconResource(R.drawable.filter)
            isFilterOpen = false
            getFilteredMediaItem()
        }

        // ===
        // handle button browse title
        binding.btnBrowseTitle.setOnClickListener {
            val intent = Intent(this, MainActivity::class.java)
            intent.putExtra("TARGET_TAB", 1)
            // bersihkan backstack baru membuka MainActivity baru menuju viewPager Search
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            intent.addFlags(Intent.FLAG_ACTIVITY_CLEAR_TASK)
            startActivity(intent)
        }
    }

    override fun onCreateOptionsMenu(menu: Menu?): Boolean {
        menuInflater.inflate(R.menu.collection_detail_toolbar_menu, menu)
        if (status == "wishlist" || status == "in_progress" || status == "finished") {
            menu?.findItem(R.id.itemDelete)?.isVisible = false
        }
        if (otherUserId != -1) {
            menu?.findItem(R.id.itemEdit)?.isVisible = false
            menu?.findItem(R.id.itemDelete)?.isVisible = false
        }
        return true
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when(item.itemId) {
            R.id.itemEdit ->
                EditCollectionFragment
                    .newInstance(collectionId, status).show(supportFragmentManager, "newCollection")
            R.id.itemDelete ->
                DeleteCollectionFragment.newInstance(collectionId).show(supportFragmentManager, "deleteCollection")
            android.R.id.home -> {
                ProfileFragment.needRefresh = false
                onBackPressed()
            }
        }
        return true

    }
}