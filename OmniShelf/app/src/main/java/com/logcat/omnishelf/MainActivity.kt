package com.logcat.omnishelf

import android.os.Bundle
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.get
import androidx.fragment.app.Fragment
import androidx.viewpager2.widget.ViewPager2
import com.logcat.omnishelf.databinding.ActivityMainBinding

class MainActivity : AppCompatActivity() {
    private lateinit var binding: ActivityMainBinding
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityMainBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // Prepare Fragment
        val fragments = ArrayList<Fragment>()
        fragments.add(ExploreFragment())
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
            }else if(it.itemId == R.id.itemMyShelf){
                binding.viewPager.currentItem = 1
                true
            }else if (it.itemId == R.id.itemCommunity){
                binding.viewPager.currentItem = 2
                true
            }else{
                binding.viewPager.currentItem = 3
                true
            }
        }
    }
}