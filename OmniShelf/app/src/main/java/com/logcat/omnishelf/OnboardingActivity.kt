package com.logcat.omnishelf

import android.os.Bundle
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.get
import androidx.fragment.app.Fragment
import androidx.viewpager2.widget.ViewPager2
import com.logcat.omnishelf.databinding.ActivityOnboardingBinding

class OnboardingActivity : AppCompatActivity() {
    private lateinit var binding: ActivityOnboardingBinding
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityOnboardingBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // prepare fragments
        val fragments = ArrayList<Fragment>()
        fragments.add(OnboardingPage1Fragment())
        fragments.add(OnboardingPage2Fragment())
        fragments.add(OnboardingPage3Fragment())

        //setup viewpager
        binding.viewPager.adapter = OnboardingViewPagerAdapter(fragments, this)

        // handle viewpager
        binding.viewPager.registerOnPageChangeCallback(
            object : ViewPager2.OnPageChangeCallback()   {
                override fun onPageSelected(position: Int) {
//                    val itemId = binding.bottomNav.menu[position].itemId
//                    binding.bottomNav.selectedItemId = itemId
                }
            }
        )
    }
}