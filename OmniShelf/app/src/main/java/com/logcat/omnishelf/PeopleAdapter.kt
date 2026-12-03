package com.logcat.omnishelf

import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.fragment.app.FragmentManager
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.FeedAdapter.FeedViewHolder
import com.logcat.omnishelf.databinding.CardFriendsUpdateBinding
import com.logcat.omnishelf.databinding.CardProfileBinding
import com.squareup.picasso.Picasso

class PeopleAdapter(val people: ArrayList<UserProfile>): RecyclerView.Adapter<PeopleAdapter.PeopleViewHolder>() {

    class PeopleViewHolder(val binding: CardProfileBinding)
        :RecyclerView.ViewHolder(binding.root)

    override fun onCreateViewHolder(
        parent: ViewGroup,
        viewType: Int
    ): PeopleViewHolder {
        val binding = CardProfileBinding
            .inflate(LayoutInflater.from(parent.context),parent,false)
        return PeopleViewHolder(binding)
    }

    override fun onBindViewHolder(
        holder: PeopleViewHolder,
        position: Int
    ) {
        val user = people[position]
        with (holder.binding) {
            val urlProfile = user.avatar_url
            val builder = Picasso.Builder(holder.itemView.context)
            builder.listener { picasso, uri, exception -> exception.printStackTrace() }
            Picasso.get().load(urlProfile).into(holder.binding.imgProfile)

            txtUsername.text = user.username
            txtName.text = user.name
        }
    }

    override fun getItemCount() = people.size

}