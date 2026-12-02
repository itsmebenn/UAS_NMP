package com.logcat.omnishelf

import android.content.Intent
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
               // val dataArray = obj.getJSONArray("data")
//                if(dataArray.length() > 0){
//
//                }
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

            intent.setAction(Intent.ACTION_PICK)
        }
    }
}