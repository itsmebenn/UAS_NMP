package com.logcat.omnishelf

import android.content.Intent
import android.graphics.ColorMatrix
import android.graphics.ColorMatrixColorFilter
import android.os.Bundle
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.recyclerview.widget.LinearLayoutManager
import com.logcat.omnishelf.databinding.FragmentSearchBinding
import com.squareup.picasso.Picasso

class SearchFragment : Fragment() {
    // TODO: Rename and change types of parameters
    private var param1: String? = null
    private var param2: String? = null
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

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
         
        val curatedLists = arrayListOf(
            "New Releases",
            "Children Books",
            "Japanese Literature",
            "Top Rated",
            "Most Wishlisted"
        )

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

        binding.recFeaturedList.apply {
            layoutManager = LinearLayoutManager(requireContext())
            adapter = ListItemAdapter("curatedList", curatedLists = curatedLists)
        }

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