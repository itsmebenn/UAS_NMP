package com.logcat.omnishelf.activity

import android.R
import android.content.Intent
import android.content.SharedPreferences
import android.os.Bundle
import android.util.Log
import android.view.MenuItem
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.core.widget.doOnTextChanged
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.ActivityChangePasswordBinding
import org.json.JSONObject

class ChangePasswordActivity : AppCompatActivity() {
    private lateinit var binding: ActivityChangePasswordBinding

    private var isOldPassError = true
    private var isNewPassError = true
    private var isRepeatPassError = true

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityChangePasswordBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = "Change Password"

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        val shared = this.getSharedPreferences(this.packageName, MODE_PRIVATE)
        val iduser = shared.getInt("idUserLogin", -1)
        Log.d("iduser", iduser.toString())

        binding.btnSavePassword.setOnClickListener {
            val oldPass = binding.txtOldPassword.text.toString()
            val newPass = binding.txtNewPassword.text.toString()
            val repeatNewPass = binding.txtRepeatNewPass.text.toString()
            if(!isOldPassError && !isNewPassError && !isRepeatPassError){
                val q = Volley.newRequestQueue(this)
                val url = "http://70.153.25.84/omnishelf/update_password.php"
                val stringRequest = object: StringRequest(
                    Method.POST, url,
                    {
                        Log.d("apiresult", it)
                        val obj = JSONObject(it)
                        if(obj.getString("status") == "SUCCESS"){
                            Toast.makeText(this, obj.getString("message"), Toast.LENGTH_SHORT).show()
                            val editor: SharedPreferences.Editor = shared.edit()
                            editor.putBoolean("isLoggedIn", false)
                            editor.remove("idUserLogin")
                            editor.apply()
                            val intent = Intent(this, LoginActivity::class.java)
                            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                            intent.addFlags(Intent.FLAG_ACTIVITY_CLEAR_TASK)
                            startActivity(intent)
                            finish()
                        }
                        else{
                            Log.d("apiresultfail", obj.getString("message"))
                            if(obj.getString("message") == "New password and confirm password do not match"){
                                binding.txtRepeatNewPass.error = "New password and confirm password do not match"
                                binding.txtNewPassword.error = "New password and confirm password do not match"
                                isNewPassError = true
                                isRepeatPassError = true
                            }
                            else if(obj.getString("message") == "New password must be different from old password"){
                                binding.txtNewPassword.error = "New password must be different from old password"
                                isOldPassError = true
                                isNewPassError = true
                            }
                        }
                    },
                    {
                        Log.d("apierrorresult", it.message.toString())
                    }
                ){
                    override fun getParams() : MutableMap<String, String>{
                        val params = hashMapOf(
                            "user_id" to iduser.toString(),
                            "old_password" to oldPass,
                            "new_password" to newPass,
                            "confirm_password" to repeatNewPass,
                        )
                        return params
                    }
                }
                q.add(stringRequest)
            }
            else{

            }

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

    override fun onResume() {
        super.onResume()
        binding.txtRepeatNewPass.doOnTextChanged { text, start, before, count ->
            if (binding.txtRepeatNewPass.text.toString() != binding.txtNewPassword.text.toString()) {
                binding.txtInpLayoutRepeatNewPass.error = "Password does not match"
            } else {
                binding.txtInpLayoutRepeatNewPass.error = null
                binding.txtInpLayoutRepeatNewPass.isErrorEnabled = false
            }
        }

        binding.txtOldPassword.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.txtInputLayoutOldPass.error = "Please enter old password"
            } else {
                isOldPassError = false
                binding.txtInputLayoutOldPass.error = null
                binding.txtInputLayoutOldPass.isErrorEnabled = false
            }
        }
        binding.txtNewPassword.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.txtInpLayoutNewPass.error = "Please enter new password"
            } else {
                isNewPassError = false
                binding.txtInpLayoutNewPass.error = null
                binding.txtInpLayoutNewPass.isErrorEnabled = false
            }
        }

        binding.txtRepeatNewPass.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.txtInpLayoutRepeatNewPass.error = "Please enter new password confirmation"
            } else {
                isRepeatPassError = false
                binding.txtInpLayoutRepeatNewPass.error = null
                binding.txtInpLayoutRepeatNewPass.isErrorEnabled = false
            }
        }

        binding.txtOldPassword.onFocusChangeListener = View.OnFocusChangeListener{_,hasFocus ->
            if(binding.txtOldPassword.text.toString().isEmpty() && !hasFocus){
                binding.txtInputLayoutOldPass.error = "Please enter old password"
            }
            else if (!isOldPassError){
                binding.txtInputLayoutOldPass.error = null
                binding.txtInputLayoutOldPass.isErrorEnabled = false
            }

        }
        binding.txtNewPassword.onFocusChangeListener = View.OnFocusChangeListener{_,hasFocus ->
            if(binding.txtNewPassword.text.toString().isEmpty() && !hasFocus){
                binding.txtInpLayoutNewPass.error = "Please enter new password"
            }
            else if (!isNewPassError){
                binding.txtInputLayoutOldPass.error = null
                binding.txtInputLayoutOldPass.isErrorEnabled = false
            }
        }
        binding.txtRepeatNewPass.onFocusChangeListener = View.OnFocusChangeListener{_,hasFocus ->
            if(binding.txtRepeatNewPass.text.toString().isEmpty() && !hasFocus){
                binding.txtInpLayoutRepeatNewPass.error = "Please enter new password confirmation"
            }
            else if (!isRepeatPassError){
                binding.txtInpLayoutRepeatNewPass.error = null
                binding.txtInpLayoutRepeatNewPass.isErrorEnabled = false
            }
        }

    }
}