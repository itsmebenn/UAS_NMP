package com.logcat.omnishelf

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.databinding.CardSearchGenreBinding
import com.squareup.picasso.Picasso

class CardSearchGenreAdapter(private var genres: ArrayList<Genre>) :
    RecyclerView.Adapter<CardSearchGenreAdapter.CardSearchGenreViewHolder>() {
    override fun onCreateViewHolder(
        parent: ViewGroup,
        viewType: Int
    ): CardSearchGenreViewHolder {
        val binding = CardSearchGenreBinding.inflate(LayoutInflater.from(parent.context), parent, false)
        return CardSearchGenreViewHolder(binding)
    }

    override fun onBindViewHolder(
        holder: CardSearchGenreViewHolder,
        position: Int
    ) {
        holder.binding.txtGenreName.text = genres[position].name
//        Picasso.get().load(genres[position])
    }

    override fun getItemCount(): Int {
        return genres.size
    }

    class  CardSearchGenreViewHolder(val binding: CardSearchGenreBinding): RecyclerView.ViewHolder(binding.root)
}