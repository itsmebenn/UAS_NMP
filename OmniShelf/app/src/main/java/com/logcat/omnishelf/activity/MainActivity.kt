package com.logcat.omnishelf.activity

import android.content.Intent
import android.os.Bundle
import android.util.Log
import android.view.Menu
import android.view.MenuItem
import android.view.View
import androidx.activity.OnBackPressedCallback
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.res.ResourcesCompat
import androidx.core.view.get
import androidx.fragment.app.Fragment
import androidx.viewpager2.widget.ViewPager2
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.fragment.CommunityFragment
import com.logcat.omnishelf.fragment.ExploreFragment
import com.logcat.omnishelf.fragment.ProfileFragment
import com.logcat.omnishelf.R
import com.logcat.omnishelf.fragment.SearchFragment
import com.logcat.omnishelf.fragment.ShelfFragment
import com.logcat.omnishelf.adapter.ViewPagerAdapter
import com.logcat.omnishelf.databinding.ActivityMainBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject

class MainActivity : AppCompatActivity() {
    private lateinit var binding: ActivityMainBinding
    private val tabHistory = ArrayDeque<Int>()
    private var isNavigatingFromHistory = false

    override fun onCreateOptionsMenu(menu: Menu?): Boolean {
        menuInflater.inflate(R.menu.toolbar_menu, menu)
        return true
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when (item.itemId) {
            R.id.itemSearch -> {
                Log.d("MainActivity", "Search button clicked")
            }
            R.id.itemProfile -> {
                Log.d("MainActivity", "Profile button clicked")
            }
        }
        return true
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        //cek login dari shared preferences
        val shared = getSharedPreferences(packageName, MODE_PRIVATE)
        if (!shared.getBoolean("isLoggedIn", false)) {
            val intent = Intent(this, OnboardingActivity::class.java)
            startActivity(intent)
            finish()
            return
        }

        val id = shared.getInt("idUserLogin", -1)

        binding = ActivityMainBinding.inflate(layoutInflater)
        setContentView(binding.root)
        supportActionBar?.title = ""

        binding.btnBack.visibility = View.GONE

        binding.viewPager.isUserInputEnabled = false // Untuk mengatasi scroll yang tabrakan

        // Show User Account Profile
        // query in here
        val q = Volley.newRequestQueue(this)
        val url = "http://70.153.25.84/omnishelf/get_profile.php?id=$id"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                val dataArray = obj.getJSONArray("data")
                if (dataArray.length() > 0) {
                    // 1. Ambil objek user pertama
                    val userObj = dataArray.getJSONObject(0)

                    // 2. Ambil string avatar_url
                    val avatarUrl = userObj.getString("avatar_url")

                    // 3. Masukkan ke Picasso untuk dimasukkan ke binding.imgProfile
                    if (!avatarUrl.isNullOrEmpty()) {
                        Picasso.get()
                            .load(avatarUrl)
                            .into(binding.imgProfile)
                    }
                }
            },
            {
                Log.d("apiresult", it.message.toString())
            }
        )
        q.add(stringRequest)
        // Prepare Fragment
        val fragments = ArrayList<Fragment>()
        fragments.add(ExploreFragment())
        fragments.add(SearchFragment())
        fragments.add(ShelfFragment())
        fragments.add(CommunityFragment())
        fragments.add(ProfileFragment())

        //setup viewpager
        binding.viewPager.adapter = ViewPagerAdapter(this, fragments)

        // Handle Back Button (Perangkat & Tombol Back) (TAMBAHAN)
        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                if (supportFragmentManager.backStackEntryCount > 0) {
                    binding.btnBack.visibility = View.GONE
                    supportFragmentManager.popBackStack()
                    return
                }

                if (tabHistory.isNotEmpty()) {
                    isNavigatingFromHistory = true
                    val previousTab = tabHistory.removeLast()
                    binding.viewPager.currentItem = previousTab
                    isNavigatingFromHistory = false
                    return
                }

                isEnabled = false
                onBackPressedDispatcher.onBackPressed()
            }
        })

        // Track tab history
        binding.viewPager.registerOnPageChangeCallback(
            object: ViewPager2.OnPageChangeCallback() {
                private var lastPosition = 0

                override fun onPageSelected(position: Int) {
                    val itemId = binding.bottomNav.menu[position].itemId
                    binding.bottomNav.selectedItemId = itemId

                    if (!isNavigatingFromHistory && lastPosition != position) {
                        tabHistory.addLast(lastPosition)
                    }
                    lastPosition = position
                }
            }
        )

        // Tombol Search di header langsung pindah ke tab Search (index 1)
        binding.btnSearch.setOnClickListener {
            binding.viewPager.currentItem = 1
        }

        binding.btnSettings.setOnClickListener {
            val intent = Intent(this, SettingActivity::class.java)
            intent.putExtra("iduser", id)
            startActivity(intent)
        }

        //handle bottom nav ketika diklik
        binding.bottomNav.setOnItemSelectedListener { item ->
            val isSearch = item.itemId == R.id.itemSearch
            val isExplore = item.itemId == R.id.itemExplore
            val isProfile = item.itemId == R.id.itemProfile
            val isCommunity = item.itemId == R.id.itemSocial
            val isShelf = item.itemId == R.id.itemMyShelf

            binding.viewPager.currentItem = when (item.itemId) {
                R.id.itemExplore -> 0
                R.id.itemSearch -> 1
                R.id.itemMyShelf -> 2
                R.id.itemSocial -> 3
                else -> 4
            }

            binding.btnSearch.visibility = if (isSearch || isProfile || isShelf || isCommunity) View.GONE else View.VISIBLE
            binding.cardProfile.visibility = if (isExplore) View.VISIBLE else View.GONE
            binding.btnSettings.visibility = if (isProfile) View.VISIBLE else View.GONE
            binding.btnBack.visibility = View.GONE

            binding.txtTitle.text = when{
                isSearch -> "Search"
                isProfile -> "Profile"
                isShelf -> "Shelf"
                isCommunity -> "Social"
                else -> "OmniShelf"
            }
            binding.txtTitle.typeface = ResourcesCompat.getFont(
                this,
                if (!isExplore) R.font.mali_medium else R.font.mali_semibold
            )

            true
        }

        // EDIT by Andrea
        // handle intent yang berasal dari btnBrowseTitle di CollectionDetailActivity jika tidak ada item di dalam koleksi
        val targetTab = intent?.getIntExtra("TARGET_TAB", -1) ?: -1
        if (targetTab != -1) {
            binding.viewPager.currentItem = targetTab
            // Hapus extra supaya tidak loncat lagi ke tab Search saat Activity recreate (mis. rotasi layar)
            intent?.removeExtra("TARGET_TAB")
        }
        // ===

        binding.btnBack.setOnClickListener {
            onBackPressedDispatcher.onBackPressed()
        }
        binding.cardProfile.setOnClickListener {
            binding.viewPager.currentItem = 4
        }
    }
    public fun showBackButton(show: Boolean){
        binding.btnBack.visibility = if (show) View.VISIBLE else View.GONE
    }

    
}