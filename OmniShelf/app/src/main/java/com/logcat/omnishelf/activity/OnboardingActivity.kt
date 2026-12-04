package com.logcat.omnishelf.activity

import android.os.Bundle
import android.view.View
import androidx.appcompat.app.AppCompatActivity
import androidx.fragment.app.Fragment
import androidx.viewpager2.widget.ViewPager2
import com.logcat.omnishelf.fragment.OnboardingPage1Fragment
import com.logcat.omnishelf.fragment.OnboardingPage2Fragment
import com.logcat.omnishelf.fragment.OnboardingPage3Fragment
import com.logcat.omnishelf.R
import com.logcat.omnishelf.adapter.OnboardingViewPagerAdapter
import com.logcat.omnishelf.databinding.ActivityOnboardingBinding

class OnboardingActivity : AppCompatActivity() {
    private lateinit var binding: ActivityOnboardingBinding

    private fun updateDots(position: Int) {
        val dots = listOf(binding.dot1, binding.dot2, binding.dot3)
        for (i in dots.indices) {
            if (i == position) {
                dots[i].setImageResource(R.drawable.dot_selected)
            } else {
                dots[i].setImageResource(R.drawable.dot_default)
            }
        }

        // Tampilkan/Sembunyikan tombol berdasarkan halaman aktif
        binding.btnPrev.visibility = if (position == 0) View.INVISIBLE else View.VISIBLE

        if (position == 2) {
            // Halaman terakhir (Onboarding Page 3)
            binding.btnNext.visibility = View.GONE
            binding.btnPrev.visibility = View.GONE
            binding.btnSkip.visibility = View.GONE
            binding.dotsContainer.visibility = View.GONE
        } else {
            binding.btnNext.visibility = View.VISIBLE
            binding.btnSkip.visibility = View.VISIBLE
            binding.dotsContainer.visibility = View.VISIBLE
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityOnboardingBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // Prepare fragments
        val fragments = ArrayList<Fragment>()
        fragments.add(OnboardingPage1Fragment())
        fragments.add(OnboardingPage2Fragment())
        fragments.add(OnboardingPage3Fragment())

        // Setup viewpager & matikan swipe manual
        binding.viewPager.adapter = OnboardingViewPagerAdapter(fragments, this)
        binding.viewPager.isUserInputEnabled = false

        // Render dot awal untuk halaman pertama (index 0)
        updateDots(0)

        // Handle viewpager page change
        binding.viewPager.registerOnPageChangeCallback(
            object : ViewPager2.OnPageChangeCallback() {
                override fun onPageSelected(position: Int) {
                    updateDots(position)
                }
            }
        )

        // Handle tombol Next, Prev, & Skip
        binding.btnNext.setOnClickListener {
            if (binding.viewPager.currentItem < fragments.size - 1) {
                binding.viewPager.currentItem += 1
            }
        }

        binding.btnPrev.setOnClickListener {
            if (binding.viewPager.currentItem > 0) {
                binding.viewPager.currentItem -= 1
            }
        }

        binding.btnSkip.setOnClickListener {
            // Lompat langsung ke halaman terakhir (Page 3)
            binding.viewPager.currentItem = fragments.size - 1
        }
    }
}