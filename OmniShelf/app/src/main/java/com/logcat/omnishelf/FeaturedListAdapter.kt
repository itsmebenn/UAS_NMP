package com.logcat.omnishelf

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.databinding.FeaturedListItemBinding

class CuratedListAdapter(
    private val items: List<String>,
    private val onItemClick: (String) -> Unit
) : RecyclerView.Adapter<CuratedListAdapter.ListViewHolder>() {

    class ListViewHolder(val binding: FeaturedListItemBinding) :
        RecyclerView.ViewHolder(binding.root)

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): ListViewHolder {
        val binding = FeaturedListItemBinding.inflate(
            LayoutInflater.from(parent.context),
            parent,
            false
        )
        return ListViewHolder(binding)
    }

    override fun onBindViewHolder(holder: ListViewHolder, position: Int) {
        val title = items[position]
        holder.binding.editTextTitle.setText(title)
        holder.binding.editTextTitle.setOnClickListener {
            onItemClick(title)
        }
    }

    override fun getItemCount(): Int = items.size
}