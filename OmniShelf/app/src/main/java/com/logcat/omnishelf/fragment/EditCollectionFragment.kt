package com.logcat.omnishelf.fragment

import android.content.Context
import android.content.SharedPreferences
import android.graphics.Color
import android.os.Bundle
import android.util.Log
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.Toast
import androidx.core.graphics.drawable.toDrawable
import androidx.core.widget.doAfterTextChanged
import androidx.fragment.app.DialogFragment
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.activity.CollectionDetailActivity
import com.logcat.omnishelf.classes.Collection
import com.logcat.omnishelf.classes.Shelf
import com.logcat.omnishelf.databinding.FragmentNewCollectionBinding
import org.json.JSONObject

private val COL_ID = "collection_id"
private val STATUS = "shelf_status"

/**
 * A simple [Fragment] subclass.
 * Use the [EditCollectionFragment.newInstance] factory method to
 * create an instance of this fragment.
 */
class EditCollectionFragment : DialogFragment() {
    private lateinit var binding: FragmentNewCollectionBinding
    private var userId: Int = -1
    private var collectionId: Int = -1
    private var status: String = ""
    private var collection = ArrayList<Collection>()
    private var shelf = ArrayList<Shelf>()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {
            collectionId = it.getInt(COL_ID)
            status = it.getString(STATUS, "")
        }

        // ambil id user yang login saat ini
        val context = requireContext()
        val sharedFile = context.packageName
        val shared: SharedPreferences =
            context.getSharedPreferences(sharedFile, Context.MODE_PRIVATE)
        userId = shared.getInt("idUserLogin", -1)
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        binding = FragmentNewCollectionBinding.inflate(inflater, container, false)
        dialog?.window?.setBackgroundDrawable(Color.TRANSPARENT.toDrawable())
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        dialog?.window?.setLayout(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT)

        // ganti judul page
        binding.txtPageHeader.text = "Edit Collection"

        // Default collection berdasarkan status -> hanya bisa edit visibility (public/private)
        if (status == "wishlist" || status == "in_progress" || status == "finished") {
            binding.tilName.visibility = View.GONE
            binding.txtPageTitleDescription.visibility = View.GONE
            binding.tilDescription.visibility = View.GONE

            // isi data saat ini
            var q = Volley.newRequestQueue(activity)
            var url = "http://70.153.25.84/omnishelf/get_shelf.php?user_id=$userId&viewer_id=$userId&status=$status"
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        val sType = object: TypeToken<List<Shelf>>() {}.type
                        val shelf = Gson().fromJson(data.toString(), sType) as ArrayList<Shelf>

                        if (shelf[0].visibility == "private") {
                            binding.rdoPrivate.isChecked = true
                            binding.rdoPublic.isChecked = false
                        }
                        else if (shelf[0].visibility == "public") {
                            binding.rdoPublic.isChecked = true
                            binding.rdoPrivate.isChecked = false
                        }

                        Log.d("apiresult", shelf.toString())
                    }
                },
                {
                    Log.e("apiresult", it.message.toString())
                })
            q.add(stringRequest)

            // handle button save
            binding.btnSave.setOnClickListener {
                var visibility = ""
                if (binding.rdoPublic.isChecked) {
                    visibility = "public"
                }
                else if (binding.rdoPrivate.isChecked) {
                    visibility = "private"
                }

                val q = Volley.newRequestQueue(activity)
                val url = "http://70.153.25.84/omnishelf/update_shelf_visibility.php"
                val stringRequest = object: StringRequest(
                    Method.POST, url,
                    {
                        Log.d("apiresult", it)
                        val obj = JSONObject(it)
                        if (obj.getString("status") == "SUCCESS") {
                            if (parentFragment is ShelfFragment) {
                                (parentFragment as ShelfFragment).loadCollections()
                            }
                            val hostActivity = activity
                            if (hostActivity is CollectionDetailActivity) {
                                hostActivity.loadCompleteCollectionDetail()
                            }
                            dismiss()
                        }
                        else if (obj.getString("status") == "ERROR") {
                            Toast.makeText(activity, "Couldn't edit collection. Please try again.", Toast.LENGTH_SHORT).show()
                        }
                    },
                    { it.printStackTrace() }
                ){
                    override fun getParams() = hashMapOf(
                        "user_id" to userId.toString(),
                        "status" to status,
                        "visibility" to visibility
                    )
                }
                q.add(stringRequest)
            }
        }
        // Collection biasa
        else if (status == "-") {
            // isi data saat ini
            var q = Volley.newRequestQueue(activity)
            var url = "http://70.153.25.84/omnishelf/get_collection.php?id=$collectionId&user_id=$userId&viewer_id=$userId&show_extended=true"
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        val sType = object: TypeToken<List<Collection>>() {}.type
                        val collection = Gson().fromJson(data.toString(), sType) as ArrayList<Collection>

                        binding.editTextCollectionName.setText(collection[0].name)
                        if (collection[0].visibility == "private") {
                            binding.rdoPrivate.isChecked = true
                            binding.rdoPublic.isChecked = false
                        }
                        else if (collection[0].visibility == "public") {
                            binding.rdoPublic.isChecked = true
                            binding.rdoPrivate.isChecked = false
                        }
                        binding.editTextCollectionDescription.setText(collection[0].description)

                        Log.d("apiresult", collection.toString())
                    }
                },
                {
                    Log.e("apiresult", it.message.toString())
                })
            q.add(stringRequest)

            // handle button save
            binding.btnSave.setOnClickListener {
                // simpan data jika tdk ada error
                if (binding.tilName.error == null) {
                    val name = binding.editTextCollectionName.text.toString()

                    // Jika description tidak diisi, akan disimpan sebagai string kosong
                    var description = ""
                    if (!binding.editTextCollectionDescription.text.isNullOrBlank()) {
                        description = binding.editTextCollectionDescription.text.toString()
                    }

                    var visibility = ""
                    if (binding.rdoPublic.isChecked) {
                        visibility = "public"
                    }
                    else if (binding.rdoPrivate.isChecked) {
                        visibility = "private"
                    }

                    val q = Volley.newRequestQueue(activity)
                    val url = "http://70.153.25.84/omnishelf/update_collection.php"
                    val stringRequest = object: StringRequest(
                        Method.POST, url,
                        {
                            Log.d("apiresult", it)
                            val obj = JSONObject(it)
                            if (obj.getString("status") == "SUCCESS") {
                                if (parentFragment is ShelfFragment) {
                                    (parentFragment as ShelfFragment).loadCollections()
                                } else if (parentFragment is UserCollectionFragment){
                                    (parentFragment as UserCollectionFragment).loadCollections()
                                }
                                val hostActivity = activity
                                if (hostActivity is CollectionDetailActivity) {
                                    hostActivity.loadCompleteCollectionDetail()
                                }
                                dismiss()
                            }
                            else if (obj.getString("status") == "ERROR") {
                                Toast.makeText(activity, "Couldn't edit collection. Please try again.", Toast.LENGTH_SHORT).show()
                            }
                        },
                        { it.printStackTrace() }
                    ){
                        override fun getParams() = hashMapOf(
                            "id" to collectionId.toString(),
                            "user_id" to userId.toString(),
                            "name" to name,
                            "description" to description,
                            "visibility" to visibility
                        )
                    }
                    q.add(stringRequest)
                }
            }
        }

        binding.editTextCollectionName.setOnFocusChangeListener { _, hasFocus ->
            if (!hasFocus) {
                val nama = binding.editTextCollectionName.text.toString().trim()
                if (nama.isEmpty()) {
                    binding.tilName.error = "Collection name is required"
                } else {
                    binding.tilName.error = null
                }
            }
        }

        binding.editTextCollectionName.doAfterTextChanged { text ->
            if (text != null && text.toString().isNotBlank()) {
                binding.tilName.error = null
            }
        }

        // handle button cancel
        binding.btnCancel.setOnClickListener {
            dismiss()
        }
    }

    companion object {
        @JvmStatic
        // status menyimpan informasi apakah koleksi merupakan koleksi default berdasarkan status (wishlist, in_progress, finished). "-" jika koleksi biasa.
        fun newInstance(colId: Int, status: String) =
            EditCollectionFragment().apply {
                arguments = Bundle().apply {
                    putInt(COL_ID, colId)
                    putString(STATUS, status)
                }
            }
    }
}