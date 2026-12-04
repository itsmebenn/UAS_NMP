package com.logcat.omnishelf.fragment

import android.content.Context
import android.content.SharedPreferences
import android.os.Bundle
import android.util.Log
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.adapter.CollectionAdapter
import com.logcat.omnishelf.classes.Collection
import com.logcat.omnishelf.databinding.FragmentUserCollectionBinding
import org.json.JSONObject

// TODO: Rename parameter arguments, choose names that match
// the fragment initialization parameters, e.g. ARG_ITEM_NUMBER
private const val ARG_PARAM1 = "param1"
private const val ARG_PARAM2 = "param2"

/**
 * A simple [Fragment] subclass.
 * Use the [UserCollectionFragment.newInstance] factory method to
 * create an instance of this fragment.
 */
class UserCollectionFragment : Fragment() {
    // TODO: Rename and change types of parameters
    // EDIT by Andrea (hapus param1, param2) dan ganti ke
    private var otherUserId: Int = -1
    // ===

    private lateinit var binding : FragmentUserCollectionBinding
    private var userId: Int = -1
    private var collections =  ArrayList<Collection>()
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // EDIT by Andrea
        arguments?.let {
            otherUserId = it.getInt("other_user_id")
        }
        // ===
        val context = requireContext()
        val sharedFile = context.packageName
        val shared: SharedPreferences = context.getSharedPreferences(sharedFile, Context.MODE_PRIVATE)
        userId = shared.getInt("idUserLogin", -1)
    }

    fun updateList(){
        val lm = LinearLayoutManager(activity)
        with(binding.recUserCollection) {
            layoutManager = lm
            setHasFixedSize(true)
            // mengoper juga Fragment Manager ke adapter recycler view, agar adapter bisa membuka fragment lain menggunakan fragment ini
            adapter = CollectionAdapter(collections, childFragmentManager, otherUserId)
        }
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        // Inflate the layout for this fragment
        binding = FragmentUserCollectionBinding.inflate(layoutInflater)
        return binding.root
    }

    fun loadCollections() {
        collections.clear()

        collections.add(Collection(-1, "wishlist", 0, "public"))
        collections.add(Collection(-1, "in_progress", 0, "public"))
        collections.add(Collection(-1, "finished", 0, "public"))

        // Ambil data wishlist, in progress, finished sebagai default collection
        var q = Volley.newRequestQueue(activity)
        // EDIT by Andrea
        var urlShelf = ""
        if (otherUserId != -1) {
            urlShelf = "http://70.153.25.84/omnishelf/get_shelf.php?user_id=$otherUserId&viewer_id=$userId"
        }
        else {
            urlShelf = "http://70.153.25.84/omnishelf/get_shelf.php?user_id=$userId&viewer_id=$userId"
        }
        // ===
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
                    // Ambil data collection user yg sedang login saat ini
                    // EDIT by Andrea
                    var urlCollection = ""
                    if (otherUserId != -1) {
                        urlCollection = "http://70.153.25.84/omnishelf/get_collection.php?user_id=$otherUserId&viewer_id=$userId"
                    }
                    else {
                        urlCollection = "http://70.153.25.84/omnishelf/get_collection.php?user_id=$userId&viewer_id=$userId"
                    }
                    // ===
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

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        loadCollections()
    }
    companion object {
        /**
         * Use this factory method to create a new instance of
         * this fragment using the provided parameters.
         *
         * @param param1 Parameter 1.
         * @param param2 Parameter 2.
         * @return A new instance of fragment UserCollectionFragment.
         */
        // TODO: Rename and change types and number of parameters
        // EDIT by Andrea
        @JvmStatic
        fun newInstance(otherUserId: Int) =
            UserCollectionFragment().apply {
                arguments = Bundle().apply {
                    putInt("other_user_id", otherUserId)
                }
            }
        // ===
    }
}