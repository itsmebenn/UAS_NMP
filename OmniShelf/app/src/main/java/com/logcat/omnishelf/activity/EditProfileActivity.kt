package com.logcat.omnishelf.activity

import android.R
import android.content.Intent
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.net.Uri
import android.os.Bundle
import android.util.Base64
import android.util.Log
import android.view.MenuItem
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import com.android.volley.Request
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.ActivityEditProfileBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject
import java.io.ByteArrayOutputStream

class EditProfileActivity : AppCompatActivity() {
    private lateinit var binding: ActivityEditProfileBinding
    private val REQUEST_PICK_IMAGE = 1
    private var selectedImg: Uri? = null

    private var base64Image = ""

    var originalName = ""
    var isAvatarUpload = false
    var defaultAvatarUrl = ""

    private fun bitmapToBase64(bitmap: Bitmap): String {
        val byteArrayOutputStream = ByteArrayOutputStream()
        // Kompres gambar ke format JPEG dengan kualitas 80% (menghemat kuota)
        bitmap.compress(Bitmap.CompressFormat.JPEG, 80, byteArrayOutputStream)
        val byteArray = byteArrayOutputStream.toByteArray()
        return Base64.encodeToString(byteArray, Base64.DEFAULT)
    }
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityEditProfileBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = "Edit Profile"

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        val shared = this.getSharedPreferences(this.packageName, MODE_PRIVATE)
        val iduser = shared.getInt("idUserLogin", -1)
        Log.d("id user", iduser.toString())
        showDataProfile()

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
            if(newName.isNotEmpty() && newUsername.isNotEmpty()){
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
                    override fun getParams(): MutableMap<String, String> {
                        val params = hashMapOf(
                            "user_id" to iduser.toString(),
                            "name" to newName,
                            "username" to newUsername,
                            "bio" to newBio
                        )

                        when {
                            isAvatarUpload -> {
                                params["avatar_base64"] = base64Image
                            }
                            defaultAvatarUrl.isNotEmpty() -> {
                                params["avatar_url"] = defaultAvatarUrl.replace(" ", "+")
                            }
                        }

                        Log.d("apiresult", "Params: $params")
                        return params
                    }
                }
                q.add(stringRequest)
            }
        }

        binding.btnRemoveImage.setOnClickListener {
            defaultAvatarUrl = "https://ui-avatars.com/api/?name=$originalName&background=1E293B&color=fff&size=256"
            Picasso.get()
                .load(defaultAvatarUrl)
                .into(binding.imgProfilEdit)
            isAvatarUpload = false
            binding.btnRemoveImage.visibility = View.GONE
        }
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when (item.itemId) {
            R.id.home -> {
                onBackPressedDispatcher.onBackPressed()
                return true
            }
        }
        return super.onOptionsItemSelected(item)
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
                    if (avatarUrl.contains("ui-avatars.com")){
                        binding.btnRemoveImage.visibility = View.GONE
                    } else {
                        binding.btnRemoveImage.visibility = View.VISIBLE
                    }
                    originalName = userObj.getString("name")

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
                        if (userObj.getString("bio") == "null"){
                            txtEditBio.setText("")
                        } else {
                            txtEditBio.setText(userObj.getString("bio"))
                        }
                    }
                }
            },{}
        )
        q.add(stringRequest)
    }

    override fun onResume() {
        super.onResume()
    }

    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)

        if(resultCode == RESULT_OK){
            if(requestCode == REQUEST_PICK_IMAGE){
                selectedImg = data?.data
                Picasso.get().load(selectedImg).into(binding.imgProfilEdit)
                binding.btnRemoveImage.visibility = View.VISIBLE

                val inputStream = contentResolver.openInputStream(selectedImg!!)
                val bitmap = BitmapFactory.decodeStream(inputStream)
                base64Image = bitmapToBase64(bitmap)
                isAvatarUpload = true
            }
        }
    }
}