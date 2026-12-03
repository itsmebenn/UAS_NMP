package com.logcat.omnishelf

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
import com.logcat.omnishelf.databinding.FragmentUserCollectionBinding
import com.logcat.omnishelf.databinding.FragmentUserReviewBinding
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
    private var param1: String? = null
    private var param2: String? = null

    private lateinit var binding : FragmentUserCollectionBinding
    private var userId: Int = -1
    private var collections =  ArrayList<Collection>()
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {
            param1 = it.getString(ARG_PARAM1)
            param2 = it.getString(ARG_PARAM2)
        }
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
            adapter = CollectionAdapter(collections, childFragmentManager)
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
                        if(shelfObj.getString("visibility") == "public"){
                            val defaultCollection = Collection(-1,
                                shelfObj.getString("status"),
                                shelfObj.getInt("item_count"),
                                shelfObj.getString("visibility"),
                                shelfObj.getString("poster_url"),
                                shelfObj.getString("banner_url")
                            )
                            collections.add(defaultCollection)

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
        @JvmStatic
        fun newInstance(param1: String, param2: String) =
            UserCollectionFragment().apply {
                arguments = Bundle().apply {
                    putString(ARG_PARAM1, param1)
                    putString(ARG_PARAM2, param2)
                }
            }
    }
}