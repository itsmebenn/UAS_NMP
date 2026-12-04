package com.logcat.omnishelf.activity

import android.content.Intent
import android.content.SharedPreferences
import android.content.res.ColorStateList
import android.graphics.Color
import android.os.Bundle
import android.util.Log
import android.view.MenuItem
import android.view.View
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import androidx.viewpager2.widget.ViewPager2
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.android.material.button.MaterialButton
import com.google.android.material.tabs.TabLayout
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.R
import com.logcat.omnishelf.fragment.UserCollectionFragment
import com.logcat.omnishelf.classes.UserProfile
import com.logcat.omnishelf.fragment.UserReviewFragment
import com.logcat.omnishelf.adapter.ViewPagerAdapter
import com.logcat.omnishelf.databinding.ActivityOthersProfileBinding
import com.squareup.picasso.Picasso
import org.json.JSONObject

class OthersProfileActivity : AppCompatActivity() {
    private lateinit var binding: ActivityOthersProfileBinding

    // data viewer
    private var viewerId: Int = -1
    private var hasFollowing: Boolean = false

    // data profile yang sedang dikunjungi
    private var profileId: Int = -1
    private var username: String = ""
    private lateinit var user: UserProfile
//    private var followers = ArrayList<UserProfile>()
//    private var followings = ArrayList<UserProfile>()

    fun loadData() {
        var q = Volley.newRequestQueue(this)
        var url = "http://70.153.25.84/omnishelf/get_profile.php?id=$profileId"
        var stringRequest = StringRequest(
            Request.Method.GET,
            url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    val data = obj.getJSONArray("data")

                    val sType = object: TypeToken<List<UserProfile>>() {}.type
                    var users = Gson().fromJson(data.toString(), sType) as ArrayList<UserProfile>
                    user = users[0]

                    Log.d("apiresult", users.toString())

                    // isi UI
                    val urlProfile = user.avatar_url
                    Log.d("apiresult", urlProfile.toString())

//                    val builder = Picasso.Builder(this)
//                    builder.listener { picasso, uri, exception -> exception.printStackTrace() }
//                    builder.build().load(urlProfile).into(binding.imgProfile)

                    if (!urlProfile.isNullOrBlank()) {
                        Picasso.get().load(urlProfile).into(binding.imgProfile)
                    }

                    binding.txtName.text = user.name
                    val bio = user.bio?.trim()
                    if (!bio.isNullOrBlank() && bio != "null") {
                        binding.txtBio.visibility = View.VISIBLE
                        binding.txtBio.text = bio
                    } else {
                        binding.txtBio.visibility = View.GONE
                    }
                    binding.txtFollower.text = user.followers_count.toString()
                    binding.txtFollowing.text = user.following_count.toString()

                }
            },
            {
                Log.e("apiresult", it.message.toString())
            })
        q.add(stringRequest)

        // check apakah sudah follow
        var urlCheckFollow = "http://70.153.25.84/omnishelf/check_follow.php?me=$viewerId&other=$profileId"
        var stringRequest2 = StringRequest(
            Request.Method.GET,
            urlCheckFollow,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    val data = obj.getJSONObject("data")
                    hasFollowing = data.getBoolean("is_following")
                    Log.d("apiresult", data.toString())

                    if (hasFollowing) {
                        // ubah tampilan button Follow menjadi Following (outlined button)
                        binding.btnFollow.text = "Following"
                        binding.btnFollow.backgroundTintList = ColorStateList.valueOf(Color.TRANSPARENT)
                        binding.btnFollow.setTextColor(ContextCompat.getColor(this, R.color.md_theme_onSurface))
                        (binding.btnFollow as? MaterialButton)?.apply {
                            strokeWidth = 3
                            strokeColor = ContextCompat.getColorStateList(context, R.color.md_theme_onSurface)
                        }
                    }
                }
            },
            {
                Log.e("apiresult", it.message.toString())
            })
        q.add(stringRequest2)
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityOthersProfileBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // handle agar toolbar diset menjadi action bar
        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = "Edit Account Detail"

        // set home icon menjadi icon back
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        // ambil id user yang login saat ini
        val sharedFile = packageName
        val shared: SharedPreferences = getSharedPreferences(sharedFile, MODE_PRIVATE)
        viewerId = shared.getInt("idUserLogin", -1)

        // ambil intent extra
        profileId = intent.getIntExtra("profile_id", -1)
        username = intent.getStringExtra("username").toString()

        setSupportActionBar(binding.toolbar)
        supportActionBar?.title = username
        supportActionBar?.setDisplayHomeAsUpEnabled(true)

        // simpan warna button default
        val defaultBgTint = binding.btnFollow.backgroundTintList
        val defaultTextColors = binding.btnFollow.textColors

        loadData()

        binding.btnFollow.setOnClickListener {
            if (hasFollowing) {
                val builder = AlertDialog.Builder(this)
                //builder.setTitle("Unfollow")
                builder.setMessage("You have followed this account. Do you want to unfollow?")
                builder.setPositiveButton("Yes") { dialog, _ ->
                    val q = Volley.newRequestQueue(this)
                    val url = "http://70.153.25.84/omnishelf/follow_user.php"
                    val stringRequest = object: StringRequest(
                        Method.POST, url,
                        {
                            Log.d("apiresult", it)
                            val obj = JSONObject(it)
                            if (obj.getString("status") == "SUCCESS") {
                                // ubah data di sini agar sinkron dgn db tanpa load ulang
                                hasFollowing = false
                                user.followers_count--
                                binding.txtFollower.text = user.followers_count.toString()

                                // update button kembali menjadi Follow
                                binding.btnFollow.text = "Follow"
                                binding.btnFollow.backgroundTintList = defaultBgTint
                                binding.btnFollow.setTextColor(defaultTextColors)
                                (binding.btnFollow as? MaterialButton)?.strokeWidth = 0
                            }
                        },
                        { it.printStackTrace() }
                    ){
                        override fun getParams() = hashMapOf(
                            "my_id" to viewerId.toString(),
                            "other_id" to profileId.toString(),
                            "action" to "unfollow"
                        )
                    }
                    q.add(stringRequest)
                    dialog.dismiss()
                }
                builder.setNegativeButton("No") { dialog, _ ->
                    dialog.dismiss()
                }
                builder.create().show()
            }
            else {
                val q = Volley.newRequestQueue(this)
                val url = "http://70.153.25.84/omnishelf/follow_user.php"
                val stringRequest = object: StringRequest(
                    Method.POST, url,
                    {
                        Log.d("apiresult", it)
                        val obj = JSONObject(it)
                        if (obj.getString("status") == "SUCCESS") {
                            // ubah data di sini agar sinkron dgn db tanpa load ulang
                            hasFollowing = true
                            user.followers_count++
                            binding.txtFollower.text = user.followers_count.toString()

                            // ubah tampilan button Follow menjadi Following (outlined button)
                            binding.btnFollow.text = "Following"
                            binding.btnFollow.backgroundTintList = ColorStateList.valueOf(Color.TRANSPARENT)
                            binding.btnFollow.setTextColor(ContextCompat.getColor(this, R.color.md_theme_onSurface))
                            (binding.btnFollow as? MaterialButton)?.apply {
                                strokeWidth = 3
                                strokeColor = ContextCompat.getColorStateList(context, R.color.md_theme_onSurface)
                            }
                        }
                    },
                    { it.printStackTrace() }
                ){
                    override fun getParams() = hashMapOf(
                        "my_id" to viewerId.toString(),
                        "other_id" to profileId.toString(),
                        "action" to "follow"
                    )
                }
                q.add(stringRequest)
            }
        }

        binding.linearLayoutFollower.setOnClickListener {
            val intent = Intent(this, FollowerFollowingListActivity::class.java)
            intent.putExtra("profile_id", profileId)
            intent.putExtra("type", "followers")
            startActivity(intent)
        }

        binding.linearLayoutFollowing.setOnClickListener {
            val intent = Intent(this, FollowerFollowingListActivity::class.java)
            intent.putExtra("profile_id", profileId)
            intent.putExtra("type", "following")
            startActivity(intent)
        }
    }

    override fun onResume() {
        super.onResume()
        val fragments = ArrayList<Fragment>()
        fragments.add(UserReviewFragment.newInstance(profileId))
        fragments.add(UserCollectionFragment.newInstance(profileId))
        binding.viewPagerProfile.adapter = ViewPagerAdapter(this, fragments)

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

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when(item.itemId) {
            android.R.id.home -> onBackPressed()
        }
        return true
    }
}