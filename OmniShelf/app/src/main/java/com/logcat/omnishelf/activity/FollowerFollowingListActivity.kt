package com.logcat.omnishelf.activity

import android.R
import android.os.Bundle
import android.util.Log
import android.view.MenuItem
import androidx.appcompat.app.AppCompatActivity
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.RequestQueue
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.logcat.omnishelf.classes.UserProfile
import com.logcat.omnishelf.adapter.PeopleAdapter
import com.logcat.omnishelf.databinding.ActivityFollowerFollowingListBinding
import org.json.JSONObject

class FollowerFollowingListActivity : AppCompatActivity() {
    private lateinit var binding: ActivityFollowerFollowingListBinding
    private lateinit var q: RequestQueue
    private var users = ArrayList<UserProfile>()
    private var profileId: Int = -1
    private var type: String = ""

    fun updateList() {
        val lm = LinearLayoutManager(this)
        with(binding.recViewUsers) {
            layoutManager = lm
            setHasFixedSize(true)
            adapter = PeopleAdapter(users)
        }
    }

    fun loadFollowersOrFollowings() {
        users.clear()

        var url = ""
        if (type == "followers") {
            url = "http://70.153.25.84/omnishelf/get_followers.php?id_user=$profileId&type=followers"
        }
        else if (type == "following") {
            url = "http://70.153.25.84/omnishelf/get_followers.php?id_user=$profileId&type=following"
        }
        if (url != "") {
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        for(i in 0 until data.length()) {
                            val userObj = data.getJSONObject(i)
                            val user = UserProfile(
                                userObj.getInt("id"),
                                userObj.getString("username"),
                                userObj.getString("name"),
                                userObj.getString("avatar_url"),
                                userObj.getString("bio")
                            )
                            users.add(user)
                        }
                        updateList()
                        Log.d("apiresult", users.toString())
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
        binding = ActivityFollowerFollowingListBinding.inflate(layoutInflater)
        setContentView(binding.root)

        q = Volley.newRequestQueue(this)

        // ambil intent extra
        profileId = intent.getIntExtra("profile_id", -1)
        type = intent.getStringExtra("type") ?: ""

        // ambil data collection tsb
        loadFollowersOrFollowings()

        setSupportActionBar(binding.toolbar)
        if (type == "followers") {
            supportActionBar?.title = "Follower"
        }
        else if (type == "following") {
            supportActionBar?.title = "Following"
        }
        supportActionBar?.setDisplayHomeAsUpEnabled(true)
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        when(item.itemId) {
            R.id.home -> onBackPressed()
        }
        return true
    }
}