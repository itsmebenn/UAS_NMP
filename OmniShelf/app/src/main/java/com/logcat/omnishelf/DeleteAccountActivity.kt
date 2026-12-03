package com.logcat.omnishelf

import android.content.Intent
import android.content.SharedPreferences
import android.os.Bundle
import android.util.Log
import android.view.MenuItem
import android.widget.Toast
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.widget.doOnTextChanged
import com.android.volley.Request
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.ActivityDeleteAccountBinding
import org.json.JSONObject

class DeleteAccountActivity : AppCompatActivity() {
    private lateinit var binding: ActivityDeleteAccountBinding

    var isUsernameError = true
    var isPassError = true
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityDeleteAccountBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = "Edit Account Detail"

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        val shared = this.getSharedPreferences(this.packageName, MODE_PRIVATE)
        val iduser = shared.getInt("idUserLogin", -1)
        binding.btnDeleteAccountConfirm.setOnClickListener {
            val username = binding.txtUsernameDel.text.toString()
            val pass = binding.txtPassDel.text.toString()

            if(!isUsernameError && !isPassError){
                val builder = AlertDialog.Builder(this)
                builder.setTitle("Are you sure you want to delete this account?")
                builder.setMessage("All of the data will be deleted")
                builder.setNegativeButton("Cancel"){ dialog, _ ->
                    dialog.dismiss()
                }
                builder.setPositiveButton("Delete"){dialog, _ ->
                    val q = Volley.newRequestQueue(this)
                    val url = "http://70.153.25.84/omnishelf/delete_account.php?user_id=$iduser"
                    val stringRequest = object: StringRequest(
                        Request.Method.POST, url,
                        Response.Listener<String>{
                            Log.d("apiresult", it)
                            val obj = JSONObject(it)
                            if(obj.getString("status") == "SUCCESS"){
                                Toast.makeText(this, obj.getString("message"),
                                    Toast.LENGTH_SHORT).show()
                                val editor: SharedPreferences.Editor = shared.edit()
                                editor.putBoolean("isLoggedIn", false)
                                editor.remove("idUserLogin")
                                editor.apply()
                                val intent = Intent(this, LoginActivity::class.java)
                                startActivity(intent)
                                finish()
                            }
                            else{
                                if(obj.getString("message") == "Password is incorrect"){
                                    binding.txtInpLayoutPassDel.error = "Password is incorrect"
                                }
                            }
                        },{
                            Log.d("apiresult", it.message.toString())

                        }
                    ){
                        override fun getParams(): MutableMap<String, String> {
                            val params = hashMapOf(
                                "user_id" to iduser.toString(),
                                "username" to username,
                                "password" to pass
                            )
                            return params
                        }
                    }
                    q.add(stringRequest)

                }
                builder.create().show()
            }
        }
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
        binding.txtPassDel.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.txtInpLayoutPassDel.error = "Please enter your password"
                isPassError = true
            } else {
                isPassError = false
                binding.txtInpLayoutPassDel.error = null
                binding.txtInpLayoutPassDel.isErrorEnabled = false
            }
        }
        binding.txtUsernameDel.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.txtInpLayoutUsernameDel.error = "Please enter your username"
                isUsernameError = true
            } else {
                isUsernameError = false
                binding.txtInpLayoutUsernameDel.error = null
                binding.txtInpLayoutUsernameDel.isErrorEnabled = false
            }
        }
    }
}