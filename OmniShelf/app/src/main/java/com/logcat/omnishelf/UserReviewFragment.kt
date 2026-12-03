package com.logcat.omnishelf

import android.content.Context
import android.os.Bundle
import android.util.Log
import androidx.fragment.app.Fragment
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import androidx.recyclerview.widget.LinearLayoutManager
import com.android.volley.Request
import com.android.volley.toolbox.StringRequest
import com.android.volley.toolbox.Volley
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.logcat.omnishelf.databinding.FragmentProfileBinding
import com.logcat.omnishelf.databinding.FragmentUserReviewBinding
import org.json.JSONObject

// TODO: Rename parameter arguments, choose names that match
// the fragment initialization parameters, e.g. ARG_ITEM_NUMBER
private const val ARG_PARAM1 = "param1"
private const val ARG_PARAM2 = "param2"

/**
 * A simple [Fragment] subclass.
 * Use the [UserReviewFragment.newInstance] factory method to
 * create an instance of this fragment.
 */
class UserReviewFragment : Fragment() {
    // TODO: Rename and change types of parameters
    private lateinit var binding: FragmentUserReviewBinding
    private var param1: String? = null
    private var param2: String? = null

    private var reviews = ArrayList<Review>()
    private lateinit var adapter: ReviewAdapter
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        arguments?.let {
            param1 = it.getString(ARG_PARAM1)
            param2 = it.getString(ARG_PARAM2)
        }

    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        binding = FragmentUserReviewBinding.inflate(inflater, container, false)
        return binding.root

    }
    fun getUserReviews(){
        val context = requireContext()
        val shared = context.getSharedPreferences(context.packageName, Context.MODE_PRIVATE)
        val id = shared.getInt("idUserLogin", -1)

        val q = Volley.newRequestQueue(requireContext())
        val url = "http://70.153.25.84/omnishelf/get_reviews.php?id_user=$id"
        val stringReq = StringRequest(Request.Method.GET, url,
            {
                Log.d("apiresult", it)
                val obj = JSONObject(it)
                if(obj.getString("status") == "SUCCESS"){
                    val data = obj.getJSONArray("data")
                    val sType = object: TypeToken<List<Review>>() {}.type
                    val userReviews = Gson().fromJson(data.toString(), sType) as ArrayList<Review>
                    for(i in 0 until userReviews.size){
                        reviews.add(userReviews[i])
                        adapter.notifyDataSetChanged()
                    }
                }
            },{
                Log.d("apiresult", it.message.toString())
            })

        q.add(stringReq)
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        adapter = ReviewAdapter(reviews)
        binding.recUserReview.layoutManager = LinearLayoutManager(requireContext())
        binding.recUserReview.adapter = adapter
        Log.d("isi reviews", reviews.toString())
        getUserReviews()
    }
    override fun onResume() {
        super.onResume()


    }
    companion object {
        /**
         * Use this factory method to create a new instance of
         * this fragment using the provided parameters.
         *
         * @param param1 Parameter 1.
         * @param param2 Parameter 2.
         * @return A new instance of fragment UserReviewFragment.
         */
        // TODO: Rename and change types and number of parameters
        @JvmStatic
        fun newInstance(param1: String, param2: String) =
            UserReviewFragment().apply {
                arguments = Bundle().apply {
                    putString(ARG_PARAM1, param1)
                    putString(ARG_PARAM2, param2)
                }
            }
    }
}