package com.logcat.omnishelf.fragment

import android.content.Context
import android.content.Intent
import android.os.Bundle
import android.util.Log
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.viewpager2.widget.ViewPager2
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.android.material.tabs.TabLayout
import com.logcat.omnishelf.activity.EditProfileActivity
import com.logcat.omnishelf.activity.FollowerFollowingListActivity
import com.logcat.omnishelf.classes.Review
import com.logcat.omnishelf.databinding.FragmentProfileBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject

// TODO: Rename parameter arguments, choose names that match
// the fragment initialization parameters, e.g. ARG_ITEM_NUMBER
private const val ARG_PARAM1 = "param1"
private const val ARG_PARAM2 = "param2"

/**
 * A simple [Fragment] subclass.
 * Use the [ProfileFragment.newInstance] factory method to
 * create an instance of this fragment.
 */
class ProfileFragment : Fragment() {
    private lateinit var binding: FragmentProfileBinding

    private var param1: String? = null
    private var param2: String? = null
    private var reviews = ArrayList<Review>()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        arguments?.let {
            param1 = it.getString(ARG_PARAM1)
            param2 = it.getString(ARG_PARAM2)
        }
    }

    private var id: Int = -1

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
//        showprofile()
        val context = requireContext()
        val shared = context.getSharedPreferences(context.packageName, Context.MODE_PRIVATE)
        id = shared.getInt("idUserLogin", -1)
        binding.btnEditProfile.setOnClickListener {
            val intent = Intent(requireContext(), EditProfileActivity::class.java)
            startActivity(intent)
        }

        binding.linearLayoutFollowers.setOnClickListener {
            val intent = Intent(requireContext(), FollowerFollowingListActivity::class.java)
            intent.putExtra("profile_id", id)
            intent.putExtra("type", "followers")
            startActivity(intent)
        }

        binding.linearLayoutFollowing.setOnClickListener {
            val intent = Intent(requireContext(), FollowerFollowingListActivity::class.java)
            intent.putExtra("profile_id", id)
            intent.putExtra("type", "following")
            startActivity(intent)
        }
    }


    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        binding = FragmentProfileBinding.inflate(inflater, container, false)
//        showprofile()

        val fragments = arrayListOf<Fragment>(UserReviewFragment(), ShelfFragment())
       // binding.viewPagerProfile.adapter = ViewPagerAdapter(this,  fragments)
        return binding.root
    }
    fun showprofile(){
        val context = requireContext()
        val shared = context.getSharedPreferences(context.packageName, Context.MODE_PRIVATE)
        val id = shared.getInt("idUserLogin", -1)

        val q = Volley.newRequestQueue(context)
        val url = "http://70.153.25.84/omnishelf/get_account_detail.php?user_id=$id"
        val stringRequest = StringRequest(
            Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                val userObj = obj.getJSONObject("data")
                val avatarUrl = userObj.getString("avatar_url")

                // 3. Masukkan ke Picasso untuk dimasukkan ke binding.imgProfile
                if (!avatarUrl.isNullOrEmpty()) {
                    Picasso.get()
                        .load(avatarUrl)
                        .fit()
                        .centerCrop()
                        .into(binding.imgProfilePic)
                }
                binding.txtUsername.text = userObj.getString("username")
                binding.txtFollower.text = userObj.getInt("followers_count").toString()
                binding.txtFollowing.text = userObj.getInt("following_count").toString()
                val bioStr = if (!userObj.isNull("bio")) userObj.optString("bio", "").trim() else ""
                if (bioStr.isNotBlank() && bioStr != "null") {
                    binding.txtBio.visibility = View.VISIBLE
                    binding.txtBio.text = bioStr
                } else {
                    binding.txtBio.visibility = View.GONE
                }
            },
            {
                Log.d("apiresult", it.message.toString())
            })
        q.add(stringRequest)
        val fragments = ArrayList<Fragment>()
        fragments.add(UserReviewFragment())
        fragments.add(UserCollectionFragment())
        binding.viewPagerProfile.adapter = ViewPagerAdapterFragment(this, fragments)

        binding.tabLayout.addOnTabSelectedListener(object : TabLayout.OnTabSelectedListener {
            override fun onTabSelected(tab: TabLayout.Tab?) {
               binding.viewPagerProfile.currentItem = tab!!.position
            }
            override fun onTabUnselected(tab: TabLayout.Tab?){ }

            override fun onTabReselected(tab: TabLayout.Tab?) { }

        })
        binding.viewPagerProfile.registerOnPageChangeCallback(
            object: ViewPager2.OnPageChangeCallback(){
                override fun onPageSelected(position: Int) {
                    super.onPageSelected(position)
                    binding.tabLayout.selectTab(binding.tabLayout.getTabAt(position))
                }
            }
        )
    }
    override fun onResume() {
        super.onResume()
        showprofile()
    }
    companion object {
        /**
         * Use this factory method to create a new instance of
         * this fragment using the provided parameters.
         *
         * @param param1 Parameter 1.
         * @param param2 Parameter 2.
         * @return A new instance of fragment ProfileFragment.
         */
        // TODO: Rename and change types and number of parameters
        @JvmStatic
        fun newInstance(param1: String, param2: String) =
            ProfileFragment().apply {
                arguments = Bundle().apply {
                    putString(ARG_PARAM1, param1)
                    putString(ARG_PARAM2, param2)
                }
            }
    }
}