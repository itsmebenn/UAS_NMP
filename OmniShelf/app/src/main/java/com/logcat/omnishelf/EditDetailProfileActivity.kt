package com.logcat.omnishelf

import android.app.Activity
import android.app.ComponentCaller
import android.content.Intent
import android.net.Uri
import android.os.Bundle
import android.util.Log
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.ActivityEditDetailProfileBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject

class EditDetailProfileActivity : AppCompatActivity() {
    private lateinit var binding: ActivityEditDetailProfileBinding
    private val REQUEST_PICK_IMAGE = 1
    private var selectedImg: Uri? = null
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityEditDetailProfileBinding.inflate(layoutInflater)
        setContentView(binding.root)

        val shared = this.getSharedPreferences(this.packageName, MODE_PRIVATE)
        val iduser = shared.getInt("idUserLogin", -1)
        val q = Volley.newRequestQueue(this)
        val url = "http://70.153.25.84/omnishelf/get_account_detail.php?id=$iduser"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                val userObj = obj.getJSONObject("data")
                val avatarUrl = userObj.getString("avatar_url")

                if (!avatarUrl.isNullOrEmpty()) {
                    Picasso.get()
                        .load(avatarUrl)
                        .fit()
                        .centerCrop()
                        .into(binding.imgProfilEdit)
                }
                with(binding){
                    txtEditNameDetail.setText(userObj.getString("name"))
                    txtEditUsernameDetail.setText(userObj.getString("username"))
                    txtEditEmailDetail.setText(userObj.getString("email"))
                    txtEditBioDetail.setText(userObj.getString("bio"))
                }
            },{}
        )
        q.add(stringRequest)
    }

    override fun onResume() {
        super.onResume()
        binding.btnBackEditDetail.setOnClickListener {
            finish()
        }
        binding.btnEditProfilePic.setOnClickListener {
            val intent = Intent()
            intent.action =Intent.ACTION_PICK
            intent.type = "image/*"
            startActivityForResult(intent, REQUEST_PICK_IMAGE)

        }
    }

    override fun onActivityResult(
        requestCode: Int,
        resultCode: Int,
        data: Intent?,
        caller: ComponentCaller
    ) {
        super.onActivityResult(requestCode, resultCode, data, caller)
        if(resultCode == Activity.RESULT_OK){
            if(requestCode == REQUEST_PICK_IMAGE){
                selectedImg = data?.data
                binding.imgProfilEdit.setImageURI(selectedImg)
            }
        }
    }
}