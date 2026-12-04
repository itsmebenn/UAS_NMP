package com.logcat.omnishelf.fragment

import android.graphics.Color
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.core.graphics.drawable.toDrawable
import androidx.fragment.app.DialogFragment
import androidx.recyclerview.widget.LinearLayoutManager
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.adapter.GenreSelectionAdapter
import com.logcat.omnishelf.classes.Genre
import com.logcat.omnishelf.databinding.FragmentGenreSelectionDialogBinding

class GenreSelectionDialogFragment : DialogFragment() {
    private lateinit var binding: FragmentGenreSelectionDialogBinding
    private var allGenres = ArrayList<Genre>()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.getString("genres_json")?.let {
            val type = object : TypeToken<ArrayList<Genre>>() {}.type
            allGenres = Gson().fromJson(it, type)
        }
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View {
        binding = FragmentGenreSelectionDialogBinding.inflate(inflater, container, false)
        dialog?.window?.setBackgroundDrawable(Color.TRANSPARENT.toDrawable())
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val width = (resources.displayMetrics.widthPixels * 0.90).toInt()
        dialog?.window?.setLayout(width, ViewGroup.LayoutParams.WRAP_CONTENT)

        binding.recGenres.layoutManager = LinearLayoutManager(requireContext())
        binding.recGenres.adapter = GenreSelectionAdapter(allGenres)

        binding.btnClear.setOnClickListener {
            for (genre in allGenres) {
                genre.isSelected = false
            }
            binding.recGenres.adapter?.notifyDataSetChanged()
        }

        binding.btnOk.setOnClickListener {
            val resultJson = Gson().toJson(allGenres)
            val resultBundle = Bundle().apply { putString("selected_genres_json", resultJson) }
            parentFragmentManager.setFragmentResult("genre_selection_req", resultBundle)
            dismiss()
        }
    }

    companion object {
        @JvmStatic
        fun newInstance(genresJson: String) = GenreSelectionDialogFragment().apply {
            arguments = Bundle().apply { putString("genres_json", genresJson) }
        }
    }
}