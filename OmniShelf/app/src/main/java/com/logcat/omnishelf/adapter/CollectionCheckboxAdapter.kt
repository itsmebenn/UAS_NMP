package com.logcat.omnishelf.adapter

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.classes.Collection
import com.logcat.omnishelf.databinding.ItemCollectionCheckboxBinding

class CollectionCheckboxAdapter(private val collections: ArrayList<Collection>):
    RecyclerView.Adapter<CollectionCheckboxAdapter.CollectionViewHolder>() {

    class CollectionViewHolder(val binding: ItemCollectionCheckboxBinding) : RecyclerView.ViewHolder(binding.root)
    override fun onCreateViewHolder(
        parent: ViewGroup,
        viewType: Int
    ): CollectionViewHolder {
        val binding = ItemCollectionCheckboxBinding.inflate(
            LayoutInflater.from(parent.context),
            parent,
            false
        )
        return CollectionViewHolder(binding)
    }

    override fun onBindViewHolder(
        holder: CollectionViewHolder,
        position: Int
    ) {
        val item = collections[position]
        with(holder.binding.cbCollection) {
            // Reset listener dulu agar tidak memicu perubahan data saat view di-recycle
            setOnCheckedChangeListener(null)

            text = item.name
            isChecked = item.isSelected

            setOnCheckedChangeListener { _, isChecked ->
                item.isSelected = isChecked
            }
        }
    }

    override fun getItemCount(): Int {
        return collections.size
    }


}