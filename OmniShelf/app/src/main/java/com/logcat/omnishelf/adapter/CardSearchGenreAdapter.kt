package com.logcat.omnishelf.adapter

import android.content.Intent
import android.graphics.ColorMatrix
import android.graphics.ColorMatrixColorFilter
import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.classes.Genre
import com.logcat.omnishelf.activity.ListDisplayActivity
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

        when (position){
            0 -> Picasso.get().load("http://70.153.25.84/omnishelf/assets/external/action.jpg").into(holder.binding.imgGenreBackground)
            1 -> Picasso.get().load("http://70.153.25.84/omnishelf/assets/external/adventure.jpeg").into(holder.binding.imgGenreBackground)
            2 -> Picasso.get().load("http://70.153.25.84/omnishelf/assets/banner/47_jumbo_banner.webp").into(holder.binding.imgGenreBackground)
            3 -> Picasso.get().load("http://70.153.25.84/omnishelf/assets/external/indie.jpg").into(holder.binding.imgGenreBackground)
        }

        val cm = ColorMatrix().apply {
            setSaturation(0.6f)
            val scale = 0.4f
            val brightnessMatrix = ColorMatrix().apply {
                setScale(scale, scale, scale, 1f)
            }
            postConcat(brightnessMatrix)
        }
        val cf = ColorMatrixColorFilter(cm)
        holder.binding.imgGenreBackground.colorFilter = cf

        holder.binding.cardGenre.setOnClickListener {
            val intent = Intent(it.context, ListDisplayActivity::class.java)
            intent.putExtra("displayType", "genreItems")
            intent.putExtra("genreId", genres[position].id)
            intent.putExtra("genreName", genres[position].name)
            it.context.startActivity(intent)
        }
    }

    override fun getItemCount(): Int {
        return genres.size
    }

    class  CardSearchGenreViewHolder(val binding: CardSearchGenreBinding): RecyclerView.ViewHolder(binding.root)
}