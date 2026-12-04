package com.logcat.omnishelf.adapter

import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.ImageView
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.R
import com.logcat.omnishelf.classes.Review
import com.logcat.omnishelf.databinding.CardReviewBinding
import com.squareup.picasso.Picasso

class ReviewAdapter(private val reviewItems: ArrayList<Review>) : RecyclerView.Adapter<ReviewAdapter.ReviewViewHolder>() {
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
        val binding = CardReviewBinding.inflate(LayoutInflater.from(parent.context), parent, false)
        return ReviewViewHolder(binding)
    }

    override fun onBindViewHolder(
        holder: ReviewViewHolder,
        position: Int
    ) {
        // Load segala macam data
        with(holder){
            binding.txtName.text = reviewItems[position].user_name
            binding.txtDate.text = reviewItems[position].updated_at
            val comment = reviewItems[position].comment
            if (!comment.isNullOrBlank() && comment != "null") {
                binding.txtReview.visibility = View.VISIBLE
                binding.txtReview.text = comment
            } else {
                binding.txtReview.visibility = View.GONE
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
            Picasso.get().load(reviewItems[position].avatar_url).into(binding.imgProfile)
        }

    }

    override fun getItemCount(): Int {
        return reviewItems.size
    }

    class ReviewViewHolder(val binding: CardReviewBinding) : RecyclerView.ViewHolder(binding.root)
}