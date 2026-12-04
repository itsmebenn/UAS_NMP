package com.logcat.omnishelf.fragment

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
import com.logcat.omnishelf.adapter.BannerAdapter
import com.logcat.omnishelf.adapter.MediaAdapter
import com.logcat.omnishelf.classes.MediaItem
import com.logcat.omnishelf.databinding.FragmentExploreBinding
import org.json.JSONObject


class ExploreFragment : Fragment() {
    private lateinit var binding: FragmentExploreBinding
    var newMedia: ArrayList<MediaItem> = ArrayList()
    var trending: ArrayList<MediaItem> = ArrayList()
    var topRated: ArrayList<MediaItem> = ArrayList()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {
        }
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        // Inflate the layout for this fragment
        binding = FragmentExploreBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        val bannerUrls = listOf(
            "http://70.153.25.84/omnishelf/assets/banner/99_grand_theft_auto_vi_banner.webp",
            "http://70.153.25.84/omnishelf/assets/banner/134_avengers_doomsday_banner.webp",
            "http://70.153.25.84/omnishelf/assets/external/the_odyssey.avif"
        )

        val adapter = BannerAdapter(bannerUrls)
        binding.bannerViewPager.adapter = adapter

        // handle loop button ketika klik
        val itemCount = bannerUrls.size

        binding.btnGeserKanan.setOnClickListener {
            if (itemCount > 0) {
                val currentItem = binding.bannerViewPager.currentItem
                val nextItem = (currentItem + 1) % itemCount
                binding.bannerViewPager.setCurrentItem(nextItem, true)
            }
        }

        binding.btnGeserKiri.setOnClickListener {
            if (itemCount > 0) {
                val currentItem = binding.bannerViewPager.currentItem
                val prevItem = if (currentItem - 1 < 0) itemCount - 1 else currentItem - 1
                binding.bannerViewPager.setCurrentItem(prevItem, true)
            }
        }

        getNewMedia()
        getTrendingMedia()
        getTopRated()
    }

    fun getNewMedia(){
        // mengisi data newMedia
        val q = Volley.newRequestQueue(requireContext())
        val url = "http://70.153.25.84/omnishelf/get_media.php?sort_by=year&limit=5&show_extended=false&future=false"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    //berhasil
                    val data = obj.getJSONArray("data")
                    //proses gson
                    val sType = object : TypeToken<List<MediaItem>>() { }.type
                    newMedia = Gson().fromJson(data.toString(), sType) as
                            ArrayList<MediaItem>
                    Log.d("apiresult", newMedia.toString())
                    setupNewMediaList()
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

    fun getTrendingMedia(){
        // mengisi data newMedia
        val q = Volley.newRequestQueue(requireContext())
        val url = "http://70.153.25.84/omnishelf/get_media.php?limit=5&show_extended=false&special=trending"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    //berhasil
                    val data = obj.getJSONArray("data")
                    //proses gson
                    val sType = object : TypeToken<List<MediaItem>>() { }.type
                    trending = Gson().fromJson(data.toString(), sType) as
                            ArrayList<MediaItem>
                    Log.d("apiresult", newMedia.toString())
                    setupTrendingList()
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

    fun getTopRated(){
        // mengisi data newMedia
        val q = Volley.newRequestQueue(requireContext())
        val url = "http://70.153.25.84/omnishelf/get_media.php?sort_by=avg_rating&limit=5&show_extended=false&special=top_rated"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    //berhasil
                    val data = obj.getJSONArray("data")
                    //proses gson
                    val sType = object : TypeToken<List<MediaItem>>() { }.type
                    topRated = Gson().fromJson(data.toString(), sType) as
                            ArrayList<MediaItem>
                    Log.d("apiresult", newMedia.toString())
                    setupTopRatedList()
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

    private fun setupNewMediaList(){
        val lm = LinearLayoutManager(requireContext(), LinearLayoutManager.HORIZONTAL, false)
        binding.recMedia.layoutManager = lm
        binding.recMedia.setHasFixedSize(true)
        binding.recMedia.adapter = MediaAdapter(newMedia)
    }

    private fun setupTrendingList(){
        val lm = LinearLayoutManager(requireContext(), LinearLayoutManager.HORIZONTAL, false)
        binding.recTrending.layoutManager = lm
        binding.recTrending.setHasFixedSize(true)
        binding.recTrending.adapter = MediaAdapter(trending)
    }

    private fun setupTopRatedList(){
        val lm = LinearLayoutManager(requireContext(), LinearLayoutManager.HORIZONTAL, false)
        binding.recTopRated.layoutManager = lm
        binding.recTopRated.setHasFixedSize(true)
        binding.recTopRated.adapter = MediaAdapter(topRated)
    }

    companion object {
        /**
         * Use this factory method to create a new instance of
         * this fragment using the provided parameters.
         *
         * @param param1 Parameter 1.
         * @param param2 Parameter 2.
         * @return A new instance of fragment ExploreFragment.
         */
        // TODO: Rename and change types and number of parameters
        @JvmStatic
        fun newInstance(param1: String, param2: String) =
            ExploreFragment().apply {
                arguments = Bundle().apply {
                }
            }
    }
}