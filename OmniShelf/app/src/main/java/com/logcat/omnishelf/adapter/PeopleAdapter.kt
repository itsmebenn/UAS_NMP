package com.logcat.omnishelf.adapter

import android.content.Intent
import android.view.LayoutInflater
import android.view.ViewGroup
import androidx.recyclerview.widget.RecyclerView
import com.logcat.omnishelf.activity.OthersProfileActivity
import com.logcat.omnishelf.classes.UserProfile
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

            if (!urlProfile.isNullOrBlank()) {
                Picasso.get().load(urlProfile).into(holder.binding.imgProfile)
            }

//            val builder = Picasso.Builder(holder.itemView.context)
//            builder.listener { picasso, uri, exception -> exception.printStackTrace() }
//            builder.build().load(urlProfile).into(holder.binding.imgProfile)

            txtUsername.text = user.username
            txtName.text = user.name

            constraintLayoutProfile.setOnClickListener {
                val context = holder.itemView.context
                val intent = Intent(context, OthersProfileActivity::class.java)
                intent.putExtra("profile_id", user.id)
                intent.putExtra("username", user.username)
                context.startActivity(intent)
            }
        }
    }

    override fun getItemCount() = people.size

}