package com.logcat.omnishelf.adapter

import android.content.Intent
import android.view.LayoutInflater
import android.view.ViewGroup
import android.widget.ImageView
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.activity.MediaDetailActivity
import com.logcat.omnishelf.classes.MediaItem
import com.logcat.omnishelf.R
import com.logcat.omnishelf.databinding.CardSearchResultBinding
import com.squareup.picasso.Picasso

class SearchResultAdapter(private val mediaItems: ArrayList<MediaItem>): RecyclerView.Adapter<SearchResultAdapter.SearchResultViewHolder>() {
    override fun onCreateViewHolder(
        parent: ViewGroup,
        viewType: Int
    ): SearchResultViewHolder {
        val binding = CardSearchResultBinding.inflate(LayoutInflater.from(parent.context), parent, false)
        return SearchResultViewHolder(binding)
    }

    private fun renderStars(stars: List<ImageView>, rating: Double) {
        for (i in stars.indices) {
            val starNumber = i + 1
            when {
                rating >= starNumber -> {
                    stars[i].setImageResource(R.drawable.ic_star_filled)
                }
                rating >= starNumber - 0.5 -> {
                    stars[i].setImageResource(R.drawable.ic_star_empty)
                }
                else -> {
                    stars[i].setImageResource(R.drawable.ic_star_empty)
                }
            }
        }
    }

    override fun onBindViewHolder(
        holder: SearchResultViewHolder,
        position: Int
    ) {
        holder.binding.txtTitle.text = mediaItems[position].title
        holder.binding.txtCreator.text = mediaItems[position].creator

        val headerStars = listOf(
            holder.binding.smallStar1,
            holder.binding.smallStar2,
            holder.binding.smallStar3,
            holder.binding.smallStar4,
            holder.binding.smallStar5
        )
        renderStars(headerStars, mediaItems[position].avg_rating!!)

        holder.binding.txtDescription.text = mediaItems[position].description
        holder.binding.txtReviewScore.text = mediaItems[position].avg_rating.toString()
        holder.binding.txtReviewCount.text = "(" + mediaItems[position].rating_count.toString() + ")"

        Picasso.get().load(mediaItems[position].poster_url).into(holder.binding.imgPoster)
        holder.binding.txtType.text = when(mediaItems[position].type){
            "movie" -> "🎥 Movie"
            "game" -> "🎮 Game"
            "music" -> "🎵 Music"
            "book" -> "📘 Book"
            else -> ""
        }

        when(mediaItems[position].type){
            "movie" -> {
                holder.binding.cardViewType.setCardBackgroundColor(holder.binding.root.context.getColor(
                    R.color.badge_movie_bg))
                holder.binding.txtType.setTextColor(holder.binding.root.context.getColor(R.color.badge_movie_text))
            }
            "game" -> {
                holder.binding.cardViewType.setCardBackgroundColor(holder.binding.root.context.getColor(
                    R.color.badge_game_bg))
                holder.binding.txtType.setTextColor(holder.binding.root.context.getColor(R.color.badge_game_text))
            }
            "music" -> {
                holder.binding.cardViewType.setCardBackgroundColor(holder.binding.root.context.getColor(
                    R.color.badge_music_bg))
                holder.binding.txtType.setTextColor(holder.binding.root.context.getColor(R.color.badge_music_text))
            }
            "book" -> {
                holder.binding.cardViewType.setCardBackgroundColor(holder.binding.root.context.getColor(
                    R.color.badge_music_bg))
                holder.binding.txtType.setTextColor(holder.binding.root.context.getColor(R.color.badge_music_text))
            }
        }

        holder.binding.cardViewResult.setOnClickListener {
            val intent = Intent(it.context, MediaDetailActivity::class.java)
            intent.putExtra("media_id", mediaItems[position].id)
            it.context.startActivity(intent)
        }

        holder.binding.btnGo.setOnClickListener {
            val intent = Intent(it.context, MediaDetailActivity::class.java)
            intent.putExtra("media_id", mediaItems[position].id)
            it.context.startActivity(intent)
        }
    }

    override fun getItemCount(): Int {
        return mediaItems.size
    }

    class SearchResultViewHolder(val binding: CardSearchResultBinding) : RecyclerView.ViewHolder(binding.root)
}