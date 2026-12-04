package com.logcat.omnishelf.activity

import android.content.Intent
import android.content.SharedPreferences
import android.graphics.Rect
import android.os.Bundle
import android.util.Log
import android.util.Patterns
import android.view.View
import android.view.ViewGroup
import android.widget.Toast
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.marginBottom
import androidx.core.view.updateLayoutParams
import androidx.core.widget.doOnTextChanged
import com.android.volley.Response
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.ActivityRegisterBinding
import org.json.JSONObject

class RegisterActivity : AppCompatActivity() {
    private lateinit var binding: ActivityRegisterBinding
    override fun onCreate(savedInstanceState: Bundle?) {
        var isUsernameError = false
        var isEmailError = false

        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        binding = ActivityRegisterBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // Mengatasi bug layar tidak terscroll saat keyboard terbuka (TAMBAHAN)
        ViewCompat.setOnApplyWindowInsetsListener(binding.root) { v, insets ->
            val barsAndKeyboard = insets.getInsets(
                WindowInsetsCompat.Type.systemBars() or WindowInsetsCompat.Type.ime()
            )
            v.setPadding(
                barsAndKeyboard.left,
                barsAndKeyboard.top,
                barsAndKeyboard.right,
                barsAndKeyboard.bottom
            )
            insets
        }
        ViewCompat.setOnApplyWindowInsetsListener(binding.root) { v, insets ->
            val systemBars = insets.getInsets(WindowInsetsCompat.Type.systemBars())
            val ime = insets.getInsets(WindowInsetsCompat.Type.ime())
            val bottomInset = maxOf(systemBars.bottom, ime.bottom)

            // Top/Left/Right tetap pakai padding agar area status bar tetap rapi
            v.setPadding(systemBars.left, systemBars.top, systemBars.right, 0)

            // Bottom pakai margin agar tinggi ScrollView benar-benar menyusut di atas keyboard
            if (v.marginBottom != bottomInset) {
                v.updateLayoutParams<ViewGroup.MarginLayoutParams> {
                    bottomMargin = bottomInset
                }
            }

            // Auto-scroll ke EditText yang sedang fokus begitu keyboard terbuka
            if (insets.isVisible(WindowInsetsCompat.Type.ime())) {
                v.post {
                    val focused = currentFocus ?: return@post
                    // Tambah ekstra ruang 72dp di bawah input agar tidak mepet keyboard (tombol ikut terlihat)
                    val extraBottomSpace = (72 * resources.displayMetrics.density).toInt()
                    val rect = Rect(0, 0, focused.width, focused.height + extraBottomSpace)
                    focused.requestRectangleOnScreen(rect, false)
                }
            }

            insets
        }

        binding.textViewLogin.setOnClickListener {
            val intent = Intent(this, LoginActivity::class.java)
            startActivity(intent)
        }

        binding.btnRegister.setOnClickListener {
            Log.d("RegisterActivity", "Register button clicked")
            val name = binding.editTextName.text.toString().trim()
            val email = binding.editTextEmailReg.text.toString().trim()
            val username = binding.editTextUsername.text.toString().trim()
            val password = binding.editTextPasswordReg.text.toString()
            val confirmPassword = binding.editTextRepeatPasswordReg.text.toString()

            var isValid = true

            if (name.isEmpty()) {
                binding.textInputLayoutName.error = "Please enter your name"
                isValid = false
            } else {
                binding.textInputLayoutName.error = null
                binding.textInputLayoutName.isErrorEnabled = false
            }

            if (email.isEmpty()) {
                binding.textInputLayoutEmailReg.error = "Please enter your email"
                isValid = false
            } else if (!Patterns.EMAIL_ADDRESS.matcher(email).matches()) {
                binding.textInputLayoutEmailReg.error = "Please enter a valid email address"
                isValid = false
            } else {
                binding.textInputLayoutEmailReg.error = null
                binding.textInputLayoutEmailReg.isErrorEnabled = false
            }

            if (username.isEmpty()) {
                binding.textInputLayoutUsername.error = "Please enter your username"
                isValid = false
            } else {
                binding.textInputLayoutUsername.error = null
                binding.textInputLayoutUsername.isErrorEnabled = false
            }

            if (password.isEmpty()) {
                binding.textInputLayoutPasswordReg.error = "Please enter your password"
                isValid = false
            } else {
                binding.textInputLayoutPasswordReg.error = null
                binding.textInputLayoutPasswordReg.isErrorEnabled = false
            }

            if (confirmPassword.isEmpty()) {
                binding.textInputLayoutRepeatPasswordReg.error = "Please confirm your password"
                isValid = false
            } else if (password != confirmPassword) {
                binding.textInputLayoutRepeatPasswordReg.error = "Password does not match"
                isValid = false
            } else {
                binding.textInputLayoutRepeatPasswordReg.error = null
                binding.textInputLayoutRepeatPasswordReg.isErrorEnabled = false
            }

            if (isValid) {
                val q = Volley.newRequestQueue(it.context)
                val url = "http://70.153.25.84/omnishelf/register.php"
                val stringRequest = object : StringRequest(
                    Method.POST, url,
                    Response.Listener<String>{
                        if (isFinishing || isDestroyed) return@Listener
                        Log.d("apiresult", it)
                        val obj = JSONObject(it)
                        if (obj.getString("status") == "SUCCESS") {
                            Log.d("apiresult", "success: " + obj.toString())

                            // save to shared preferences
                            // 1. Tentukan nama file SharedPreferences (umumnya menggunakan nama package)
                            val sharedFile = packageName

                            // 2. Buat atau akses objek SharedPreferences
                            val shared: SharedPreferences = getSharedPreferences(sharedFile,
                                                                                 MODE_PRIVATE
                            )
                            // 3. Buat pasangan key-value lalu simpan
                            val editor: SharedPreferences.Editor = shared.edit()
                            editor.putBoolean("isLoggedIn", true)
                            editor.putInt("idUserLogin", obj.getJSONObject("data").getInt("id"))
                            editor.apply()

                            // buka main activity
                            // kirim data id ke main activity
                            val intent = Intent(this, MainActivity::class.java)
                            intent.putExtra("idUserLogin", obj.getJSONObject("data").getInt("id"))
                            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                            intent.addFlags(Intent.FLAG_ACTIVITY_CLEAR_TASK)
                            startActivity(intent)
                            finish()
                        } else {
                            Log.d("apiresult", "failed: " + obj.toString())
                            val message = obj.optString("message", "Registration failed")
                            // Trigger error
                            when (message) {
                                "Username already exists" -> {
                                    binding.textInputLayoutUsername.error = "Username already exists"
                                    isUsernameError = true
                                }
                                "Email already exists" -> {
                                    binding.textInputLayoutEmailReg.error = "Email already exists"
                                    isEmailError = true
                                }
                                "Invalid email format" -> {
                                    binding.textInputLayoutEmailReg.error = "Please enter a valid email address"
                                    isEmailError = true
                                }
                                else -> {
                                    Toast.makeText(this, message, Toast.LENGTH_SHORT).show()
                                }
                            }
                        }
                    },
                    Response.ErrorListener {
                        if (isFinishing || isDestroyed) return@ErrorListener
                        Log.d("apiresult", it.message.toString())
                        Toast.makeText(this, "Registration failed. Please try again.", Toast.LENGTH_SHORT).show()
                    }
                ){
                    override fun getParams() = hashMapOf(
                        "username" to username,
                        "password" to password,
                        "name" to name,
                        "email" to email,
                    )
                }
                q.add(stringRequest)
            }
        }

        binding.editTextName.doOnTextChanged { text, start, before, count ->
            if (text!!.isEmpty()) {
                binding.textInputLayoutName.error = "Please enter your name"
            } else {
                binding.textInputLayoutName.error = null
                binding.textInputLayoutName.isErrorEnabled = false
            }
        }

        binding.editTextEmailReg.doOnTextChanged { text, start, before, count ->
            isEmailError = false
            // cek validasi email
            val email = binding.editTextEmailReg.text.toString().trim()
            if (email.isEmpty()) {
                binding.textInputLayoutEmailReg.error = "Please enter your email"
            } else if (!Patterns.EMAIL_ADDRESS.matcher(email).matches()) {
                binding.textInputLayoutEmailReg.error = "Please enter a valid email address"
            } else {
                binding.textInputLayoutEmailReg.error = null
                binding.textInputLayoutEmailReg.isErrorEnabled = false
            }
        }

        binding.editTextUsername.doOnTextChanged { text, start, before, count ->
            isUsernameError = false
            if (text.isNullOrBlank()) {
                binding.textInputLayoutUsername.error = "Please enter your username"
            } else {
                binding.textInputLayoutUsername.error = null
                binding.textInputLayoutUsername.isErrorEnabled = false
            }
        }

        binding.editTextPasswordReg.doOnTextChanged { text, start, before, count ->
            if (text.isNullOrEmpty()) {
                binding.textInputLayoutPasswordReg.error = "Please enter your password"
            } else {
                binding.textInputLayoutPasswordReg.error = null
                binding.textInputLayoutPasswordReg.isErrorEnabled = false
            }
            val repeatPassword = binding.editTextRepeatPasswordReg.text.toString()
            if (repeatPassword.isNotEmpty()) {
                if (binding.editTextPasswordReg.text.toString() != repeatPassword) {
                    binding.textInputLayoutRepeatPasswordReg.error = "Password does not match"
                } else {
                    binding.textInputLayoutRepeatPasswordReg.error = null
                    binding.textInputLayoutRepeatPasswordReg.isErrorEnabled = false
                }
            }
        }

        binding.editTextRepeatPasswordReg.doOnTextChanged { text, start, before, count ->
            if (text.isNullOrEmpty()) {
                binding.textInputLayoutRepeatPasswordReg.error = "Please confirm your password"
            } else if (binding.editTextPasswordReg.text.toString() != binding.editTextRepeatPasswordReg.text.toString()) {
                binding.textInputLayoutRepeatPasswordReg.error = "Password does not match"
            } else {
                binding.textInputLayoutRepeatPasswordReg.error = null
                binding.textInputLayoutRepeatPasswordReg.isErrorEnabled = false
            }
        }

        binding.editTextUsername.onFocusChangeListener = View.OnFocusChangeListener { _, hasFocus ->
            if (binding.editTextUsername.text.toString().trim().isEmpty() && !hasFocus){
                binding.textInputLayoutUsername.error = "Please enter your username"
            } else if (!isUsernameError) {
                binding.textInputLayoutUsername.error = null
                binding.textInputLayoutUsername.isErrorEnabled = false
            }
        }

        binding.editTextName.onFocusChangeListener = View.OnFocusChangeListener { _, hasFocus ->
            if (binding.editTextName.text.toString().trim().isEmpty() && !hasFocus){
                binding.textInputLayoutName.error = "Please enter your name"
            } else {
                binding.textInputLayoutName.error = null
                binding.textInputLayoutName.isErrorEnabled = false
            }
        }

        binding.editTextEmailReg.onFocusChangeListener = View.OnFocusChangeListener { _, hasFocus ->
            val email = binding.editTextEmailReg.text.toString().trim()
            if (email.isEmpty() && !hasFocus) {
                binding.textInputLayoutEmailReg.error = "Please enter your email"
            } else if (!Patterns.EMAIL_ADDRESS.matcher(email).matches() && !hasFocus) {
                binding.textInputLayoutEmailReg.error = "Please enter a valid email address"
            } else if (!isEmailError) {
                binding.textInputLayoutEmailReg.error = null
                binding.textInputLayoutEmailReg.isErrorEnabled = false
            }
        }

        binding.editTextPasswordReg.onFocusChangeListener = View.OnFocusChangeListener { _, hasFocus ->
            if (binding.editTextPasswordReg.text.toString().isEmpty() && !hasFocus){
                binding.textInputLayoutPasswordReg.error = "Please enter your password"
            } else {
                binding.textInputLayoutPasswordReg.error = null
                binding.textInputLayoutPasswordReg.isErrorEnabled = false
            }
        }

        binding.editTextRepeatPasswordReg.onFocusChangeListener = View.OnFocusChangeListener { _, hasFocus ->
            val password = binding.editTextPasswordReg.text.toString()
            val repeatPassword = binding.editTextRepeatPasswordReg.text.toString()
            if (!hasFocus && repeatPassword.isEmpty()) {
                binding.textInputLayoutRepeatPasswordReg.error = "Please confirm your password"
            } else if (repeatPassword.isNotEmpty() && password != repeatPassword) {
                binding.textInputLayoutRepeatPasswordReg.error = "Password does not match"
            } else {
                binding.textInputLayoutRepeatPasswordReg.error = null
                binding.textInputLayoutRepeatPasswordReg.isErrorEnabled = false
            }
        }
    }
}