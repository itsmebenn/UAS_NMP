package com.logcat.omnishelf.fragment

import android.content.Context
import android.content.Intent
import android.content.SharedPreferences
import android.os.Bundle
import android.util.Log
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.RequestQueue
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.activity.SearchPeopleActivity
import com.logcat.omnishelf.adapter.FeedAdapter
import com.logcat.omnishelf.classes.Feed
import com.logcat.omnishelf.databinding.FragmentCommunityBinding
import org.json.JSONObject

/**
 * A simple [Fragment] subclass.
 * Use the [CommunityFragment.newInstance] factory method to
 * create an instance of this fragment.
 */
class CommunityFragment : Fragment() {
    private lateinit var binding: FragmentCommunityBinding
    private lateinit var q: RequestQueue
    private var userId: Int = -1
    private var feeds = ArrayList<Feed>()

    fun updateList() {
        val lm = LinearLayoutManager(activity)
        with(binding.feedRecView) {
            layoutManager = lm
            //setHasFixedSize(true)
            adapter = FeedAdapter(feeds, userId, childFragmentManager)
        }
    }

    fun loadFeeds() {
        Log.d("DEBUG", "LOAD FEEDS")
        // ambil 20 aktivitas terbaru teman
        var url = "http://70.153.25.84/omnishelf/get_feeds.php?user_id=$userId"
        var stringRequest = StringRequest(
            Request.Method.GET,
            url,
            {
                Log.d("apiresult", it)
                Log.d("apiresult", "Userid = $userId")
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    val data = obj.getJSONArray("data")

                    val sType = object: TypeToken<List<Feed>>() {}.type
                    feeds = Gson().fromJson(data.toString(), sType) as ArrayList<Feed>

                    if (feeds.size > 0) {
                        binding.txtNoFriends.visibility = View.GONE
                    }
                    else {
                        binding.txtNoFriends.visibility = View.VISIBLE
                    }
                    updateList()
                    Log.d("apiresult", feeds.toString())
                }
                else {
                    if (obj.getString("message") == "No data found") {
                        binding.txtNoFriends.visibility = View.VISIBLE
                    }
                }
            },
            {
                Log.e("apiresult", it.message.toString())
            })
        q.add(stringRequest)
    }

    fun refreshIndividualItem(position: Int, newShelfStatus: String) {
        feeds[position].my_shelf_status = newShelfStatus
        binding.feedRecView.adapter?.notifyItemChanged(position)
    }

    fun refreshIndividualItemForCollection(position: Int, collectionIds: ArrayList<Int>?) {
        feeds[position].my_collection_id = collectionIds
        binding.feedRecView.adapter?.notifyItemChanged(position)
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

        // queue utk volley
        q = Volley.newRequestQueue(activity)
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        binding = FragmentCommunityBinding.inflate(layoutInflater)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        //loadFeeds()

        // default sembunyikan txtNoFriends
        binding.txtNoFriends.visibility = View.GONE

        binding.editTextSearch.setOnClickListener {
            val intent = Intent(requireContext(), SearchPeopleActivity::class.java)
            requireContext().startActivity(intent)
        }
    }

    override fun onResume() {
        super.onResume()
        if (needRefresh == true) {
            loadFeeds()
        }
        else {
            needRefresh = true
        }
    }

    companion object {
        var needRefresh = true // Bernilai true saat pertama kali dibuka
        /**
         * Use this factory method to create a new instance of
         * this fragment using the provided parameters.
         *
         * @param param1 Parameter 1.
         * @param param2 Parameter 2.
         * @return A new instance of fragment CommunityFragment.
         */
        // TODO: Rename and change types and number of parameters
        @JvmStatic
        fun newInstance(param1: String, param2: String) =
            CommunityFragment().apply {
                arguments = Bundle().apply {
                }
            }
    }
}