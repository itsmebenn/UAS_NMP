package com.logcat.omnishelf

import android.util.Log
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.fragment.app.FragmentManager
import androidx.recyclerview.widget.RecyclerView
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.CollectionAdapter.CollectionViewHolder
import com.logcat.omnishelf.databinding.CardFriendsUpdateBinding
import com.logcat.omnishelf.databinding.ItemCollectionRowBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject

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

        with (holder.binding) {
            val urlProfile = feed.user.avatar_url
            val builder = Picasso.Builder(holder.itemView.context)
            builder.listener { picasso, uri, exception -> exception.printStackTrace() }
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
                txtReview.visibility = View.GONE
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

                txtReview.visibility = View.VISIBLE
                txtReview.text = feed.review?.comment
            }
            val date = feed.created_at
            val dateSplit = date.split(" ")
            // ambil tanggal saja tanpa jam
            txtDate.text = dateSplit[0]
            val type = feed.media.type
            if (type != null) {
                val typeCapitalized = type.replaceFirstChar { it.titlecase() }
                txtType.text = typeCapitalized
            }
            val urlThumbnail = feed.media.poster_url
            Picasso.get().load(urlThumbnail).into(holder.binding.imgPoster)
            txtTitle.text = feed.media.title
            txtCreator.text = feed.media.creator

            // get media detail untuk mengambil status shelf
            var q = Volley.newRequestQueue(holder.itemView.context)
            var mediaId = feed.media.id
            var url = "http://70.153.25.84/omnishelf/get_media.php?id=$mediaId&show_extended=true&user_id=$userId"
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    Log.d("apiresult", "Userid = $userId")
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        val sType = object: TypeToken<List<MediaDetail>>() {}.type
                        val mediaDetail = Gson().fromJson(data.toString(), sType) as ArrayList<MediaDetail>
                        Log.d("apiresult", feeds.toString())

                        btnAddTo.text = when(mediaDetail[0].shelf_status) {
                            "wishlist" -> "In Wishlist"
                            "in_progress" -> "In Progress"
                            "finished" -> "Finished"
                            else -> "Add to shelf"
                        }

                        btnAddTo.setOnClickListener {
                            val detailFragment = StatusDialogFromSocialFragment.newInstance(userId, feed.media.id, mediaDetail[0].shelf_status.toString(), position)
                            detailFragment.show(fragmentManager, "dialog")
                        }

                        btnSaveToCollection.setOnClickListener {
                            val detailFragment = CollectionDialogFromSocialFragment.newInstance(
                                mediaDetail[0].collection_ids?: ArrayList<Int>(), userId, feed.media.id, position)
                            detailFragment.show(fragmentManager, "dialog")
                        }
                    }
                },
                {
                    Log.e("apiresult", it.message.toString())
                })
            q.add(stringRequest)
        }
    }

    override fun getItemCount() = feeds.size
}