package com.logcat.omnishelf

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.databinding.ListItemBinding

class ListItemAdapter(
    private val type: String,
    private val curatedLists: ArrayList<String> = ArrayList<String>(),
    private val genres: ArrayList<Genre> = ArrayList<Genre>()

    ) : RecyclerView.Adapter<ListItemAdapter.ListViewHolder>() {

    class ListViewHolder(val binding: ListItemBinding) :
        RecyclerView.ViewHolder(binding.root)

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): ListViewHolder {
        val binding = ListItemBinding.inflate(
            LayoutInflater.from(parent.context),
            parent,
            false
        )
        return ListViewHolder(binding)
    }

    override fun onBindViewHolder(holder: ListViewHolder, position: Int) {
        if (type == "curatedList"){
            val title = curatedLists[position]
            holder.binding.txtTitle.setText(title)
            holder.binding.txtTitle.setOnClickListener {

            }
        } else if (type == "genre"){
            val title = genres[position].name
            holder.binding.txtTitle.setText(title)
        }
    }

    override fun getItemCount(): Int {
        return when (type) {
            "curatedList" -> curatedLists.size
            "genre" -> genres.size
            else -> 0
        }
    }
}