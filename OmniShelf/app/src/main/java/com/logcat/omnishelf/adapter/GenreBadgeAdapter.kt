package com.logcat.omnishelf.adapter

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.classes.Genre
import com.logcat.omnishelf.databinding.CardGenreBinding

class GenreBadgeAdapter(private val listGenre: ArrayList<Genre>): RecyclerView.Adapter<GenreBadgeAdapter.GenreViewHolder>() {
    override fun onCreateViewHolder(
        parent: ViewGroup,
        viewType: Int
    ): GenreViewHolder {
        val binding = CardGenreBinding.inflate(LayoutInflater.from(parent.context),
                                               parent, false)
        return GenreViewHolder(binding)
    }

    override fun onBindViewHolder(
        holder: GenreViewHolder,
        position: Int
    ) {
        holder.binding.txtGenre.text = listGenre[position].name
    }

    override fun getItemCount(): Int {
        return listGenre.size
    }

    class GenreViewHolder(val binding: CardGenreBinding) : RecyclerView.ViewHolder(binding.root)
}