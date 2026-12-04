package com.logcat.omnishelf.adapter

import android.content.Intent
import android.util.Log
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.fragment.app.FragmentManager
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.fragment.CollectionDialogFromSocialFragment
import com.logcat.omnishelf.classes.Feed
import com.logcat.omnishelf.activity.MediaDetailActivity
import com.logcat.omnishelf.activity.OthersProfileActivity
import com.logcat.omnishelf.R
import com.logcat.omnishelf.fragment.StatusDialogFromSocialFragment
import com.logcat.omnishelf.databinding.CardFriendsUpdateBinding
import com.squareup.picasso.Picasso

class FeedAdapter(val feeds: ArrayList<Feed>, val userId: Int, val fragmentManager: FragmentManager): RecyclerView.Adapter<FeedAdapter.FeedViewHolder>() {
    class FeedViewHolder(val binding: CardFriendsUpdateBinding)
        :RecyclerView.ViewHolder(binding.root)

    override fun onCreateViewHolder(
        parent: ViewGroup,
        viewType: Int
    ): FeedViewHolder {
        val binding = CardFriendsUpdateBinding
            .inflate(LayoutInflater.from(parent.context),parent,false)
        return FeedViewHolder(binding)
    }

    override fun onBindViewHolder(
        holder: FeedViewHolder,
        position: Int
    ) {
        val feed = feeds[position]

        Log.d("DEBUG_REV", "Bind posisi: $position | url: ${feed.user.avatar_url}")

        with (holder.binding) {
            val urlProfile = feed.user.avatar_url
//            val builder = Picasso.Builder(holder.itemView.context)
//            builder.listener { picasso, uri, exception -> exception.printStackTrace() }
            Picasso.get().load(urlProfile).into(holder.binding.imgProfile)

            var activityText = feed.user.name
            if (feed.action_type == "wishlist") {
                activityText += " added to Wishlist"
            }
            else if (feed.action_type == "in_progress") {
                activityText += " is currently enjoying"
            }
            else if (feed.action_type == "finished") {
                activityText += " just finished"
            }
            else if (feed.action_type == "review") {
                activityText += " wrote a review"
            }
            txtName.text = activityText

            if (feed.action_type != "review") {
                txtRated.visibility = View.GONE
                ratingLayout.visibility = View.GONE
                line.visibility = View.GONE
                txtReviewEllipsized.visibility = View.GONE
                txtReviewNormal.visibility = View.GONE
            }
            else {
                txtRated.visibility = View.VISIBLE
                ratingLayout.visibility = View.VISIBLE
                line.visibility = View.VISIBLE

                val rating = feed.review?.rating.toString()
                txtReviewScore.text = rating
                for (i in 1..5) {
                    val star = when (i) {
                        1 -> holder.binding.smallStar1
                        2 -> holder.binding.smallStar2
                        3 -> holder.binding.smallStar3
                        4 -> holder.binding.smallStar4
                        5 -> holder.binding.smallStar5
                        else -> null
                    }
                    if (i <= rating.toDouble()) {
                        star?.setImageResource(R.drawable.ic_star_filled)
                    }
                    else {
                        star?.setImageResource(R.drawable.ic_star_empty)
                    }
                }

                if (!feed.review?.comment.isNullOrBlank()) {
                    // default tampilkan txtReview yang dipotong hanya 3 baris
                    txtReviewEllipsized.visibility = View.VISIBLE
                    txtReviewNormal.visibility = View.GONE
                    txtReviewEllipsized.text = feed.review?.comment
                    txtReviewNormal.text = feed.review?.comment
                }
                else {
                    txtReviewEllipsized.visibility = View.GONE
                    txtReviewNormal.visibility = View.GONE
                }
            }
            val date = feed.created_at
            val dateSplit = date.split(" ")
            // ambil tanggal saja tanpa jam
            txtDate.text = dateSplit[0]

            val context = holder.itemView.context
            when (feed.media.type) {
                "movie" -> {
                    txtType.text = "🎥 Movie"
                    cardViewType.setCardBackgroundColor(context.getColor(R.color.badge_movie_bg))
                    txtType.setTextColor(context.getColor(R.color.badge_movie_text))
                }
                "game" -> {
                    txtType.text = "🎮 Game"
                    cardViewType.setCardBackgroundColor(context.getColor(R.color.badge_game_bg))
                    txtType.setTextColor(context.getColor(R.color.badge_game_text))
                }
                "music" -> {
                    txtType.text = "🎵 Music"
                    cardViewType.setCardBackgroundColor(context.getColor(R.color.badge_music_bg))
                    txtType.setTextColor(context.getColor(R.color.badge_music_text))
                }
                "book" -> {
                    txtType.text = "📘 Book"
                    cardViewType.setCardBackgroundColor(context.getColor(R.color.badge_book_bg))
                    txtType.setTextColor(context.getColor(R.color.badge_book_text))
                }
            }

            val urlThumbnail = feed.media.poster_url
            Picasso.get().load(urlThumbnail).into(holder.binding.imgPoster)
            txtTitle.text = feed.media.title
            txtCreator.text = feed.media.creator

            btnAddTo.text = when(feed.my_shelf_status) {
                "wishlist" -> "In Wishlist"
                "in_progress" -> "In Progress"
                "finished" -> "Finished"
                else -> "Add to shelf"
            }

            btnAddTo.setOnClickListener {
                val detailFragment = StatusDialogFromSocialFragment.newInstance(userId, feed.media.id, feed.my_shelf_status.toString(), position)
                detailFragment.show(fragmentManager, "dialog")
            }

            btnSaveToCollection.setOnClickListener {
                val detailFragment = CollectionDialogFromSocialFragment.newInstance(
                    feed.my_collection_id?: ArrayList<Int>(), userId, feed.media.id, position)
                detailFragment.show(fragmentManager, "dialog")
            }

            txtReviewEllipsized.setOnClickListener {
                // cek apakah review itu panjang dan mengalami ellipsis (...) dgn membandingkan text yang tampil di layout dgn text aslinya
                val layoutText = txtReviewEllipsized.layout?.text?.toString()
                if (layoutText != null && layoutText != txtReviewEllipsized.text.toString()) {
                    txtReviewEllipsized.visibility = View.GONE
                    txtReviewNormal.visibility = View.VISIBLE
                }
            }

            txtReviewNormal.setOnClickListener {
                txtReviewNormal.visibility = View.GONE
                txtReviewEllipsized.visibility = View.VISIBLE
            }

            constraintLayoutMedia.setOnClickListener {
                val intent = Intent(holder.itemView.context, MediaDetailActivity::class.java)
                intent.putExtra("media_id", feed.media.id)
                holder.itemView.context.startActivity(intent)
            }

            linearLayoutProfile.setOnClickListener {
                val context = holder.itemView.context
                val intent = Intent(context, OthersProfileActivity::class.java)
                intent.putExtra("profile_id", feed.user.id)
                intent.putExtra("username", feed.user.username)
                context.startActivity(intent)
            }
        }
    }

    override fun getItemCount() = feeds.size
}