package com.logcat.omnishelf

import android.R.attr.width
import android.content.Context
import android.content.Context.MODE_PRIVATE
import android.content.Intent
import android.graphics.Color
import android.os.Bundle
import android.util.Log
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.AdapterView
import android.widget.ArrayAdapter
import android.widget.Toast
import androidx.core.graphics.drawable.toDrawable
import androidx.fragment.app.DialogFragment
import com.android.volley.Request.Method
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.FragmentNewCollectionDialogBinding
import org.json.JSONObject


class NewCollectionDialogFragment : DialogFragment() {
    private lateinit var binding: FragmentNewCollectionDialogBinding

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {
        }
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        binding = FragmentNewCollectionDialogBinding.inflate(inflater, container, false)
        dialog?.window?.setBackgroundDrawable(Color.TRANSPARENT.toDrawable())
        return binding.root
    }

    var selectedVisibility = ""
    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
        val width = (resources.displayMetrics.widthPixels * 0.90).toInt()
        dialog?.window?.setLayout(width, ViewGroup.LayoutParams.WRAP_CONTENT)

        //handle spinner
        val items = arrayOf("Public", "Private")
        val adapter = ArrayAdapter(requireContext(), android.R.layout.simple_spinner_item, items)
        adapter.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        binding.spinnerVisibility.adapter = adapter

        binding.btnCancel.setOnClickListener {
            dismiss()
        }

        binding.spinnerVisibility.onItemSelectedListener = object : AdapterView.OnItemSelectedListener{
            override fun onItemSelected(
                parent: AdapterView<*>?,
                view: View?,
                position: Int,
                id: Long
            ) {
                if (position == 0) {
                    selectedVisibility = "public"
                } else {
                    selectedVisibility = "private"
                }
            }
            override fun onNothingSelected(parent: AdapterView<*>?) { }
        }

        binding.btnSaveCollection.setOnClickListener {
            val collectionName = binding.editTextTitle.text.toString()
            val collectionDescription = binding.ediTextDescription.text.toString()
            // get user id
            val context = requireContext()
            val shared = context.getSharedPreferences(context.packageName, Context.MODE_PRIVATE)
            val id = shared.getInt("idUserLogin", -1)

            val q = Volley.newRequestQueue(requireContext())
            var url = "http://70.153.25.84/omnishelf/create_collection.php"
            val stringRequest = object : StringRequest(
                Method.POST, url,
                Response.Listener<String> {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        Toast.makeText(context, "Collection saved", Toast.LENGTH_SHORT).show()
                        (parentFragment as? CollectionDialogFragment)?.fetchData()
                        dismiss()

                    } else {
                        Log.d("apiresult", "failed")
                        Toast.makeText(context, "Failed to save collection", Toast.LENGTH_SHORT).show()
                    }
                },
                Response.ErrorListener {
                    Log.d("apiresult", it.message.toString())
                    Toast.makeText(context, "Error: ${it.message}", Toast.LENGTH_SHORT).show()
                }
            ){
                override fun getParams() = hashMapOf(
                    "user_id" to id.toString(),
                    "name" to collectionName,
                    "description" to collectionDescription,
                    "visibility" to selectedVisibility
                )
            }
            q.add(stringRequest)
        }
    }

    companion object {
        @JvmStatic
        fun newInstance() =
            NewCollectionDialogFragment().apply {
                arguments = Bundle().apply {
                }
            }
    }

}