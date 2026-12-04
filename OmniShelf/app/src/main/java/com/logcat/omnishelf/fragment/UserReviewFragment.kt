package com.logcat.omnishelf.fragment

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
import com.logcat.omnishelf.adapter.CardReviewForProfileAdapter
import com.logcat.omnishelf.classes.MediaDetail
import com.logcat.omnishelf.classes.Review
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

    // EDIT by Andrea (hapus param1, param2) dan ganti ke
    private var otherUserId: Int = -1
    // ===

    private var reviews = ArrayList<Review>()
    private lateinit var adapter: CardReviewForProfileAdapter
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        // EDIT by Andrea
        arguments?.let {
            otherUserId = it.getInt("other_user_id")
        }
        // ===

    }

    override fun onCreateView(
        inflater: LayoutInflater, container: ViewGroup?,
        savedInstanceState: Bundle?
    ): View? {
        binding = FragmentUserReviewBinding.inflate(inflater, container, false)
        return binding.root

    }
    fun getUserReviews() {
        if (!isAdded) return
        val context = requireContext()
        val shared = context.getSharedPreferences(context.packageName, Context.MODE_PRIVATE)
        var id = shared.getInt("idUserLogin", -1)

        if (otherUserId != -1) {
            id = otherUserId
        }

        val q = Volley.newRequestQueue(requireContext())
        val url = "http://70.153.25.84/omnishelf/get_reviews.php?id_user=$id"
        val stringReq = StringRequest(
            Request.Method.GET, url,
            { response ->
                if (!isAdded) return@StringRequest
                Log.d("apiresult", response)
                try {
                    val obj = JSONObject(response)
                    if (obj.getString("status") == "SUCCESS") {
                        val data = obj.getJSONArray("data")
                        val sType = object : TypeToken<List<Review>>() {}.type
                        val userReviews = Gson().fromJson(data.toString(), sType) as ArrayList<Review>

                        reviews.clear()
                        if (userReviews.isNotEmpty()) {
                            binding.recUserReview.visibility = View.VISIBLE
                            binding.txtNoReviews.visibility = View.GONE
                            reviews.addAll(userReviews)
                            adapter.notifyDataSetChanged()
                        } else {
                            binding.recUserReview.visibility = View.GONE
                            binding.txtNoReviews.visibility = View.VISIBLE
                        }
                    } else {
                        binding.recUserReview.visibility = View.GONE
                        binding.txtNoReviews.visibility = View.VISIBLE
                    }
                } catch (e: Exception) {
                    binding.recUserReview.visibility = View.GONE
                    binding.txtNoReviews.visibility = View.VISIBLE
                }
            },
            { error ->
                if (!isAdded) return@StringRequest
                Log.d("apiresult", error.message.toString())
                binding.recUserReview.visibility = View.GONE
                binding.txtNoReviews.visibility = View.VISIBLE
            }
        )

        q.add(stringReq)
    }

    override fun onViewCreated(view: View, savedInstanceState: Bundle?) {
        super.onViewCreated(view, savedInstanceState)

        /*adapter = ReviewAdapter(reviews)
        binding.recUserReview.layoutManager = LinearLayoutManager(requireContext())
        binding.recUserReview.adapter = adapter
        Log.d("isi reviews", reviews.toString())
        getUserReviews()*/
        getUserReviews()
        adapter = CardReviewForProfileAdapter(reviews)
        binding.recUserReview.layoutManager = LinearLayoutManager(requireContext())
        binding.recUserReview.adapter = adapter
    }
    override fun onResume() {
        super.onResume()


    }

    fun refreshIndividualItem(position: Int) {
        // EDIT by Andrea
        val shared = requireContext().getSharedPreferences(requireContext().packageName,
                                                           Context.MODE_PRIVATE)
        var id = shared.getInt("idUserLogin", -1)
        // get media detail untuk mengambil status shelf
        var mediaId = reviews[position].id_media
        var url = "http://70.153.25.84/omnishelf/get_media.php?id=$mediaId&show_extended=true&user_id=$id"
        var q = Volley.newRequestQueue(requireContext())
        var stringRequest = StringRequest(
            Request.Method.GET,
            url,
            {
                Log.d("apiresult", it)
                Log.d("apiresult", "Userid = $id")
                val obj = JSONObject(it)
                if (obj.getString("status") == "SUCCESS") {
                    val data = obj.getJSONArray("data")

                    val sType = object: TypeToken<List<MediaDetail>>() {}.type
                    val mediaDetail = Gson().fromJson(data.toString(), sType) as ArrayList<MediaDetail>
//                    mediaDetails[position] = mediaDetail[0]
//                    Log.d("apiresult", feeds.toString())
//
//                    binding.feedRecView.adapter?.notifyItemChanged(position)
                }
            },
            {
                Log.e("apiresult", it.message.toString())
            })
        q.add(stringRequest)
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
        // EDIT by Andrea
        @JvmStatic
        fun newInstance(otherUserId: Int) =
            UserReviewFragment().apply {
                arguments = Bundle().apply {
                    putInt("other_user_id", otherUserId)
                }
            }
        // ===
    }
}