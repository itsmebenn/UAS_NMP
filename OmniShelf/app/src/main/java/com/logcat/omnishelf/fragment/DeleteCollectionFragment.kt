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
import androidx.fragment.app.DialogFragment
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.activity.CollectionDetailActivity
import com.logcat.omnishelf.databinding.FragmentDeleteCollectionBinding
import org.json.JSONObject

// TODO: Rename parameter arguments, choose names that match
// the fragment initialization parameters, e.g. ARG_ITEM_NUMBER
private val COL_ID = "collection_id"

/**
 * A simple [Fragment] subclass.
 * Use the [DeleteCollectionFragment.newInstance] factory method to
 * create an instance of this fragment.
 */
class DeleteCollectionFragment : DialogFragment() {
    private lateinit var binding: FragmentDeleteCollectionBinding
    private var userId: Int = -1
    private var collectionId: Int = -1

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {
            collectionId = it.getInt(COL_ID)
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
        binding = FragmentDeleteCollectionBinding.inflate(inflater, container, false)
        dialog?.window?.setBackgroundDrawable(Color.TRANSPARENT.toDrawable())
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        dialog?.window?.setLayout(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT)

        // handle button save
        binding.btnDelete.setOnClickListener {
            val q = Volley.newRequestQueue(activity)
            val url = "http://70.153.25.84/omnishelf/delete_collection.php"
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
                            hostActivity.finish()
                        }
                        dismiss()
                    }
                    else if (obj.getString("status") == "ERROR") {
                        Toast.makeText(activity, "Couldn't delete collection. Please try again.", Toast.LENGTH_SHORT).show()
                    }
                },
                { it.printStackTrace() }
            ){
                override fun getParams() = hashMapOf(
                    "id" to collectionId.toString(),
                    "user_id" to userId.toString()
                )
            }
            q.add(stringRequest)
        }

        // handle button cancel
        binding.btnCancelDelete.setOnClickListener {
            dismiss()
        }
    }

    companion object {
        /**
         * Use this factory method to create a new instance of
         * this fragment using the provided parameters.
         *
         * @param param1 Parameter 1.
         * @param param2 Parameter 2.
         * @return A new instance of fragment DeleteConfirmationFragment.
         */
        // TODO: Rename and change types and number of parameters
        @JvmStatic
        fun newInstance(colId: Int) =
            DeleteCollectionFragment().apply {
                arguments = Bundle().apply {
                    putInt(COL_ID, colId)
                }
            }
    }
}