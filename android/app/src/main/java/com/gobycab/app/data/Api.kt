package com.gobycab.app.data

import android.content.Context
import kotlinx.coroutines.runBlocking
import okhttp3.Interceptor
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.OkHttpClient
import okhttp3.RequestBody
import okhttp3.RequestBody.Companion.asRequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.Multipart
import retrofit2.http.POST
import retrofit2.http.Part
import retrofit2.http.Query
import java.io.File

import com.gobycab.app.BuildConfig

interface GoByCabApi {
    @POST("api/auth/send_otp.php")
    suspend fun sendOtp(@Body body: OtpSendRequest): OtpSendResponse

    @POST("api/auth/verify_otp.php")
    suspend fun verifyOtp(@Body body: OtpVerifyRequest): OtpVerifyResponse

    @POST("api/auth/complete_profile.php")
    suspend fun completeProfile(@Body body: CompleteProfileRequest): CompleteProfileResponse

    @GET("api/me.php")
    suspend fun me(): MeResponse

    @GET("api/rides/search.php")
    suspend fun searchRides(
        @Query("from_city") fromCity: String?,
        @Query("to_city") toCity: String?,
        @Query("ride_date") rideDate: String?,
        @Query("ac_only") acOnly: Boolean?,
    ): RideSearchResponse

    @GET("api/rides/detail.php")
    suspend fun rideDetail(@Query("id") id: Int): RideDetailResponse

    @POST("api/rides/create.php")
    suspend fun createRide(@Body body: CreateRideRequest): CreateRideResponse

    @POST("api/bookings/create.php")
    suspend fun createBooking(@Body body: CreateBookingRequest): CreateBookingResponse

    @GET("api/bookings/mine.php")
    suspend fun myBookings(): MyBookingsResponse

    @POST("api/bookings/action.php")
    suspend fun bookingAction(@Body body: BookingActionRequest): BookingActionResponse

    @GET("api/vehicles/mine.php")
    suspend fun myVehicles(): MyVehiclesResponse

    @Multipart
    @POST("api/vehicles/add.php")
    suspend fun addVehicle(
        @Part("vehicle_number") vehicleNumber: okhttp3.RequestBody,
        @Part("category_seats") categorySeats: okhttp3.RequestBody,
        @Part("ac_type") acType: okhttp3.RequestBody,
        @Part permitDoc: MultipartBody.Part,
        @Part rcDoc: MultipartBody.Part,
        @Part dlDoc: MultipartBody.Part,
        @Part vehiclePhoto: MultipartBody.Part,
    ): AddVehicleResponse

    @GET("api/dues/mine.php")
    suspend fun myDues(): DuesResponse

    @POST("api/dues/pay_stub.php")
    suspend fun payStub(@Body body: PayStubRequest): PayStubResponse

    @Multipart
    @POST("api/report/create.php")
    suspend fun reportVehicle(
        @Part("vehicle_number") vehicleNumber: okhttp3.RequestBody,
        @Part("description") description: okhttp3.RequestBody,
        @Part("reporter_name") reporterName: okhttp3.RequestBody,
        @Part("reporter_contact") reporterContact: okhttp3.RequestBody,
        @Part photo: MultipartBody.Part,
    ): ReportResponse
}

/** Simple API error surfaced to the UI (HTTP error body decoded, or a network failure message). */
class ApiException(message: String) : Exception(message)

object ApiClient {
    @Volatile private var retrofit: Retrofit? = null
    @Volatile private var api: GoByCabApi? = null

    fun get(context: Context, session: Session): GoByCabApi {
        api?.let { return it }
        synchronized(this) {
            api?.let { return it }
            val authInterceptor = Interceptor { chain ->
                val token = runBlocking { session.currentToken() }
                val req = chain.request().newBuilder().apply {
                    if (!token.isNullOrBlank()) addHeader("Authorization", "Bearer $token")
                }.build()
                chain.proceed(req)
            }
            val logging = HttpLoggingInterceptor().apply { level = HttpLoggingInterceptor.Level.BASIC }
            val client = OkHttpClient.Builder()
                .addInterceptor(authInterceptor)
                .addInterceptor(logging)
                .build()
            val built = Retrofit.Builder()
                .baseUrl(BuildConfig.BASE_URL)
                .client(client)
                .addConverterFactory(GsonConverterFactory.create())
                .build()
            retrofit = built
            val createdApi = built.create(GoByCabApi::class.java)
            api = createdApi
            return createdApi
        }
    }
}

/** Builds a multipart file part from a local file path, for doc/photo uploads. */
fun filePart(partName: String, file: File): MultipartBody.Part {
    val body = file.asRequestBody("image/*".toMediaTypeOrNull())
    return MultipartBody.Part.createFormData(partName, file.name, body)
}

fun textPart(value: String): RequestBody = value.toRequestBody("text/plain".toMediaTypeOrNull())

/** Runs an API call, turning HTTP error bodies / exceptions into a readable message for the UI. */
suspend fun <T> safeApiCall(call: suspend () -> T): Result<T> {
    return try {
        Result.success(call())
    } catch (e: retrofit2.HttpException) {
        val body = e.response()?.errorBody()?.string()
        val msg = try {
            com.google.gson.JsonParser.parseString(body).asJsonObject.get("error")?.asString
        } catch (_: Exception) { null }
        Result.failure(ApiException(msg ?: "Server error (${e.code()}). Dobara try karo."))
    } catch (e: Exception) {
        Result.failure(ApiException(e.message ?: "Network error. Internet check karo."))
    }
}
