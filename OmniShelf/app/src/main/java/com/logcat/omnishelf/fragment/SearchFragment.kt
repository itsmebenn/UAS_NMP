package com.logcat.omnishelf.fragment

import android.content.Intent
import android.graphics.ColorMatrix
import android.graphics.ColorMatrixColorFilter
import android.os.Bundle
import android.util.Log
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.recyclerview.widget.GridLayoutManager
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.R
import com.logcat.omnishelf.activity.ListDisplayActivity
import com.logcat.omnishelf.activity.MainActivity
import com.logcat.omnishelf.adapter.CardSearchGenreAdapter
import com.logcat.omnishelf.adapter.ListItemAdapter
import com.logcat.omnishelf.classes.CuratedList
import com.logcat.omnishelf.classes.Genre
import com.logcat.omnishelf.databinding.FragmentSearchBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject

class SearchFragment : Fragment() {
    var curatedList: ArrayList<CuratedList> = ArrayList<CuratedList>()
    var genreList: ArrayList<Genre> = ArrayList<Genre>()
    private lateinit var binding: FragmentSearchBinding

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
        binding = FragmentSearchBinding.inflate(inflater, container, false)
        return binding.root
    }

    fun getCuratedList(){
        val q = Volley.newRequestQueue(requireContext())
        val url = "http://70.153.25.84/omnishelf/get_curated_list.php"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    //berhasil
                    val data = obj.getJSONArray("data")
                    //proses gson
                    val sType = object : TypeToken<List<CuratedList>>() { }.type
                    curatedList = Gson().fromJson(data.toString(), sType) as
                            ArrayList<CuratedList>
                    val lm = LinearLayoutManager(requireContext(), LinearLayoutManager.VERTICAL, false)
                    binding.recFeaturedList.layoutManager = lm
                    binding.recFeaturedList.setHasFixedSize(true)
                    binding.recFeaturedList.adapter = ListItemAdapter("curatedList", curatedList)
                    Log.d("apiresult", curatedList.toString())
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

    fun getGenreList(){
        // get all genre from db
        val q = Volley.newRequestQueue(requireContext())
        val url = "http://70.153.25.84/omnishelf/get_genre.php?limit=4"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            { response ->

                try {
                    val obj = JSONObject(response)
                    if (obj.getString("status") == "SUCCESS") {

                        val data = obj.getJSONArray("data")
                        val sType = object : TypeToken<ArrayList<Genre>>() {}.type
                        genreList = Gson().fromJson(data.toString(), sType) as ArrayList<Genre>

                        binding.recGenre.layoutManager = GridLayoutManager(requireContext(),2)
                        binding.recGenre.setHasFixedSize(true) // untuk tinggi kartunya yang sama semua. aktifkan biar performanya lebih bagus
                        binding.recGenre.adapter = CardSearchGenreAdapter(genreList)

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

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        Picasso.get().load(R.drawable.book).fit().into(binding.imgBook)
        Picasso.get().load(R.drawable.game).fit().into(binding.imgGame)
        Picasso.get().load(R.drawable.movie).fit().into(binding.imgMovie)
        Picasso.get().load(R.drawable.music).fit().into(binding.imgMusic)

        val cm = ColorMatrix().apply {
            setSaturation(0.6f)
            val scale = 0.4f
            val brightnessMatrix = ColorMatrix().apply {
                setScale(scale, scale, scale, 1f)
            }
            postConcat(brightnessMatrix)
        }
        val cf = ColorMatrixColorFilter(cm)
        binding.imgMovie.colorFilter = cf
        binding.imgGame.colorFilter = cf
        binding.imgBook.colorFilter = cf
        binding.imgMusic.colorFilter = cf

        getCuratedList()
        getGenreList()

        binding.btnAllGenres.setOnClickListener {
            val intent = Intent(it.context, ListDisplayActivity::class.java)
            intent.putExtra("displayType", "genre")
            startActivity(intent)
        }

        binding.cardBook.setOnClickListener {
            val intent = Intent(it.context, ListDisplayActivity::class.java)
            intent.putExtra("displayType", "book")
            startActivity(intent)
        }

        binding.cardGame.setOnClickListener {
            val intent = Intent(it.context, ListDisplayActivity::class.java)
            intent.putExtra("displayType", "game")
            startActivity(intent)
        }

        binding.cardMovie.setOnClickListener {
            val intent = Intent(it.context, ListDisplayActivity::class.java)
            intent.putExtra("displayType", "movie")
            startActivity(intent)
        }

        binding.cardMusic.setOnClickListener {
            val intent = Intent(it.context, ListDisplayActivity::class.java)
            intent.putExtra("displayType", "music")
            startActivity(intent)
        }

        binding.editTextSearch.setOnClickListener {
//            val intent = Intent(it.context, SearchResultActivity::class.java)
//            startActivity(intent)
//            activity?.overridePendingTransition(0, 0) // (CARA TAMBAHAN)

            requireActivity().supportFragmentManager.beginTransaction()
                .replace(R.id.overlayContainer, FragmentSearchResult.newInstance(0))
                .addToBackStack("SearchResult")
                .commit()
            (activity as? MainActivity)?.showBackButton(true)
        }
        binding.btnFilter.setOnClickListener {
            requireActivity().supportFragmentManager.beginTransaction()
                .replace(R.id.overlayContainer, FragmentSearchResult.newInstance(1))
                .addToBackStack("SearchResult")
                .commit()
            (activity as? MainActivity)?.showBackButton(true)
        }
    }

    companion object {
        @JvmStatic
        fun newInstance(param1: String, param2: String) =
            SearchFragment().apply {
                arguments = Bundle().apply {
                }
            }
    }
}