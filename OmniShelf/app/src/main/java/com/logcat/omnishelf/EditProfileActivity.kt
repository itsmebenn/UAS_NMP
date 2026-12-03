package com.logcat.omnishelf

import android.app.Activity
import android.app.ComponentCaller
import android.content.Intent
import android.content.SharedPreferences
import android.net.Uri
import android.os.Bundle
import android.util.Log
import android.widget.Toast
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import com.android.volley.Request
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.ActivityEditProfileBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject

class EditProfileActivity : AppCompatActivity() {
    private lateinit var binding: ActivityEditProfileBinding
    private val REQUEST_PICK_IMAGE = 1
    private var selectedImg: Uri? = null
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityEditProfileBinding.inflate(layoutInflater)
        setContentView(binding.root)
        showDataProfile()

    }
    fun showDataProfile(){
        val shared = this.getSharedPreferences(this.packageName, MODE_PRIVATE)
        val iduser = shared.getInt("idUserLogin", -1)
        val q = Volley.newRequestQueue(this)
        val url = "http://70.153.25.84/omnishelf/get_profile.php?id=$iduser"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                val dataArray = obj.getJSONArray("data")
                if(dataArray.length() > 0){
                    val userObj = dataArray.getJSONObject(0)
                    val avatarUrl = userObj.getString("avatar_url")

                    if (!avatarUrl.isNullOrEmpty()) {
                        Picasso.get()
                            .load(avatarUrl)
                            .fit()
                            .centerCrop()
                            .into(binding.imgProfilEdit)
                    }
                    with(binding){
                        txtEditName.setText(userObj.getString("name"))
                        txtEditUsername.setText(userObj.getString("username"))
                        txtEditBio.setText(userObj.getString("bio"))
                    }
                }
            },{}
        )
        q.add(stringRequest)
    }
    override fun onResume() {
        super.onResume()
        val shared = this.getSharedPreferences(this.packageName, MODE_PRIVATE)
        val iduser = shared.getInt("idUserLogin", -1)
        Log.d("id user", iduser.toString())
        showDataProfile()
        binding.btnBackEditProfile.setOnClickListener {
            finish()
        }

        binding.btnEditProfilePic.setOnClickListener {
            val intent = Intent()
            intent.action = Intent.ACTION_PICK
            intent.type = "image/*"
            startActivityForResult(intent, REQUEST_PICK_IMAGE)
        }

        binding.btnSaveProfile.setOnClickListener {
            val newName = binding.txtEditName.text.toString()
            val newUsername = binding.txtEditUsername.text.toString()
            val newBio = binding.txtEditBio.text.toString()
            val newAvatarUrl = selectedImg.toString()
           // val avatar = binding.imgProfilEdit.
            if(newName.isNotEmpty() && newUsername.isNotEmpty() && newBio.isNotEmpty()){
                val q = Volley.newRequestQueue(this)
                val url = "http://70.153.25.84/omnishelf/update_profile.php?id=$iduser"
                val stringRequest = object: StringRequest(
                    Method.POST, url,
                    Response.Listener<String>{
                        Log.d("apiresult",it)
                        val obj = JSONObject(it)
                        if(obj.getString("status") == "SUCCESS"){
                            Log.d("apiresult", "success: " + obj.toString())
                            Toast.makeText(this, obj.getString("message"), Toast.LENGTH_SHORT).show()
                            finish()
                        }
                        else{
                            Log.d("apiresult", "failed: " + obj.toString())
                            if(obj.getString("message") == "At least one field to update is required"){

                                Toast.makeText(this, obj.getString("message"), Toast.LENGTH_SHORT).show()
                            }
                            else if(obj.getString("message") == "Username already exists"){
                                binding.txtInpLayoutEditUsername.error = "Username already exists"
                                Toast.makeText(this, obj.getString("message"), Toast.LENGTH_SHORT).show()
                            }
                        }
                    }, {
                        Log.d("apiresult", it.message.toString())
                    }
                    ){
                    override fun getParams() : MutableMap<String, String>{
                        val params = hashMapOf(
                        "user_id" to iduser.toString(),
                        "name" to newName,
                        "username" to newUsername,
                        "bio" to newBio,
                        "avatar_url" to selectedImg.toString(),
                        )
                        newAvatarUrl.let{ params["avatar_url"] = it}
                        return params
                    }
                }
                q.add(stringRequest)
            }
        }

    }

    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)
        if(resultCode == Activity.RESULT_OK){
            if(requestCode == REQUEST_PICK_IMAGE){
                selectedImg = data?.data
                binding.imgProfilEdit.setImageURI(selectedImg)
            }
        }
    }
}