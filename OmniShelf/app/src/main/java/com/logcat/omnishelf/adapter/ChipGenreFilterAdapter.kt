package com.logcat.omnishelf.adapter

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.classes.Genre
import com.logcat.omnishelf.databinding.ChipGenreFilterBinding

class ChipGenreFilterAdapter(
    private val listGenre: ArrayList<Genre>,
    private val onItemClick: ((Genre) -> Unit)? = null
) : RecyclerView.Adapter<ChipGenreFilterAdapter.ChipGenreViewHolder>() {

    class ChipGenreViewHolder(val binding: ChipGenreFilterBinding) :
        RecyclerView.ViewHolder(binding.root)

    override fun onCreateViewHolder(
        parent: ViewGroup,
        viewType: Int
    ): ChipGenreViewHolder {
        val binding = ChipGenreFilterBinding.inflate(
            LayoutInflater.from(parent.context),
            parent,
            false
        )
        return ChipGenreViewHolder(binding)
    }

    override fun onBindViewHolder(
        holder: ChipGenreViewHolder,
        position: Int
    ) {
        val item = listGenre[position]

        with(holder.binding.checkBoxGenre) {
            setOnCheckedChangeListener(null)
            text = item.name
            isChecked = item.isSelected

            setOnCheckedChangeListener { _, isChecked ->
                item.isSelected = isChecked
                onItemClick?.invoke(item)
            }
        }
    }

    override fun getItemCount(): Int {
        return listGenre.size
    }
}