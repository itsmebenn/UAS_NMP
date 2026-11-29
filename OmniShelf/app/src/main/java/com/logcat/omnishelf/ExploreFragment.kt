package com.logcat.omnishelf

import android.content.Context
import android.content.Intent
import android.content.SharedPreferences
import android.os.Bundle
import android.util.Log
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Toast
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.android.material.tabs.TabLayoutMediator
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.databinding.FragmentExploreBinding
import org.json.JSONObject


class ExploreFragment : Fragment() {
    private lateinit var binding: FragmentExploreBinding
    var newMedia: ArrayList<MediaItem> = ArrayList()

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
            "https://ichef.bbci.co.uk/news/480/cpsprodpb/34b6/live/03c3e400-6b19-11f1-be36-65d2d6d55e70.jpg.webp",
            "https://cdn.district.in/movies-assets/images/cinema/1_Cover-c79c9120-84e5-11f1-908e-4d7d88dba940.jpg",
            "https://assets-in.bmscdn.com/iedb/movies/images/mobile/listing/medium/the-odyssey-et00480917-1778421834.jpg"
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

        // mengisi data newMedia

        val q = Volley.newRequestQueue(requireContext())
        val url = "http://70.153.25.84/omnishelf/get_media.php?sort_by=year&limit=5&show_extended=false"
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
        val lm = LinearLayoutManager(requireContext(), LinearLayoutManager.HORIZONTAL, false)
        binding.recMedia.layoutManager = lm
        binding.recMedia.setHasFixedSize(true)
        binding.recMedia.adapter = MediaAdapter(newMedia)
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