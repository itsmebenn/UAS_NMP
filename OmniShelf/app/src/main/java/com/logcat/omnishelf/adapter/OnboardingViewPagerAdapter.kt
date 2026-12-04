package com.logcat.omnishelf.adapter

import androidx.appcompat.app.AppCompatActivity
import androidx.fragment.app.Fragment
import androidx.viewpager2.adapter.FragmentStateAdapter

class OnboardingViewPagerAdapter(val fragments: ArrayList<Fragment>, val activity: AppCompatActivity):
    FragmentStateAdapter(activity) {
    override fun createFragment(position: Int): Fragment {
        return fragments[position]
    }

    override fun getItemCount() = fragments.size
}