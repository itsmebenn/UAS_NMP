package com.logcat.omnishelf.adapter

import android.content.Intent
import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.activity.MediaDetailActivity
import com.logcat.omnishelf.databinding.ItemBannerBinding
import com.squareup.picasso.Picasso

class BannerAdapter(private val banners: List<String>) :
    RecyclerView.Adapter<BannerAdapter.BannerViewHolder>() {

    class BannerViewHolder(val binding: ItemBannerBinding) :
        RecyclerView.ViewHolder(binding.root)

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): BannerViewHolder {
        val binding = ItemBannerBinding.inflate(
            LayoutInflater.from(parent.context), parent, false
        )
        return BannerViewHolder(binding)
    }

    override fun onBindViewHolder(holder: BannerViewHolder, position: Int) {
        Picasso.get()
            .load(banners[position])
            .into(holder.binding.imgBanner)
        holder.binding.imgBanner.setOnClickListener {
            var media_id = 0

            if (position == 0){
                media_id = 99
            } else if (position == 1) {
                media_id = 134
            } else if (position == 2){
                media_id = 41
            }
            val intent = Intent(it.context, MediaDetailActivity::class.java)
            intent.putExtra("media_id",media_id)
            it.context.startActivity(intent)
        }
    }

    override fun getItemCount(): Int = banners.size
}