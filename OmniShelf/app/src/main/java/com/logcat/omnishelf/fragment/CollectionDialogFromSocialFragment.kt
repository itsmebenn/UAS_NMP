package com.logcat.omnishelf.fragment

import android.graphics.Color
import android.os.Bundle
import android.util.Log
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Toast
import androidx.core.graphics.drawable.toDrawable
import androidx.fragment.app.DialogFragment
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.adapter.CollectionCheckboxAdapter
import com.logcat.omnishelf.classes.Collection
import com.logcat.omnishelf.databinding.FragmentCollectionDialogBinding
import org.json.JSONObject

private var ARG_COL = "arraycollections"

class CollectionDialogFromSocialFragment : DialogFragment() {
    private lateinit var binding: FragmentCollectionDialogBinding
    private var currentCollectionsIds: ArrayList<Int> = ArrayList()

    // Daftar semua koleksi yang didapat dari Volley
    private var collections: ArrayList<Collection> = ArrayList()

    private var userId: Int = 0
    private var mediaId: Int = 0
    private var recPosition: Int = 0

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {
            currentCollectionsIds = it.getIntegerArrayList( ARG_COL) ?: ArrayList<Int>()
            userId = it.getInt("user_id")
            mediaId = it.getInt("media_id")
            recPosition = it.getInt("rec_view_position")
        }
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        // Inflate the layout for this fragment
        binding = FragmentCollectionDialogBinding.inflate(inflater, container, false)
        dialog?.window?.setBackgroundDrawable(Color.TRANSPARENT.toDrawable())
        return binding.root
    }

    public fun fetchData(){
        // get all collection milik user
        val q = Volley.newRequestQueue(requireContext())
        var url = "http://70.153.25.84/omnishelf/get_collection.php"
        val stringRequest = object : StringRequest(
            Method.POST, url,
            Response.Listener<String> {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    binding.recCollections.visibility = View.VISIBLE
                    binding.btnSaveCollection.visibility = View.VISIBLE
                    binding.txtNoCollection.visibility = View.GONE

                    val data= obj.getJSONArray("data")

                    val sType = object : TypeToken<ArrayList<Collection>>() {}.type
                    collections = Gson().fromJson(data.toString(), sType) as ArrayList<Collection>

                    for (col in collections) {
                        col.isSelected = currentCollectionsIds.contains(col.id)
                    }

                    binding.recCollections.apply {
                        layoutManager = LinearLayoutManager(requireContext())
                        adapter = CollectionCheckboxAdapter(collections)
                    }

                } else {
                    Log.d("apiresult", "failed")
                    // kosong

                }
            },
            Response.ErrorListener {
                Log.d("apiresult", it.message.toString())
                Toast.makeText(context, "Error: ${it.message}", Toast.LENGTH_SHORT).show()
            }
        ){
            override fun getParams() = hashMapOf(
                "id_user" to userId.toString(),
                "viewer_id" to userId.toString(),
                "show_extended" to "false"
            )
        }
        q.add(stringRequest)
    }
    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val width = (resources.displayMetrics.widthPixels * 0.90).toInt()
        dialog?.window?.setLayout(width, ViewGroup.LayoutParams.WRAP_CONTENT)

        binding.recCollections.visibility = View.GONE
        binding.btnSaveCollection.visibility = View.GONE

        // Buat salinan daftar agar jika user klik Cancel, data asli belum berubah
        val tempList: ArrayList<Int> = ArrayList()

        for (i in currentCollectionsIds) {
            tempList.add(i)
        }

        fetchData()

        binding.btnNewCollection.setOnClickListener {
            val detailFragment = NewCollectionDialogFromSocialFragment.newInstance()
            detailFragment.show(childFragmentManager, "dialog")
        }

        binding.btnCancel.setOnClickListener {
            dismiss()
        }

        binding.btnSaveCollection.setOnClickListener {
            // Ambil hanya item yang dicentang (atau kirim seluruh tempList jika perlu tahu mana yang di-uncheck)
            var kirimSelection = ""
            val selectedIds = ArrayList(
                collections.filter { it.isSelected }.map { it.id }
            )
            for (i in selectedIds.indices) {
                kirimSelection += selectedIds[i]
                if (i < selectedIds.size - 1) {
                    kirimSelection += ","
                }
            }
            Log.d("save", kirimSelection)

            val q = Volley.newRequestQueue(requireContext())
            var url = "http://70.153.25.84/omnishelf/update_collection_item.php"
            val stringRequest = object : StringRequest(
                Method.POST, url,
                Response.Listener<String> {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONObject("data")
                        Toast.makeText(context, "Collection updated", Toast.LENGTH_SHORT).show()
                        var collectionIds = data.getJSONArray("collection_ids")
                        var arrListCollectionIds = ArrayList<Int>()
                        for (i in 0 until collectionIds.length()) {
                            arrListCollectionIds.add(collectionIds[i].toString().toInt())
                        }
                        when (val parent = parentFragment) {
                            is CommunityFragment -> parent.refreshIndividualItemForCollection(recPosition, arrListCollectionIds)
//                            is UserReviewFragment -> parent.refreshIndividualItem(recPosition)
                        }
                        dismiss()

                    } else {
                        Log.d("apiresult", "failed")
                        Toast.makeText(context, "Failed to update collection", Toast.LENGTH_SHORT).show()
                    }
                },
                Response.ErrorListener {
                    Log.d("apiresult", it.message.toString())
                    Toast.makeText(context, "Error: ${it.message}", Toast.LENGTH_SHORT).show()
                }
            ){
                override fun getParams() = hashMapOf(
                    "id_user" to userId.toString(),
                    "media_id" to mediaId.toString(),
                    "collection_id" to kirimSelection
                )
            }
            q.add(stringRequest)
        }
    }

    companion object {
        @JvmStatic
        fun newInstance(col: ArrayList<Int>, userId: Int, mediaId: Int, recPosition: Int) =
            CollectionDialogFromSocialFragment().apply {
                arguments = Bundle().apply {
                    putIntegerArrayList(ARG_COL, col) ?: ArrayList<Int>()
                    putInt("user_id", userId)
                    putInt("media_id", mediaId)
                    putInt("rec_view_position", recPosition)
                }
            }
    }
}