package com.logcat.omnishelf

import android.content.Context
import android.content.SharedPreferences
import android.os.Bundle
import android.util.Log
import android.view.KeyEvent
import android.view.View
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.widget.doAfterTextChanged
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.databinding.ActivitySearchPeopleBinding
import org.json.JSONObject

class SearchPeopleActivity : AppCompatActivity() {
    private lateinit var binding: ActivitySearchPeopleBinding
    private var userId: Int = -1
    private var people = ArrayList<UserProfile>()
    private var searchInput: String = ""

    fun updateList() {
        val lm = LinearLayoutManager(this)
        with(binding.recViewPeople) {
            layoutManager = lm
            setHasFixedSize(true)
            adapter = PeopleAdapter(people)
        }
    }

    fun loadPeople() {
        if (searchInput == "") {
            people.clear()
            updateList()
            binding.txtNotFound.visibility = View.GONE
        }
        else {
            var q = Volley.newRequestQueue(this)
            // limit hasil search 20 teratas
            var url = "http://70.153.25.84/omnishelf/get_profile.php?search=$searchInput&limit=20"
            var stringRequest = StringRequest(
                Request.Method.GET,
                url,
                {
                    Log.d("apiresult", it)
                    val obj = JSONObject(it)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")

                        val sType = object: TypeToken<List<UserProfile>>() {}.type
                        people = Gson().fromJson(data.toString(), sType) as ArrayList<UserProfile>

                        binding.txtNotFound.visibility = View.GONE
                        updateList()
                        Log.d("apiresult", people.toString())
                    }
                    else {
                        if (obj.getString("message") == "No data found") {
                            people.clear()
                            updateList()
                            binding.txtNotFound.visibility = View.VISIBLE
                        }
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
        binding = ActivitySearchPeopleBinding.inflate(layoutInflater)
        setContentView(binding.root)

        // ambil id user yang login saat ini
        val sharedFile = packageName
        val shared: SharedPreferences = getSharedPreferences(sharedFile, Context.MODE_PRIVATE)
        userId = shared.getInt("idUserLogin", -1)

        // ketika pertama buka, arahkan editText menjadi fokus agar keyboard langsung muncul
        binding.editTextSearch.requestFocus()

        // default sembunyikan tombol X dan txtNotFound
        binding.btnClear.visibility = View.GONE
        binding.txtNotFound.visibility = View.GONE

        // kalau input tidak kosong, tampilkan btnClear utk clear input
        binding.editTextSearch.doAfterTextChanged {
            searchInput = binding.editTextSearch.text.toString()
            if (!searchInput.isNullOrBlank()) {
                binding.btnClear.visibility = View.VISIBLE
                loadPeople()
            }
            else {
                binding.btnClear.visibility = View.GONE
                loadPeople()
            }
        }

        binding.btnClear.setOnClickListener {
            binding.editTextSearch.setText("")
        }

        binding.btnCancel.setOnClickListener {
            CommunityFragment.needRefresh = false
            finish()
        }
    }
}