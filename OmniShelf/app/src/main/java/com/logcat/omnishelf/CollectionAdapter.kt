package com.logcat.omnishelf

import android.util.Log
import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.android.material.button.MaterialButton
import com.logcat.omnishelf.databinding.ItemCollectionRowBinding
import com.squareup.picasso.Picasso

class CollectionAdapter(val collections: ArrayList<Collection>): RecyclerView.Adapter<CollectionAdapter.CollectionViewHolder>() {
    class CollectionViewHolder(val binding: ItemCollectionRowBinding)
        :RecyclerView.ViewHolder(binding.root)

    override fun onCreateViewHolder(
        parent: ViewGroup,
        viewType: Int
    ): CollectionViewHolder {
        val binding = ItemCollectionRowBinding
            .inflate(LayoutInflater.from(parent.context),parent,false)
        return CollectionViewHolder(binding)
    }

    override fun onBindViewHolder(
        holder: CollectionViewHolder,
        position: Int
    ) {
        val collection = collections[position]
        with (holder.binding) {
            var title = collection.name
            if (title == "wishlist") {
                txtCollectionTitle.text = "Wishlist"
            }
            else if (title == "in_progress") {
                txtCollectionTitle.text = "In Progress"
            }
            else if (title == "finsihed") {
                txtCollectionTitle.text = "Finished"
            }
            else {
                txtCollectionTitle.text = title
            }
            txtItemNumber.text = collection.item_count.toString() + " items"
            var visibility = collection.visibility
            if (visibility == "private") {
                (badgeVisibility as MaterialButton).setIconResource(R.drawable.baseline_lock_24)
                badgeVisibility.text = "Private"
            }
            else {
                (badgeVisibility as MaterialButton).setIconResource(R.drawable.baseline_public_24)
                badgeVisibility.text = "Public"
            }

            val url = collection.poster_url
            val builder = Picasso.Builder(holder.itemView.context)
            builder.listener { picasso, uri, exception -> exception.printStackTrace() }
            Picasso.get().load(url).into(holder.binding.imgThumbnail)
        }
    }

    override fun getItemCount() = collections.size
}