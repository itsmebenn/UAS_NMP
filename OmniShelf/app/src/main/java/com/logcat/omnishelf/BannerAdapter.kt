package com.logcat.omnishelf

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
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
    }

    override fun getItemCount(): Int = banners.size
}