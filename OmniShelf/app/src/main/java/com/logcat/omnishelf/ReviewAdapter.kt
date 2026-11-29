package com.logcat.omnishelf

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.databinding.CardReviewBinding
import com.squareup.picasso.Picasso

class ReviewAdapter(private val reviewItems: ArrayList<Review>) : RecyclerView.Adapter<ReviewAdapter.ReviewViewHolder>() {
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
            binding.txtReview.text = reviewItems[position].comment
            binding.ratingBar.rating = reviewItems[position].rating.toFloat()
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