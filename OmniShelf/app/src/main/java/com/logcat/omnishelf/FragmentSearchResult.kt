package com.logcat.omnishelf

import android.content.Context
import android.os.Bundle
import android.text.Editable
import android.text.TextWatcher
import android.util.Log
import android.view.KeyEvent
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.view.inputmethod.InputMethodManager
import android.widget.Toast
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.databinding.FragmentSearchResultBinding
import org.json.JSONObject


class FragmentSearchResult : Fragment() {
    private lateinit var binding: FragmentSearchResultBinding
    private var mediaSearchResult: ArrayList<MediaItem> = ArrayList<MediaItem>()
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        arguments?.let {

        }
    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
       binding = FragmentSearchResultBinding.inflate(inflater, container, false)
        return binding.root
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)
//        binding.constraintLayoutFilter.visibility = View.GONE
        binding.constraintLayoutSearchResult.visibility = View.GONE
        // Tombol Back di pojok kiri atas
//        binding.btnBack.setOnClickListener {
//            hideKeyboard()
//            parentFragmentManager.popBackStack()
//        }
//
//        // Auto-focus dan langsung buka keyboard
        binding.editTextSearch.requestFocus()
        binding.editTextSearch.postDelayed({
              if (isAdded) {
                  val imm = requireContext().getSystemService(Context.INPUT_METHOD_SERVICE) as InputMethodManager
                  imm.showSoftInput(binding.editTextSearch, InputMethodManager.SHOW_IMPLICIT)
              }
          }, 150)
//
//        // Jalankan pencarian saat tombol Search di keyboard ditekan
        binding.editTextSearch.addTextChangedListener(object: TextWatcher {
            override fun beforeTextChanged(s: CharSequence?, start: Int, count: Int, after: Int) {
            }

            override fun onTextChanged(s: CharSequence?, start: Int, before: Int, count: Int) {
            }

            override fun afterTextChanged(s: Editable?) {
                if (s.toString().isNotEmpty()){
                    binding.txtSearchLabel.visibility = View.GONE
                    binding.constraintLayoutSearchResult.visibility = View.VISIBLE

                    binding.txtSearchTitle.setText("Search result for \"" + s.toString() + "\":")
                    mediaSearchResult.clear()
                    // query in here
                    val q = Volley.newRequestQueue(requireContext())
                    val url = "http://70.153.25.84/omnishelf/get_media.php?sort_by=title&show_extended=false&search=${binding.editTextSearch.text.toString()}"
                    val stringRequest = StringRequest(
                        Request.Method.GET, url,
                        {
                            Log.d("apiresult", it)
                            val obj = JSONObject(it)
                            if (obj.getString("status") == "SUCCESS") {
                                //berhasil
                                val data = obj.getJSONArray("data")
                                //proses gson
                                val sType = object : TypeToken<List<MediaItem>>() { }.type
                                mediaSearchResult = Gson().fromJson(data.toString(), sType) as
                                        ArrayList<MediaItem>
                                Log.d("apiresult", mediaSearchResult.toString())
                                setupMovieList()
                            } else {
                                if (obj.getString("message") == "No data found") {
                                    binding.txtSearchLabel.text = "No media found."
                                    binding.txtSearchLabel.visibility = View.VISIBLE
                                    binding.constraintLayoutSearchResult.visibility = View.GONE
                                }
                            }
                        },
                        {
                            Log.d("apiresult", it.message.toString())
                        }
                    )
                    q.add(stringRequest)
                } else {
                    binding.txtSearchLabel.visibility = View.VISIBLE
                    binding.constraintLayoutSearchResult.visibility = View.GONE
                }
            }
        })

        binding.editTextSearch.setOnKeyListener { v, keyCode, event ->
            if(keyCode == KeyEvent.KEYCODE_ENTER) {
                hideKeyboard()
                binding.editTextSearch.clearFocus()
            }
            // fix the backspace bug
            if (keyCode == KeyEvent.KEYCODE_DEL) {
                binding.editTextSearch.setText(binding.editTextSearch.text.toString().dropLast(1))
                binding.editTextSearch.setSelection(binding.editTextSearch.text?.length ?: 0)
            }

            true
        }

    }

    private fun searchMediaApi(keyword: String) {
        // Panggil Volley ke endpoint search lalu pasang hasilnya ke recSearchResults
    }

    private fun hideKeyboard() {
        val imm = requireContext().getSystemService(Context.INPUT_METHOD_SERVICE) as InputMethodManager
        imm.hideSoftInputFromWindow(binding.editTextSearch.windowToken, 0)
        binding.editTextSearch.clearFocus()
    }
    private fun setupMovieList(){
        val lm = LinearLayoutManager(requireContext(), LinearLayoutManager.VERTICAL, false)
        binding.recSearchResult.layoutManager = lm
        binding.recSearchResult.setHasFixedSize(true)
        binding.recSearchResult.adapter = SearchResultAdapter(mediaSearchResult)
    }

    override fun onDestroyView() {
        hideKeyboard()
        super.onDestroyView()
    }

    companion object {
        @JvmStatic
        fun newInstance(param1: String, param2: String) =
            FragmentSearchResult().apply {
                arguments = Bundle().apply {
                }
            }
    }
}