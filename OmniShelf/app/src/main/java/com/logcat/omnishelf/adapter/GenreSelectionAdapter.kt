package com.logcat.omnishelf.adapter

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.classes.Genre
import com.logcat.omnishelf.databinding.ItemGenreCheckboxBinding

class GenreSelectionAdapter(private val genres: ArrayList<Genre>) :
    RecyclerView.Adapter<GenreSelectionAdapter.GenreViewHolder>() {

    class GenreViewHolder(val binding: ItemGenreCheckboxBinding) : RecyclerView.ViewHolder(binding.root)

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): GenreViewHolder {
        val binding = ItemGenreCheckboxBinding.inflate(
            LayoutInflater.from(parent.context), parent, false
        )
        return GenreViewHolder(binding)
    }

    override fun onBindViewHolder(holder: GenreViewHolder, position: Int) {
        val item = genres[position]
        with(holder.binding.cbGenre) {
            setOnCheckedChangeListener(null)
            text = item.name
            isChecked = item.isSelected

            setOnCheckedChangeListener { _, isChecked ->
                item.isSelected = isChecked
            }
        }
    }

    override fun getItemCount(): Int = genres.size
}