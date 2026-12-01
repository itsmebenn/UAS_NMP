package com.logcat.omnishelf

import android.content.Context
import android.os.Bundle
import android.text.Editable
import android.text.TextWatcher
import android.util.Log
import android.view.KeyEvent
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.view.inputmethod.InputMethodManager
import android.widget.AdapterView
import android.widget.ArrayAdapter
import androidx.recyclerview.widget.GridLayoutManager
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.android.material.button.MaterialButton
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.databinding.FragmentSearchResultBinding
import org.json.JSONObject
import java.util.Calendar


class FragmentSearchResult : Fragment() {
    private lateinit var binding: FragmentSearchResultBinding
    private var mediaSearchResult: ArrayList<MediaItem> = ArrayList<MediaItem>()
    private var filterBoxState: Boolean = false
    private var openFilter = 0
    private var tahunMin = 0
    private var tahunMax = 0

    // variabel untuk searching
    var sortByType = "title"
    var sortDirection = "descending"
    var types = arrayListOf<String>()
    var allGenres: ArrayList<Genre> = ArrayList<Genre>()
    var selectedGenres: ArrayList<Genre> = ArrayList<Genre>()
    var rating = "any"
    var selectedMinYear = 0
    var selectedMaxYear = 0

    val MAX_DISPLAY = 2

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {
            openFilter = it.getInt("openFilter")
        }
    }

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
        val q = Volley.newRequestQueue(requireContext())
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

    private fun getAPI(){
        mediaSearchResult.clear()
        if (binding.editTextSearch.text.toString() != ""){
            val q = Volley.newRequestQueue(requireContext())
            val url = "http://70.153.25.84/omnishelf/get_media.php"
            val stringRequest = object : StringRequest(
                Method.POST, url,
                Response.Listener{
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        binding.txtSearchLabel.visibility = View.GONE
                        binding.constraintLayoutSearchResult.visibility = View.VISIBLE
                        binding.txtSearchTitle.setText("Search result for \"" + binding.editTextSearch.text.toString() + "\":")
                        //berhasil
                        val data = obj.getJSONArray("data")
                        //proses gson
                        val sType = object : TypeToken<List<MediaItem>>() { }.type
                        mediaSearchResult = Gson().fromJson(data.toString(), sType) as
                                ArrayList<MediaItem>
                        Log.d("apiresult", mediaSearchResult.toString())
                        setupMediaList()
                    } else {
                        if (obj.getString("message") == "No data found") {
                            binding.txtSearchLabel.text = "No media found."
                            binding.txtSearchLabel.visibility = View.VISIBLE
                            binding.constraintLayoutSearchResult.visibility = View.GONE
                        }
                    }
                },
                Response.ErrorListener {
                    Log.d("apiresult", it.message.toString())
                }
            ){
                override fun getParams() = hashMapOf(
                    "search" to binding.editTextSearch.text.toString(),
                    "year_min" to selectedMinYear.toString(),
                    "year_max" to selectedMaxYear.toString(),
                    "type" to types.joinToString(","),
                    "sort_by" to sortByType,
                    "direction" to sortDirection,
                    "show_extended" to "false",
                    "avg_rating" to rating,
                    "genre_id" to selectedGenres.joinToString(",") { it.id.toString() }
                )
            }
            var debug = "search:${binding.editTextSearch.text.toString()}\n year_min:${selectedMinYear.toString()}\n " +
                    "year_max:${selectedMaxYear.toString()}\n type:${types.joinToString(",")}\n " +
                    "sort_by:${sortByType}\n direction:${sortDirection}\n show_extended:false, avg_rating:${rating}\n " +
                    "genre_id:${selectedGenres.joinToString(",") { it.id.toString() }}"
            Log.d("apiresult", debug)
            q.add(stringRequest)
        } else {
            binding.txtSearchLabel.visibility = View.VISIBLE
            binding.constraintLayoutSearchResult.visibility = View.GONE
            binding.txtSearchLabel.text = "Find media you like"
        }
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
       binding = FragmentSearchResultBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        getGenre()

        binding.main.setOnClickListener {
            hideKeyboard()
        }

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

//        binding.checkBoxGame.isChecked = true
//        binding.checkBoxBook.isChecked = true
//        binding.checkBoxMovie.isChecked = true
//        binding.checkBoxMusic.isChecked = true

        setMinMaxMediaYear()

        if (openFilter == 1) {
            binding.cardLayoutFilter.visibility = View.VISIBLE
            (binding.btnFilter as MaterialButton).setIconResource(R.drawable.baseline_close_24)
            filterBoxState = true
        } else {
            binding.cardLayoutFilter.visibility = View.GONE
            // Auto-focus dan langsung buka keyboard
            binding.editTextSearch.requestFocus()
            binding.editTextSearch.postDelayed({
                                                   if (isAdded) {
                                                       val imm = requireContext().getSystemService(Context.INPUT_METHOD_SERVICE) as InputMethodManager
                                                       imm.showSoftInput(binding.editTextSearch, InputMethodManager.SHOW_IMPLICIT)
                                                   }
                                               }, 150)
        }

        binding.constraintLayoutSearchResult.visibility = View.GONE

        // Listener Callback saat Dialog Select Genre Mengembalikan Data (OK ditekan)
        childFragmentManager.setFragmentResultListener("genre_selection_req", viewLifecycleOwner) { _, bundle ->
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

        binding.btnSelectGenre.setOnClickListener {
            val genresJson = Gson().toJson(allGenres)
            val dialog = GenreSelectionDialogFragment.newInstance(genresJson)
            dialog.show(childFragmentManager, "GenreSelectionDialog")
        }

        binding.btnFilter.setOnClickListener {
            hideKeyboard()
            if (filterBoxState) {
                binding.cardLayoutFilter.visibility = View.GONE
                (binding.btnFilter as MaterialButton).setIconResource(R.drawable.filter) // ganti nama ikon filtermu
                filterBoxState = false
            } else {
                binding.cardLayoutFilter.visibility = View.VISIBLE
                (binding.btnFilter as MaterialButton).setIconResource(R.drawable.baseline_close_24)
                filterBoxState = true
            }
        }

        //handle spinner
        val items = arrayOf("Title", "Year", "Rating")
        val adapter = ArrayAdapter(requireContext(), android.R.layout.simple_spinner_item, items)
        adapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        binding.spinnerSortType.adapter = adapter

        val itemsDirection = arrayOf("Ascending", "Descending")
        val adapterDirection = ArrayAdapter(requireContext(), android.R.layout.simple_spinner_item, itemsDirection)
        adapterDirection.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        binding.spinnerSortDirection.adapter = adapterDirection

        val itemsRating = arrayOf("Any", "4.5+","4.0+", "3.5+", "3.0+", "2.5+", "2.0+")
        val adapterRating = ArrayAdapter(requireContext(), android.R.layout.simple_spinner_item, itemsRating)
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

        binding.btnReset.setOnClickListener {
            binding.spinnerRating.setSelection(0)
            binding.spinnerSortDirection.setSelection(0)
            binding.spinnerRating.setSelection(0)
            binding.checkBoxGame.isChecked = false
            binding.checkBoxBook.isChecked = false
            binding.checkBoxMovie.isChecked = false
            binding.checkBoxMusic.isChecked = false
            selectedGenres.clear()
            updateGenreUI()
            setupYearSlider(tahunMin, tahunMax, tahunMin, tahunMax)
        }

        binding.btnApply.setOnClickListener {
            // 4. Mengambil nilai saat tombol Apply diklik
            selectedMinYear = binding.sliderYear.values[0].toInt()
            selectedMaxYear = binding.sliderYear.values[1].toInt()
            if (!binding.editTextSearch.text.toString().isBlank()){
                getAPI()
            }
            binding.cardLayoutFilter.visibility = View.GONE
            filterBoxState = false
        }

        binding.editTextSearch.addTextChangedListener(object: TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {
            }

            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {
            }

            override fun afterTextChanged(s: Editable?) {
                if (binding.editTextSearch.text.toString() != ""){
                    getAPI()
                } else {
                    binding.txtSearchLabel.visibility = View.VISIBLE
                    binding.constraintLayoutSearchResult.visibility = View.GONE
                    binding.txtSearchLabel.text = "Find media you like"
                }
            }
        })

        binding.editTextSearch.setOnKeyListener { v, keyCode, event ->
            if(keyCode == KeyEvent.KEYCODE_ENTER) {
                hideKeyboard()
                binding.editTextSearch.clearFocus()
                return@setOnKeyListener true
            }
            // fix the backspace bug
//            if (keyCode == KeyEvent.KEYCODE_DEL) {
//                binding.editTextSearch.setText(binding.editTextSearch.text.toString().dropLast(1))
//                binding.editTextSearch.setSelection(binding.editTextSearch.text?.length ?: 0)
//            }

            false
        }

    }

    private fun searchMediaApi(keyword: String) {
        // Panggil Volley ke endpoint search lalu pasang hasilnya ke recSearchResults
    }

    private fun hideKeyboard() {
        val imm = requireContext().getSystemService(Context.INPUT_METHOD_SERVICE) as InputMethodManager
        imm.hideSoftInputFromWindow(binding.editTextSearch.windowToken, 0)
        binding.editTextSearch.clearFocus()
    }
    private fun setupMediaList(){
        val lm = LinearLayoutManager(requireContext(), LinearLayoutManager.VERTICAL, false)
        binding.recSearchResult.layoutManager = lm
        binding.recSearchResult.setHasFixedSize(true)
        binding.recSearchResult.adapter = SearchResultAdapter(mediaSearchResult)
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
        val lm = GridLayoutManager(requireContext(), MAX_DISPLAY, GridLayoutManager.VERTICAL, false)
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
            val q = Volley.newRequestQueue(requireContext())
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
            val q = Volley.newRequestQueue(requireContext())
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

    override fun onDestroyView() {
        hideKeyboard()
        super.onDestroyView()
    }

    companion object {
        @JvmStatic
        fun newInstance(openFilter: Int) =
            FragmentSearchResult().apply {
                arguments = Bundle().apply {
                    putInt("openFilter", openFilter)
                }
            }
    }
}