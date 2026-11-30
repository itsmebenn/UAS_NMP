package com.logcat.omnishelf

import android.content.Context
import android.content.Intent
import android.content.SharedPreferences
import android.os.Bundle
import android.util.Log
import android.view.View
import android.widget.Toast
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.widget.doOnTextChanged
import com.android.volley.Request.Method
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.ActivityLoginBinding
import org.json.JSONObject

class LoginActivity : AppCompatActivity() {
    private lateinit var binding: ActivityLoginBinding
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityLoginBinding.inflate(layoutInflater)
        setContentView(binding.root)

        binding.textViewRegister.setOnClickListener {
            val intent = Intent(this, RegisterActivity::class.java)
            startActivity(intent)
        }

        binding.editTextIdentifier.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.textInputLayoutIdentifier.error = "Please enter your username/email"
            } else {
                binding.textInputLayoutIdentifier.error = null
                binding.textInputLayoutIdentifier.isErrorEnabled = false
            }
        }

        binding.editTextPassword.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.textInputLayoutPassword.error = "Please enter your password"
            } else {
                binding.textInputLayoutPassword.error = null
                binding.textInputLayoutPassword.isErrorEnabled = false
            }
        }

        binding.btnLogin.setOnClickListener {
            val identifier = binding.editTextIdentifier.text.toString()
            val password = binding.editTextPassword.text.toString()

            // cek apakah identifier atau password kosong
            if (identifier.isEmpty()) {
                binding.textInputLayoutIdentifier.error = "Please enter your username/email"
            }
            if (password.isEmpty()) {
                binding.textInputLayoutPassword.error = "Please enter your password"
            }
            if (!identifier.isEmpty() && !password.isEmpty()) {
                binding.textInputLayoutIdentifier.error = null
                binding.textInputLayoutPassword.error = null
                binding.textInputLayoutIdentifier.isErrorEnabled = false
                binding.textInputLayoutPassword.isErrorEnabled = false

                val q = Volley.newRequestQueue(it.context)
                val url = "http://70.153.25.84/omnishelf/login.php"
                val stringRequest = object : StringRequest(
                    Method.POST, url,
                    Response.Listener{
                        Log.d("apiresult", it)
                        val obj = JSONObject(it)
                        if (obj.getString("status") == "SUCCESS") {
                            // login berhasil

                            Log.d("apiresult", "success: " + obj.toString())
//                            Log.d("apiresult", obj.getJSONObject("data").toString())

                            // save to shared preferences
                            // 1. Tentukan nama file SharedPreferences (umumnya menggunakan nama package)
                            val sharedFile = packageName

                            // 2. Buat atau akses objek SharedPreferences
                            val shared: SharedPreferences = getSharedPreferences(sharedFile, Context.MODE_PRIVATE)
                            // 3. Buat pasangan key-value lalu simpan (SCOREKEY adalah konstanta String bebas)
                            val editor: SharedPreferences.Editor = shared.edit()
                            editor.putBoolean("isLoggedIn", true)
                            editor.putInt("idUserLogin", obj.getJSONObject("data").getInt("id"))
                            editor.apply()

                            // buka main activity
                            // kirim data id ke main activity
                            val intent = Intent(this, MainActivity::class.java)
                            intent.putExtra("idUserLogin", obj.getJSONObject("data").getInt("id"))
                            startActivity(intent)
                            finish()

                        } else {
                            Log.d("apiresult", "failed")
                            // Trigger error
                            // change textInputLayoutIdentifier & textInputLayoutPassword style
                            binding.textInputLayoutIdentifier.error = "Invalid username/email or password."
                            binding.textInputLayoutPassword.error = "Invalid username/email or password."

                        }
                    },
                    Response.ErrorListener {
                        Log.d("apiresult", it.message.toString())
                    }
                ){
                    override fun getParams() = hashMapOf(
                        "identifier" to identifier,
                        "password" to password,
                    )
                }
                q.add(stringRequest)
            }
        }
    }
}
