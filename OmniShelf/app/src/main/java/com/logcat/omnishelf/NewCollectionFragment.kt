package com.logcat.omnishelf

import android.content.Context
import android.content.SharedPreferences
import android.graphics.Color
import android.os.Bundle
import android.util.Log
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.RadioButton
import android.widget.Toast
import androidx.core.graphics.drawable.toDrawable
import androidx.core.widget.doAfterTextChanged
import androidx.fragment.app.DialogFragment
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.FragmentNewCollectionBinding
import org.json.JSONObject


class NewCollectionFragment : DialogFragment() {
    private lateinit var binding: FragmentNewCollectionBinding
    private var userId: Int = -1

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {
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
                val url = "http://70.153.25.84/omnishelf/create_collection.php"
                val stringRequest = object:StringRequest(
                    Method.POST, url,
                    {
                        Log.d("apiresult", it)
                        val obj = JSONObject(it)
                        if (obj.getString("status") == "SUCCESS") {
                            if (parentFragment is ShelfFragment) {
                                (parentFragment as ShelfFragment).loadCollections()
                            } else if (parentFragment is CollectionDialogFragment){
                                (parentFragment as? CollectionDialogFragment)?.fetchData()
                            }
                            dismiss()
                        }
                        else if (obj.getString("status") == "ERROR") {
                            Toast.makeText(activity, "Couldn't create collection. Please try again.", Toast.LENGTH_SHORT).show()
                        }
                    },
                    { it.printStackTrace() }
                ){
                    override fun getParams() = hashMapOf(
                        "user_id" to userId.toString(),
                        "name" to name,
                        "description" to description,
                        "visibility" to visibility
                    )
                }
                q.add(stringRequest)
            }
        }

        // handle button cancel
        binding.btnCancel.setOnClickListener {
            dismiss()
        }
    }

    companion object {
        @JvmStatic
        fun newInstance() =
            NewCollectionFragment().apply {
                arguments = Bundle().apply {
                }
            }
    }
}