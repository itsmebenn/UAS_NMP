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
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.FragmentStatusDialogBinding
import org.json.JSONObject

private const val ARG_PARAM1 = "param1"
private const val ARG_PARAM2 = "param2"

class StatusDialogFromSocialFragment : DialogFragment() {
    private var userId = 0
    private var mediaId = 0
    private var shelfStatus = ""
    private var recPosition: Int = 0

    private lateinit var binding: FragmentStatusDialogBinding

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {
            userId = it.getInt("user_id")
            mediaId = it.getInt("media_id")
            shelfStatus = it.getString("shelf_status") ?: ""
            recPosition = it.getInt("rec_view_position")
        }
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        binding = FragmentStatusDialogBinding.inflate(inflater, container, false)
        dialog?.window?.setBackgroundDrawable(Color.TRANSPARENT.toDrawable())

        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        if (shelfStatus == "null"){
            binding.btnRemove.visibility = View.GONE
        } else {
            binding.btnRemove.visibility = View.VISIBLE
        }
        super.onViewCreated(view, savedInstanceState)
        when (shelfStatus) {
            "wishlist" -> binding.rbWishlist.isChecked = true
            "in_progress" -> binding.rbInProgress.isChecked = true
            "finished" -> binding.rbFinished.isChecked = true
        }
        binding.btnCancel.setOnClickListener {
            dismiss()
        }
        binding.btnSaveStatus.setOnClickListener {
            var selectedStatus = ""
            if (binding.rbWishlist.isChecked) {
                selectedStatus = "wishlist"
            } else if (binding.rbInProgress.isChecked) {
                selectedStatus = "in_progress"
            } else if (binding.rbFinished.isChecked){
                selectedStatus = "finished"
            }
            if (selectedStatus.isEmpty()) {
                Toast.makeText(context, "Please select a status", Toast.LENGTH_SHORT).show()
            }
            else if (shelfStatus != "null"){
                val q = Volley.newRequestQueue(it.context)
                var url = "http://70.153.25.84/omnishelf/update_shelf.php"
                val stringRequest = object : StringRequest(
                    Method.POST, url,
                    Response.Listener{
                        Log.d("apiresult", it)
                        val obj = JSONObject(it)
                        if (obj.getString("status") == "SUCCESS") {
                            Log.d("apiresult", "success: " + obj.toString())
                            Toast.makeText(context, "Status updated successfully", Toast.LENGTH_SHORT).show()
                            when (val parent = parentFragment) {
                                is CommunityFragment -> parent.refreshIndividualItem(recPosition, selectedStatus)
//                                is UserReviewFragment -> parent.refreshIndividualItem(recPosition)
                            }
                            dismiss()
                        } else {
                            Log.d("apiresult", "failed")
                            Toast.makeText(context, "Failed to update status", Toast.LENGTH_SHORT).show()
                        }
                    },
                    Response.ErrorListener {
                        Log.d("apiresult", it.message.toString())
                        Toast.makeText(context, "Error: ${it.message}", Toast.LENGTH_SHORT).show()
                    }
                ){
                    override fun getParams() = hashMapOf(
                        "id_user" to userId.toString(),
                        "id_media" to mediaId.toString(),
                        "status" to selectedStatus
                    )
                }
                q.add(stringRequest)
            } else {
                // add status
                val q = Volley.newRequestQueue(it.context)
                var url = "http://70.153.25.84/omnishelf/add_to_shelf.php"
                val stringRequest = object : StringRequest(
                    Method.POST, url,
                    Response.Listener{
                        Log.d("apiresult", it)
                        val obj = JSONObject(it)
                        if (obj.getString("status") == "SUCCESS") {
                            Log.d("apiresult", "success: " + obj.toString())
                            Toast.makeText(context, "Status added successfully", Toast.LENGTH_SHORT).show()
                            when (val parent = parentFragment) {
                                is CommunityFragment -> parent.refreshIndividualItem(recPosition, selectedStatus)
//                                is UserReviewFragment -> parent.refreshIndividualItem(recPosition)
                            }
                            dismiss()
                        } else {
                            Log.d("apiresult", "failed")
                            Toast.makeText(context, "Failed to add status", Toast.LENGTH_SHORT).show()
                        }
                    },
                    Response.ErrorListener {
                        Log.d("apiresult", it.message.toString())
                        Toast.makeText(context, "Error: ${it.message}", Toast.LENGTH_SHORT).show()
                    }
                ){
                    override fun getParams() = hashMapOf(
                        "id_user" to userId.toString(),
                        "id_media" to mediaId.toString(),
                        "status" to selectedStatus
                    )
                }
                q.add(stringRequest)
            }
        }
        binding.btnRemove.setOnClickListener {
            var selectedStatus = ""
            if (binding.rbWishlist.isChecked) {
                selectedStatus = "wishlist"
            } else if (binding.rbInProgress.isChecked) {
                selectedStatus = "in_progress"
            } else if (binding.rbFinished.isChecked){
                selectedStatus = "finished"
            }

            val q = Volley.newRequestQueue(it.context)
            var url = "http://70.153.25.84/omnishelf/remove_shelf.php"
            val stringRequest = object : StringRequest(
                Method.POST, url,
                Response.Listener{
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        Log.d("apiresult", "success: " + obj.toString())
                        Toast.makeText(context, "Status removed successfully", Toast.LENGTH_SHORT).show()
                        when (val parent = parentFragment) {
                            is CommunityFragment -> parent.refreshIndividualItem(recPosition, selectedStatus)
//                            is UserReviewFragment -> parent.refreshIndividualItem(recPosition)
                        }
                        dismiss()
                    } else {
                        Log.d("apiresult", "failed")
                        Toast.makeText(context, "Failed to remove status", Toast.LENGTH_SHORT).show()
                    }
                },
                Response.ErrorListener {
                    Log.d("apiresult", it.message.toString())
                    Toast.makeText(context, "Error: ${it.message}", Toast.LENGTH_SHORT).show()
                }
            ){
                override fun getParams() = hashMapOf(
                    "id_user" to userId.toString(),
                    "id_media" to mediaId.toString(),
                )
            }
            q.add(stringRequest)
        }
        val width = (resources.displayMetrics.widthPixels * 0.90).toInt()
        dialog?.window?.setLayout(width, ViewGroup.LayoutParams.WRAP_CONTENT)
    }

    companion object {
        @JvmStatic
        fun newInstance(userId: Int, mediaId: Int, shelfStatus: String, recPosition: Int) =
            StatusDialogFromSocialFragment().apply {
                arguments = Bundle().apply {
                    putInt("user_id", userId)
                    putInt("media_id", mediaId)
                    putString("shelf_status", shelfStatus)
                    putInt("rec_view_position", recPosition)
                }
            }
    }
}