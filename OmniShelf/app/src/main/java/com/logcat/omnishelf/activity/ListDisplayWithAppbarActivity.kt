package com.logcat.omnishelf.activity

import android.graphics.Color
import android.graphics.ColorMatrix
import android.graphics.ColorMatrixColorFilter
import android.os.Bundle
import android.util.Log
import android.view.Menu
import android.view.MenuItem
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.GridLayoutManager
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.classes.CuratedList
import com.logcat.omnishelf.classes.MediaItem
import com.logcat.omnishelf.R
import com.logcat.omnishelf.adapter.MediaAdapter
import com.logcat.omnishelf.databinding.ActivityListDisplayWithAppbarBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject

class ListDisplayWithAppbarActivity : AppCompatActivity() {
    private lateinit var binding: ActivityListDisplayWithAppbarBinding
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityListDisplayWithAppbarBinding.inflate(layoutInflater)
        setContentView(binding.root)

        var objCurList: CuratedList
        var title = ""
        val curListId = intent.getIntExtra("curListId", -1)

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = ""

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)


        // Mengubah warna background toolbar & icon saat di-scroll (CARA TAMBAHAN)
        binding.nestedScrollView.setOnScrollChangeListener { _, _, scrollY, _, _ ->
            val threshold = 500 // Ambang batas piksel saat scroll melewati header
            val isPastHeader = scrollY > threshold

            if (isPastHeader) {
                binding.toolbar.setBackgroundColor(getColor(R.color.md_theme_surface))
                supportActionBar?.title = title
            } else {
                binding.toolbar.setBackgroundColor(Color.TRANSPARENT)
                supportActionBar?.title = ""
            }

            updateToolbarIconColors(isPastHeader)
        }

        // get all genre from db
        val q = Volley.newRequestQueue(this)
        val url = "http://70.153.25.84/omnishelf/get_curated_list.php?id=$curListId&show_extended=true&list_sort_by=title"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            { response ->
                try {
                    val obj = JSONObject(response)
                    if (obj.getString("status") == "SUCCESS") {

                        val data = obj.getJSONArray("data").getJSONObject(0)
                        val sType = object : TypeToken<CuratedList>() {}.type
                        objCurList = Gson().fromJson(data.toString(), sType) as CuratedList

                        binding.recItems.layoutManager = GridLayoutManager(this, 3)
                        binding.recItems.setHasFixedSize(true) // untuk tinggi kartunya yang sama semua. aktifkan biar performanya lebih bagus
                        binding.recItems.adapter =
                            MediaAdapter(objCurList.items ?: ArrayList<MediaItem>())

                        title = objCurList.title
                        binding.txtDescription.text = objCurList.description

                        Picasso.get().load(objCurList.items?.get(0)?.banner_url).into(binding.imgHeader)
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

                        binding.txtTitle.setText(objCurList.title)
                        Log.d("apiresult",objCurList.toString())

                    } else {

                    }
                } catch (e: Exception) {

                }
            },
            { error ->
                Log.d("apiresult", error.message.toString())

            }
        )
        q.add(stringRequest)

    }

    private var toolbarMenu: Menu? = null

    override fun onCreateOptionsMenu(menu: Menu?): Boolean {
//        menuInflater.inflate(R.menu.mediadetail_toolbar_menu, menu)
//        toolbarMenu = menu
        updateToolbarIconColors(binding.nestedScrollView.scrollY > 600)
        return true
    }

    private fun updateToolbarIconColors(isPastHeader: Boolean) {
        val color = if (isPastHeader) {
            getColor(R.color.md_theme_onSurface)
        } else {
            Color.WHITE
        }
        binding.toolbar.navigationIcon?.setTint(color)
        toolbarMenu?.findItem(R.id.itemShare)?.icon?.setTint(color)
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when (item.itemId) {
            android.R.id.home -> onBackPressed()
        }
        return true
    }

}