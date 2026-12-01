package com.logcat.omnishelf

import android.content.Intent
import android.graphics.ColorMatrix
import android.graphics.ColorMatrixColorFilter
import android.os.Bundle
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import com.logcat.omnishelf.databinding.ActivityListDisplayWithAppbarBinding
import com.squareup.picasso.Picasso

class ListDisplayWithAppbarActivity : AppCompatActivity() {
    private lateinit var binding: ActivityListDisplayWithAppbarBinding
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityListDisplayWithAppbarBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = ""

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        // Mengubah warna background toolbar & icon saat di-scroll (CARA TAMBAHAN)
        binding.nestedScrollView.setOnScrollChangeListener { _, _, scrollY, _, _ ->
            val threshold = 600 // Ambang batas piksel saat scroll melewati header
            val isPastHeader = scrollY > threshold

            if (isPastHeader) {
                binding.toolbar.setBackgroundColor(getColor(R.color.md_theme_surface))
            } else {
                binding.toolbar.setBackgroundColor(android.graphics.Color.TRANSPARENT)
            }

//            if (scrollY > 1200) {
//                supportActionBar?.title = selectedMedia.title
//            } else {
//                supportActionBar?.title = ""
//            }

//            updateToolbarIconColors(isPastHeader)
        }

        Picasso.get().load("http://70.153.25.84/omnishelf/assets/banner/134_avengers_doomsday_banner.jpg").into(binding.imgHeader)
        val cm = ColorMatrix().apply {
            setSaturation(0.8f)
            val scale = 0.5f
            val brightnessMatrix = ColorMatrix().apply {
                setScale(scale, scale, scale, 1f)
            }
            postConcat(brightnessMatrix)
        }
        val cf = ColorMatrixColorFilter(cm)
        binding.imgHeader.colorFilter = cf

        binding.button.setOnClickListener {
            val intent = Intent(this, MainActivity::class.java)
            startActivity(intent)
        }
    }
}