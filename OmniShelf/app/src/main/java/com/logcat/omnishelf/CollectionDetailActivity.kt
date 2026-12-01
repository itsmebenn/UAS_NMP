package com.logcat.omnishelf

import android.content.Context
import android.content.SharedPreferences
import android.os.Bundle
import android.util.Log
import android.view.Menu
import android.view.MenuItem
import android.view.View
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.android.material.snackbar.Snackbar
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.databinding.ActivityCollectionDetailBinding
import org.json.JSONObject

class CollectionDetailActivity : AppCompatActivity() {
    private lateinit var binding: ActivityCollectionDetailBinding
    private var userId: Int = -1
    private var collectionId: Int = -1
    private var status: String = ""

    fun loadCollectionDetail() {
        if (status == "wishlist" || status == "in_progress" || status == "finished") {
            binding.txtCollectionDescription.visibility = View.GONE

            // isi data saat ini
            var q = Volley.newRequestQueue(this)
            var url =
                "http://70.153.25.84/omnishelf/get_shelf.php?user_id=$userId&viewer_id=$userId&status=$status&show_extended=true"
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        val sType = object : TypeToken<List<Shelf>>() {}.type
                        val shelf = Gson().fromJson(data.toString(), sType) as ArrayList<Shelf>

                        if (shelf[0].status == "wishlist") {
                            binding.txtCollectionTitle.text = "Wishlist"
                        }
                        else if (shelf[0].status == "in_progress") {
                            binding.txtCollectionTitle.text = "In Progress"
                        }
                        else if (shelf[0].status == "finished") {
                            binding.txtCollectionTitle.text = "Finished"
                        }

                        var visibility = ""
                        if (shelf[0].visibility == "private") {
                            visibility = "Private"
                        }
                        else {
                            visibility = "Public"
                        }
                        binding.txtCollectionNumItems.text = shelf[0].item_count.toString() + " items | " + visibility

                        Log.d("apiresult", shelf.toString())
                    }
                },
                {
                    Log.e("apiresult", it.message.toString())
                })
            q.add(stringRequest)
        }
        else if (status == "-") {
            // isi data saat ini
            var q = Volley.newRequestQueue(this)
            var url =
                "http://70.153.25.84/omnishelf/get_collection.php?id=$collectionId&user_id=$userId&viewer_id=$userId&show_extended=true"
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        val sType = object : TypeToken<List<Collection>>() {}.type
                        val collection =
                            Gson().fromJson(data.toString(), sType) as ArrayList<Collection>

                        binding.txtCollectionTitle.text = collection[0].name
                        var visibility = ""
                        if (collection[0].visibility == "private") {
                            visibility = "Private"
                        }
                        else {
                            visibility = "Public"
                        }
                        binding.txtCollectionNumItems.text = collection[0].item_count.toString() + " items | " + visibility
                        binding.txtCollectionDescription.text = collection[0].description

                        Log.d("apiresult", collection.toString())
                    }
                },
                {
                    Log.e("apiresult", it.message.toString())
                })
            q.add(stringRequest)
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityCollectionDetailBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = ""
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        // ambil id user yang login saat ini
        val sharedFile = packageName
        val shared: SharedPreferences = getSharedPreferences(sharedFile, Context.MODE_PRIVATE)
        userId = shared.getInt("idUserLogin", -1)

        // ambil intent extra
        collectionId = intent.getIntExtra("collection_id", -1)
        status = intent.getStringExtra("status") ?: ""

        // ambil data collection tsb
        loadCollectionDetail()
    }

    override fun onCreateOptionsMenu(menu: Menu?): Boolean {
        menuInflater.inflate(R.menu.collection_detail_toolbar_menu, menu)
        if (status == "wishlist" || status == "in_progress" || status == "finished") {
            menu?.findItem(R.id.itemDelete)?.isVisible = false
        }
        return true
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when(item.itemId) {
            R.id.itemEdit ->
                EditCollectionFragment.newInstance(collectionId, status).show(supportFragmentManager, "newCollection")
            R.id.itemDelete ->
                DeleteCollectionFragment.newInstance(collectionId).show(supportFragmentManager, "deleteCollection")
            android.R.id.home -> onBackPressed()
        }
        return true

    }
}