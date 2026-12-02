package com.logcat.omnishelf

import android.os.Bundle
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import com.logcat.omnishelf.databinding.ActivityChangePasswordBinding
import com.logcat.omnishelf.databinding.ActivityEditProfileBinding

class ChangePasswordActivity : AppCompatActivity() {
    private lateinit var binding: ActivityChangePasswordBinding
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityChangePasswordBinding.inflate(layoutInflater)
        setContentView(binding.root)
    }

    override fun onResume() {
        super.onResume()
        binding.btnBackChangePassword.setOnClickListener {
            finish()
        }
        binding.btnSavePassword.setOnClickListener {

        }
    }
}