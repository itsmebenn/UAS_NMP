package com.logcat.omnishelf

import android.content.Intent
import android.content.SharedPreferences
import android.os.Bundle
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.databinding.ActivitySettingBinding

class SettingActivity : AppCompatActivity() {
    private lateinit var binding: ActivitySettingBinding
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivitySettingBinding.inflate(layoutInflater)
        setContentView(binding.root)


    }

    override fun onResume() {
        super.onResume()
        val iduser = intent.getIntExtra("iduser", -1)

        binding.btnBackEditProfile.setOnClickListener {
            finish()
        }
        binding.btnEditAccDet.setOnClickListener {
            //arahkan ke activity edit detail
            val intent = Intent(this, EditDetailProfileActivity::class.java)
            startActivity(intent)
        }
        binding.btnChangePass.setOnClickListener {
            //arahkan ke activity change pw
            val intent = Intent(this,ChangePasswordActivity::class.java)
            startActivity(intent)
        }
        binding.btnSignOut.setOnClickListener {
            //konfirmasi sebelum log out
            val builder = AlertDialog.Builder(this)
            builder.setTitle("Sign Out")
            builder.setMessage("Are you sure?")
            builder.setNegativeButton("Cancel"){ dialog, _ ->
                dialog.dismiss()
            }
            builder.setPositiveButton("Sign Out"){dialog, _ ->
               val shared = this.getSharedPreferences(this.packageName, MODE_PRIVATE)
                val editor: SharedPreferences.Editor = shared.edit()
                editor.putBoolean("isLoggedIn", false)
                editor.remove("idUserLogin")
                editor.apply()
                val intent = Intent(this, LoginActivity::class.java)
                startActivity(intent)
            }
            builder.create().show()
        }
        binding.btnDeleteAccount.setOnClickListener {
            //konfirmasi sebelum delete
            val builder = AlertDialog.Builder(this)
            builder.setTitle("Are you sure you want to delete this account?")
            builder.setMessage("All of the data will be deleted")
            builder.setNegativeButton("Cancel"){ dialog, _ ->
                dialog.dismiss()
            }
            builder.setPositiveButton("Delete"){dialog, _ ->
                val q = Volley.newRequestQueue(this)
                val url = "http://70.153.25.84/omnishelf/delete_account.php?user_id=$iduser"
            }

        }
    }
}