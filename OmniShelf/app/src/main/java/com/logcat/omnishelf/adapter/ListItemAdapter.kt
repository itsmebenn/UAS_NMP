package com.logcat.omnishelf.adapter

import android.content.Intent
import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.classes.CuratedList
import com.logcat.omnishelf.classes.Genre
import com.logcat.omnishelf.activity.ListDisplayActivity
import com.logcat.omnishelf.activity.ListDisplayWithAppbarActivity
import com.logcat.omnishelf.databinding.ListItemBinding

class ListItemAdapter(
    private val type: String,
    private val curatedLists: ArrayList<CuratedList> = ArrayList<CuratedList>(),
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
            val selectedCurList = curatedLists[position]
            holder.binding.txtTitle.text = selectedCurList.title
            holder.binding.cardViewMenu.setOnClickListener {
                val intent = Intent(it.context, ListDisplayWithAppbarActivity::class.java)
                intent.putExtra("displayType", "curatedList")
                intent.putExtra("curListId", selectedCurList.id)
                it.context.startActivity(intent)
            }
        } else if (type == "genre"){
            val title = genres[position].name
            holder.binding.txtTitle.setText(title)

            holder.binding.cardViewMenu.setOnClickListener {
                val intent = Intent(it.context, ListDisplayActivity::class.java)
                intent.putExtra("displayType", "genreItems")
                intent.putExtra("genreId", genres[position].id)
                intent.putExtra("genreName", genres[position].name)
                it.context.startActivity(intent)
            }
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