package com.logcat.omnishelf.fragment

import android.content.Context
import android.content.SharedPreferences
import android.os.Bundle
import android.util.Log
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.AdapterView
import android.widget.ArrayAdapter
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.R
import com.logcat.omnishelf.adapter.CollectionAdapter
import com.logcat.omnishelf.classes.Collection
import com.logcat.omnishelf.databinding.FragmentShelfBinding
import org.json.JSONObject

/**
 * A simple [Fragment] subclass.
 * Use the [ShelfFragment.newInstance] factory method to
 * create an instance of this fragment.
 */
class ShelfFragment : Fragment() {
    private lateinit var binding: FragmentShelfBinding
    private var userId: Int = -1
    private var collections = ArrayList<Collection>()
    private var topGenre: String = "-"
    private var numFinished: Int = 0
    private var filterSummary: String = "this_month"

    fun updateList() {
        val lm = LinearLayoutManager(activity)
        with(binding.collectionRecView) {
            layoutManager = lm
            setHasFixedSize(true)
            // mengoper juga Fragment Manager ke adapter recycler view, agar adapter bisa membuka fragment lain menggunakan fragment ini
            adapter = CollectionAdapter(collections, childFragmentManager)
        }
    }

    fun getSummaryData(filter:String) {
        // Ambil data summary
        var q = Volley.newRequestQueue(activity)
        var url = "http://70.153.25.84/omnishelf/get_summary.php?user_id=$userId&period=$filter"
        var stringRequest = StringRequest(
            Request.Method.GET,
            url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    val data = obj.getJSONObject("data")

                    // Ambil objek genre pertama (karna data urut dari terbanyak ke tersedikit)
                    var genres = data.getJSONArray("genres")
                    if (genres != null && genres.length() > 0) {
                        val genre = genres.getJSONObject(0)
                        topGenre = genre.getString("name")
                    } else {
                        topGenre = "-" // Jika belum ada media yg dikonsumsi selama periode tsb
                    }

                    numFinished = data.getInt("total_finished")

                    // update ui
                    binding.txtTopGenre.text = topGenre
                    binding.txtNumFinished.text = numFinished.toString()
                }
            },
            {
                Log.e("apiresult", it.message.toString())
            })
        q.add(stringRequest)
    }

    fun loadCollections() {
        collections.clear()
        collections.add(Collection(-1, "wishlist", 0, "public"))
        collections.add(Collection(-1, "in_progress", 0, "public"))
        collections.add(Collection(-1, "finished", 0, "public"))

        // Ambil data wishlist, in progress, finished sebagai default collection
        var q = Volley.newRequestQueue(activity)
        var urlShelf = "http://70.153.25.84/omnishelf/get_shelf.php?user_id=$userId&viewer_id=$userId"
        var stringRequest = StringRequest(
            Request.Method.GET,
            urlShelf,
            {
                Log.d("apiresult", it)
                Log.d("apiresult", "Userid = $userId")
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    val data = obj.getJSONArray("data")

                    for (i in 0 until data.length()) {
                        val shelfObj = data.getJSONObject(i)
                        if (shelfObj.getString("status") == "wishlist") {
                            collections[0].item_count = shelfObj.getInt("item_count")
                            collections[0].visibility = shelfObj.getString("visibility")
                            collections[0].poster_url = shelfObj.getString("poster_url")
                            collections[0].banner_url = shelfObj.getString("banner_url")
                        }
                        else if (shelfObj.getString("status") == "in_progress") {
                            collections[1].item_count = shelfObj.getInt("item_count")
                            collections[1].visibility = shelfObj.getString("visibility")
                            collections[1].poster_url = shelfObj.getString("poster_url")
                            collections[1].banner_url = shelfObj.getString("banner_url")
                        }
                        else if (shelfObj.getString("status") == "finished") {
                            collections[2].item_count = shelfObj.getInt("item_count")
                            collections[2].visibility = shelfObj.getString("visibility")
                            collections[2].poster_url = shelfObj.getString("poster_url")
                            collections[2].banner_url = shelfObj.getString("banner_url")
                        }
                    }
                    Log.d("apiresult", collections.toString())

                    // Ambil data collection user yg sedang login saat ini
                    var urlCollection = "http://70.153.25.84/omnishelf/get_collection.php?user_id=$userId&viewer_id=$userId"
                    var stringRequest2 = StringRequest(
                        Request.Method.GET,
                        urlCollection,
                        {
                            Log.d("apiresult", it)
                            val obj = JSONObject(it)
                            if (obj.getString("status") == "SUCCESS") {
                                val data = obj.getJSONArray("data")

                                val sType = object: TypeToken<List<Collection>>() {}.type
                                val hasilGson = Gson().fromJson(data.toString(), sType) as ArrayList<Collection>
                                for (i in 0 until hasilGson.size) {
                                    collections.add(hasilGson[i])
                                }

                                updateList()
                                Log.d("apiresult", collections.toString())
                            }
                            else {
                                updateList()
                            }
                        },
                        {
                            Log.e("apiresult", it.message.toString())
                        })
                    q.add(stringRequest2)
                }
            },
            {
                Log.e("apiresult", it.message.toString())
            })
        q.add(stringRequest)
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {
        }

        // ambil id user yang login saat ini
        val context = requireContext()
        val sharedFile = context.packageName
        val shared: SharedPreferences = context.getSharedPreferences(sharedFile, Context.MODE_PRIVATE)
        userId = shared.getInt("idUserLogin", -1)
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        binding = FragmentShelfBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        // default summary yg tampil: this month
        getSummaryData("this_month")

        // spinner
        val context = requireContext()
        val summaryFilter = arrayOf("This Month", "This Year")
        val adapter = ArrayAdapter(context, R.layout.spinner_item, summaryFilter)
        adapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        binding.spinnerFilter.adapter = adapter
        binding.spinnerFilter.onItemSelectedListener = object: AdapterView.OnItemSelectedListener {
            override fun onItemSelected(parent: AdapterView<*>?, view: View?,
                                        position: Int, id: Long) {
                if (position == 0) {
                    filterSummary = "this_month"
                    getSummaryData("this_month")
                }
                else if (position == 1) {
                    filterSummary = "this_year"
                    getSummaryData("this_year")
                }
            }

            override fun onNothingSelected(parent: AdapterView<*>?) { }
        }

        // button new
        binding.btnNewCollection.setOnClickListener {
            var newCollectionFragment = NewCollectionFragment()

            // menggunakan childFragmentManager (sebagai pengganti supportFragmentManager), yaitu FragmentManager yg dimiliki Fragment untuk menampilkan dan mengatur Fragment lain
            childFragmentManager.beginTransaction().apply{
                newCollectionFragment.show(this, "newCollection")
            }
        }
    }

    override fun onResume() {
        super.onResume()
        // refresh data
        getSummaryData(filterSummary)
        loadCollections()
    }

    companion object {
        /**
         * Use this factory method to create a new instance of
         * this fragment using the provided parameters.
         *
         * @param param1 Parameter 1.
         * @param param2 Parameter 2.
         * @return A new instance of fragment ShelfFragment.
         */
        // TODO: Rename and change types and number of parameters
        @JvmStatic
        fun newInstance(param1: String, param2: String) =
            ShelfFragment().apply {
                arguments = Bundle().apply {
                }
            }
    }
}