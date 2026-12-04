package com.logcat.omnishelf.adapter

import android.content.Intent
import android.util.Log
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.AdapterView
import android.widget.ArrayAdapter
import android.widget.TextView
import androidx.fragment.app.FragmentManager
import androidx.recyclerview.widget.RecyclerView
import com.google.android.material.button.MaterialButton
import com.logcat.omnishelf.classes.Collection
import com.logcat.omnishelf.activity.CollectionDetailActivity
import com.logcat.omnishelf.fragment.DeleteCollectionFragment
import com.logcat.omnishelf.fragment.EditCollectionFragment
import com.logcat.omnishelf.R
import com.logcat.omnishelf.databinding.ItemCollectionRowBinding
import com.squareup.picasso.Picasso

class CollectionAdapter(val collections: ArrayList<Collection>, private val fragmentManager: FragmentManager, private val otherUserId:Int = -1): RecyclerView.Adapter<CollectionAdapter.CollectionViewHolder>() {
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
        Log.d("DEBUG", collection.toString())

        with (holder.binding) {
            Log.d("kcil", otherUserId.toString())
            if (otherUserId != -1) {
                btnMore.visibility = View.GONE

            }

            var title = collection.name
            if (title == "wishlist") {
                txtCollectionTitle.text = "Wishlist"
            }
            else if (title == "in_progress") {
                txtCollectionTitle.text = "In Progress"
            }
            else if (title == "finished") {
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
//            val builder = Picasso.Builder(holder.itemView.context)
//            builder.listener { picasso, uri, exception -> exception.printStackTrace() }
            Picasso.get().load(url).into(holder.binding.imgThumbnail)

            // handle item click -> menuju halaman detail collection
            collectionConstraintLayout.setOnClickListener {
                val context = holder.itemView.context
                val intent = Intent(context, CollectionDetailActivity::class.java)
                var defaultCollectionByStatus = "-"
                if (collection.name == "wishlist" || collection.name == "in_progress" || collection.name == "finished") {
                    defaultCollectionByStatus = collection.name
                }
                intent.putExtra("collection_id", collection.id)
                intent.putExtra("status", defaultCollectionByStatus)
                intent.putExtra("other_user_id", otherUserId)
                context.startActivity(intent)
                //Toast.makeText(context, "TEST SUCCESS CLICK", Toast.LENGTH_SHORT).show()
            }

            // invisible spinner for more button
            // jika collection wishlist/in progress/finished, jangan tampilkan opsi Delete karena merupakan collection default (tidak bisa diedit)
            var moreOptions = arrayOf<String>()
            if (collection.name == "wishlist" || collection.name == "in_progress" || collection.name == "finished") {
                moreOptions = arrayOf("Modify :", "Edit")
            }
            else {
                moreOptions = arrayOf("Modify :", "Edit", "Delete")
            }
            val adapter = object: ArrayAdapter<String>(
                holder.itemView.context,
                android.R.layout.simple_spinner_dropdown_item,
                moreOptions
            ) {
                // menyembunyikan opsi index 0 spinner
                override fun getDropDownView(position: Int, convertView: View?, parent: ViewGroup): View {
                    if (position == 0) {
                        val hiddenView = TextView(context)
                        hiddenView.height = 0
                        hiddenView.visibility = View.GONE
                        return hiddenView
                    }
                    // Kirim null agar view tersembunyi di atas tidak ikut ter-recycle untuk Edit/Delete
                    return super.getDropDownView(position, null, parent)
                }
            }
            invisibleMoreSpinner.adapter = adapter

            btnMore.setOnClickListener {
                invisibleMoreSpinner.performClick()
            }

            holder.binding.invisibleMoreSpinner.onItemSelectedListener = object: AdapterView.OnItemSelectedListener {
                override fun onItemSelected(parent: AdapterView<*>?, view: View?,
                                            position: Int, id: Long) {
                    // EDIT
                    if (position == 1) {
                        var defaultCollectionByStatus = "-"
                        if (collection.name == "wishlist" || collection.name == "in_progress" || collection.name == "finished") {
                            defaultCollectionByStatus = collection.name
                        }
                        var editCollectionFragment = EditCollectionFragment.newInstance(collection.id, defaultCollectionByStatus)
                        editCollectionFragment.show(fragmentManager, "newCollection")

                        // kembalikan selection ke 0 agar ketika selanjutnya user tekan Edit/Delete lagi bisa ke-trigger kembali onItemSelectedListener nya
                        invisibleMoreSpinner.setSelection(0)
                    }
                    // DELETE
                    else if (position == 2) {
                        var deleteCollectionFragment = DeleteCollectionFragment.newInstance(collection.id)
                        deleteCollectionFragment.show(fragmentManager, "deleteCollection")

                        // kembalikan selection ke 0 agar ketika selanjutnya user tekan Edit/Delete lagi bisa ke-trigger kembali onItemSelectedListener nya
                        invisibleMoreSpinner.setSelection(0)
                    }
                }

                override fun onNothingSelected(parent: AdapterView<*>?) { }
            }
        }

    }

    override fun getItemCount() = collections.size
}