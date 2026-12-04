package com.logcat.omnishelf.adapter

import android.content.Intent
import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.activity.MediaDetailActivity
import com.logcat.omnishelf.classes.MediaItem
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
        holder.binding.txtMediaTitle.setText(mediaItems[position].title)
        // handle click
        holder.binding.linearLayoutMedia.setOnClickListener {
            val intent = Intent(it.context, MediaDetailActivity::class.java)
            intent.putExtra("media_id",mediaItem.id)
            it.context.startActivity(intent)
        }
    }

    override fun getItemCount(): Int {
        return mediaItems.size
    }

    class MediaViewHolder(val binding: CardMediaBinding) : RecyclerView.ViewHolder(binding.root)
}