package com.logcat.omnishelf

import android.annotation.SuppressLint
import android.app.Activity
import android.app.ComponentCaller
import android.content.Intent
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.net.Uri
import android.os.Bundle
import android.util.Base64
import android.util.Log
import android.util.Patterns
import android.view.MenuItem
import android.view.View
import android.widget.Toast
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.widget.doOnTextChanged
import com.android.volley.Request
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.ActivityEditDetailProfileBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject
import java.io.ByteArrayOutputStream

class EditDetailProfileActivity : AppCompatActivity() {
    private lateinit var binding: ActivityEditDetailProfileBinding
    private val REQUEST_PICK_IMAGE = 1
    private var selectedImg: Uri? = null

    private var base64Image = ""

    var originalName = ""
    var isAvatarUpload = false
    var defaultAvatarUrl = ""

    var isNameError = true
    var isUsernameError = true
    var isEmailError = true
    var isBioError = true
    private fun bitmapToBase64(bitmap: Bitmap): String {
        val byteArrayOutputStream = ByteArrayOutputStream()
        // Kompres gambar ke format JPEG dengan kualitas 80% (menghemat kuota)
        bitmap.compress(Bitmap.CompressFormat.JPEG, 80, byteArrayOutputStream)
        val byteArray = byteArrayOutputStream.toByteArray()
        return Base64.encodeToString(byteArray, Base64.DEFAULT)
    }
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityEditDetailProfileBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = "Edit Account Detail"

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        val shared = this.getSharedPreferences(this.packageName, MODE_PRIVATE)
        val iduser = shared.getInt("idUserLogin", -1)
        binding.btnEditProfilePic.setOnClickListener {
            val intent = Intent()
            intent.action = Intent.ACTION_PICK
            intent.type = "image/*"
            startActivityForResult(intent, REQUEST_PICK_IMAGE)

        }
        binding.btnSaveDetail.setOnClickListener {
            val newName = binding.txtEditNameDetail.text.toString()
            val newUsername = binding.txtEditUsernameDetail.text.toString()
            val newEmail = binding.txtEditEmailDetail.text.toString()
            val newBio = binding.txtEditBioDetail.text.toString()
            if(!isNameError && !isUsernameError && !isBioError && !isBioError){
                val q = Volley.newRequestQueue(this)
                val url = "http://70.153.25.84/omnishelf/update_profile.php"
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
                                binding.txtInpLayoutUsernameDetail.error = "Username already exists"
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
                            "email" to newEmail,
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
            val nameForAvatar = binding.txtEditNameDetail.text.toString().ifBlank { originalName }
            defaultAvatarUrl = "https://ui-avatars.com/api/?name=$nameForAvatar&background=1E293B&color=fff&size=256"
            Picasso.get()
                .load(defaultAvatarUrl)
                .into(binding.imgProfilEdit)
            isAvatarUpload = false
            binding.btnRemoveImage.visibility = View.GONE
        }

        val q = Volley.newRequestQueue(this)
        val url = "http://70.153.25.84/omnishelf/get_account_detail.php?id=$iduser"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                val userObj = obj.getJSONObject("data")
                val avatarUrl = userObj.getString("avatar_url")
                originalName = userObj.getString("name")

                if (avatarUrl.contains("ui-avatars.com") || avatarUrl.isNullOrEmpty()) {
                    binding.btnRemoveImage.visibility = View.GONE
                } else {
                    binding.btnRemoveImage.visibility = View.VISIBLE
                }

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

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when (item.itemId) {
            android.R.id.home -> {
                onBackPressedDispatcher.onBackPressed()
                return true
            }
        }
        return super.onOptionsItemSelected(item)
    }

    override fun onResume() {
        super.onResume()
        binding.txtEditEmailDetail.doOnTextChanged { text, start, before, count ->
            // cek validasi email
            val email = binding.txtEditEmailDetail.text.toString()
            if (!Patterns.EMAIL_ADDRESS.matcher(email).matches()) {
                binding.txtInpLayoutEmailDetail.error = "Please enter a valid email address"
            }
            else if(text!!.isEmpty()){
                binding.txtInpLayoutNameDetail.error = "Please enter your email"
            }
            else {
                binding.txtInpLayoutEmailDetail.error = null
                binding.txtInpLayoutEmailDetail.isErrorEnabled = false
            }
        }
        binding.txtEditNameDetail.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.txtInpLayoutNameDetail.error = "Please enter your name"
                isNameError = true
            } else {
                isNameError = false
                binding.txtInpLayoutNameDetail.error = null
                binding.txtInpLayoutNameDetail.isErrorEnabled = false
            }
        }
        binding.txtEditUsernameDetail.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.txtInpLayoutUsernameDetail.error = "Please enter your username"
                isUsernameError = true
            } else {
                isUsernameError = false
                binding.txtInpLayoutUsernameDetail.error = null
                binding.txtInpLayoutUsernameDetail.isErrorEnabled = false
            }
        }
        binding.txtEditBioDetail.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.txtInpLayoutBioDetail.error = "Please enter your bio"
                isBioError = true
            } else {
                isBioError = false
                binding.txtInpLayoutBioDetail.error = null
                binding.txtInpLayoutBioDetail.isErrorEnabled = false
            }
        }
        binding.txtEditNameDetail.onFocusChangeListener = View.OnFocusChangeListener{_,hasFocus ->
            if(binding.txtEditNameDetail.text.toString().isEmpty() && !hasFocus){
                binding.txtInpLayoutNameDetail.error = "Please enter your name"
                isNameError = true
            }
            else if (!isNameError){
                binding.txtInpLayoutNameDetail.error = null
                binding.txtInpLayoutEmailDetail.isErrorEnabled = false
            }
        }
        binding.txtEditUsernameDetail.onFocusChangeListener = View.OnFocusChangeListener{_,hasFocus ->
            if(binding.txtEditUsernameDetail.text.toString().isEmpty() && !hasFocus){
                binding.txtInpLayoutUsernameDetail.error = "Please enter username"
                isUsernameError = true
            }
            else if (!isUsernameError){
                binding.txtInpLayoutUsernameDetail.error = null
                binding.txtInpLayoutUsernameDetail.isErrorEnabled = false
            }

        }
        binding.txtEditEmailDetail.onFocusChangeListener = View.OnFocusChangeListener{_,hasFocus ->
            if(binding.txtEditEmailDetail.text.toString().isEmpty() && !hasFocus){
                binding.txtInpLayoutEmailDetail.error = "Please enter email"
                isEmailError = true
            }
            else if (!isEmailError){
                binding.txtInpLayoutEmailDetail.error = null
                binding.txtInpLayoutEmailDetail.isErrorEnabled = false
            }
        }
        binding.txtEditBioDetail.onFocusChangeListener = View.OnFocusChangeListener{_,hasFocus ->
            if(binding.txtEditBioDetail.text.toString().isEmpty() && !hasFocus){
                binding.txtInpLayoutBioDetail.error = "Please enter old password"
                isBioError = true
            }
            else if (!isBioError){
                binding.txtInpLayoutBioDetail.error = null
                binding.txtInpLayoutBioDetail.isErrorEnabled = false
            }

        }
    }

    @SuppressLint("ThreadConstraint")
    override fun onActivityResult(
        requestCode: Int,
        resultCode: Int,
        data: Intent?,
        caller: ComponentCaller
    ) {
        super.onActivityResult(requestCode, resultCode, data, caller)
        if (resultCode == Activity.RESULT_OK && requestCode == REQUEST_PICK_IMAGE) {
            selectedImg = data?.data
            if (selectedImg != null) {
                binding.imgProfilEdit.setImageURI(selectedImg)
                binding.btnRemoveImage.visibility = View.VISIBLE
                val inputStream = contentResolver.openInputStream(selectedImg!!)
                val bitmap = BitmapFactory.decodeStream(inputStream)
                base64Image = bitmapToBase64(bitmap)
                isAvatarUpload = true
            }
        }
    }
}