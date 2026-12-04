package com.logcat.omnishelf.adapter

import android.content.Intent
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.ImageView
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.activity.MediaDetailActivity
import com.logcat.omnishelf.R
import com.logcat.omnishelf.classes.Review
import com.logcat.omnishelf.databinding.CardReviewForProfileBinding
import com.squareup.picasso.Picasso

class CardReviewForProfileAdapter(private val reviewItems: ArrayList<Review>) :
    RecyclerView.Adapter<CardReviewForProfileAdapter.ReviewViewHolder>() {
    class ReviewViewHolder(val binding: CardReviewForProfileBinding) : RecyclerView.ViewHolder(binding.root)
    // Menangani Rating Start

    private fun renderStars(stars: List<ImageView>, rating: Double) {
        for (i in stars.indices) {
            val starNumber = i + 1
            when {
                rating >= starNumber -> {
                    stars[i].setImageResource(R.drawable.ic_star_filled)
                }
                rating >= starNumber - 0.5 -> {
                    // Jika tidak pakai ikon setengah bintang, ganti saja dengan ic_star_empty
                    stars[i].setImageResource(R.drawable.ic_star_empty)
                }
                else -> {
                    stars[i].setImageResource(R.drawable.ic_star_empty)
                }
            }
        }
    }
    // Menangani Rating End

    override fun onCreateViewHolder(
        parent: ViewGroup,
        viewType: Int
    ): ReviewViewHolder {
        val binding = CardReviewForProfileBinding.inflate(LayoutInflater.from(parent.context), parent, false)
        return ReviewViewHolder(binding)
    }

    override fun onBindViewHolder(
        holder: ReviewViewHolder,
        position: Int
    ) {
        // Load segala macam data
        with(holder){
            binding.txtTitle.text = reviewItems[position].media_title
            binding.txtDate.text = reviewItems[position].updated_at
            val context = holder.itemView.context
            when (reviewItems[position].media_type) {
                "movie" -> {
                    binding.txtType.text = "🎥 Movie"
                    binding.cardViewType.setCardBackgroundColor(context.getColor(R.color.badge_movie_bg))
                    binding.txtType.setTextColor(context.getColor(R.color.badge_movie_text))
                }
                "game" -> {
                    binding.txtType.text = "🎮 Game"
                    binding.cardViewType.setCardBackgroundColor(context.getColor(R.color.badge_game_bg))
                    binding.txtType.setTextColor(context.getColor(R.color.badge_game_text))
                }
                "music" -> {
                    binding.txtType.text = "🎵 Music"
                    binding.cardViewType.setCardBackgroundColor(context.getColor(R.color.badge_music_bg))
                    binding.txtType.setTextColor(context.getColor(R.color.badge_music_text))
                }
                "book" -> {
                    binding.txtType.text = "📘 Book"
                    binding.cardViewType.setCardBackgroundColor(context.getColor(R.color.badge_book_bg))
                    binding.txtType.setTextColor(context.getColor(R.color.badge_book_text))
                }
            }
            binding.txtCreator.text = reviewItems[position].media_creator

            val comment = reviewItems[position].comment
            if (!comment.isNullOrBlank() && comment != "null") {
                binding.txtReviewEllipsized.visibility = View.VISIBLE
                binding.txtReviewEllipsized.text = comment
            } else {
                binding.txtReviewEllipsized.visibility = View.GONE
            }
            val headerStars = listOf(
                binding.smallStar1,
                binding.smallStar2,
                binding.smallStar3,
                binding.smallStar4,
                binding.smallStar5
            )
            renderStars(headerStars, reviewItems[position].rating.toDouble())
            binding.txtReviewScore.text = reviewItems[position].rating.toString()
            //load image
            Picasso.get().load(reviewItems[position].media_poster_url).into(binding.imgPoster)
            binding.cardViewReview.setOnClickListener {
                val intent = Intent(holder.itemView.context, MediaDetailActivity::class.java)
                intent.putExtra("media_id", reviewItems[position].id_media)
                holder.itemView.context.startActivity(intent)
            }
        }

    }

    override fun getItemCount(): Int {
        return reviewItems.size
    }
}