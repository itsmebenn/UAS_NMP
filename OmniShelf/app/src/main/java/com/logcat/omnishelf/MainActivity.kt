package com.logcat.omnishelf

import android.content.Intent
import android.os.Bundle
import android.util.Log
import android.view.Menu
import android.view.MenuItem
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.get
import androidx.fragment.app.Fragment
import androidx.viewpager2.widget.ViewPager2
import com.logcat.omnishelf.databinding.ActivityMainBinding

class MainActivity : AppCompatActivity() {
    private lateinit var binding: ActivityMainBinding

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
            val intent = Intent(this, LoginActivity::class.java)
            startActivity(intent)
            finish()
            return
        }

        val id = intent.getIntExtra("idUserLogin", -1)

        binding = ActivityMainBinding.inflate(layoutInflater)
        setContentView(binding.root)
        supportActionBar?.title = ""

        binding.viewPager.isUserInputEnabled = false

        // Prepare Fragment
        val fragments = ArrayList<Fragment>()
        fragments.add(ExploreFragment())
        fragments.add(SearchFragment())
        fragments.add(ShelfFragment())
        fragments.add(CommunityFragment())
        fragments.add(ProfileFragment())

        //setup viewpager
        binding.viewPager.adapter = ViewPagerAdapter(this, fragments)

        //handle viewpager
        binding.viewPager.registerOnPageChangeCallback(
            object: ViewPager2.OnPageChangeCallback() {
                override fun onPageSelected(position: Int) {
                    val itemId = binding.bottomNav.menu[position].itemId
                    binding.bottomNav.selectedItemId = itemId
                }
            }
        )

        //handle bottom nav ketika diklik
        binding.bottomNav.setOnItemSelectedListener {
            if(it.itemId == R.id.itemExplore){
                binding.viewPager.currentItem = 0
                true
            } else if (it.itemId == R.id.itemSearch){
                binding.viewPager.currentItem = 1
                true
            } else if(it.itemId == R.id.itemMyShelf){
                binding.viewPager.currentItem = 2
                true
            }else if (it.itemId == R.id.itemSocial){
                binding.viewPager.currentItem = 3
                true
            }else{
                binding.viewPager.currentItem = 4
                true
            }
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
    }
}