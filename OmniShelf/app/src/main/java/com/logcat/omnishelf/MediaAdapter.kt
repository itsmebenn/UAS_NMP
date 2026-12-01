package com.logcat.omnishelf

import android.view.LayoutInflater
import android.view.ViewGroup
import android.widget.Toast
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.databinding.CardMediaBinding
import com.squareup.picasso.Picasso

class MediaAdapter(private val mediaItems: ArrayList<MediaItem>) : RecyclerView.Adapter<MediaAdapter.MediaViewHolder>() {
    override fun onCreateViewHolder(
        parent: ViewGroup,
        viewType: Int
    ): MediaViewHolder {
        val binding = CardMediaBinding.inflate(LayoutInflater.from(parent.context), parent, false)
        return MediaViewHolder(binding)
    }

    override fun onBindViewHolder(
        holder: MediaViewHolder,
        position: Int
    ) {
        val mediaItem = mediaItems[position]
        //load gambar dengan picasso
        Picasso.get()
            .load(mediaItem.poster_url)
            .into(holder.binding.imgPoster)
        // handle click
        holder.binding.imgPoster.setOnClickListener {
            Toast.makeText(holder.itemView.context, mediaItem.title, Toast.LENGTH_SHORT).show()
        }
    }

    override fun getItemCount(): Int {
        return mediaItems.size
    }

    class MediaViewHolder(val binding: CardMediaBinding) : RecyclerView.ViewHolder(binding.root)
}