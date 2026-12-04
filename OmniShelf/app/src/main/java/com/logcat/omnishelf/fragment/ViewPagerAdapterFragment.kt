package com.logcat.omnishelf.fragment

import androidx.fragment.app.Fragment
import androidx.viewpager2.adapter.FragmentStateAdapter

class ViewPagerAdapterFragment(val fragment: Fragment, val fragments: ArrayList<Fragment>):
    FragmentStateAdapter(fragment) {
    override fun createFragment(position: Int): Fragment {
        return fragments[position]
    }

    override fun getItemCount() = fragments.size

}