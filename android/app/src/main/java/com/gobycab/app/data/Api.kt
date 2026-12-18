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
    @POST("api/auth/google_login.php")
    suspend fun googleLogin(@Body body: GoogleLoginRequest): SocialLoginResponse

    @POST("api/auth/facebook_login.php")
    suspend fun facebookLogin(@Body body: FacebookLoginRequest): SocialLoginResponse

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
        @Query("seats") seats: Int? = null,
    ): RideSearchResponse

    @GET("api/chat/inbox.php")
    suspend fun chatInbox(): ChatInboxResponse

    @GET("api/rides/detail.php")
    suspend fun rideDetail(@Query("id") id: Int): RideDetailResponse

    @POST("api/rides/create.php")
    suspend fun createRide(@Body body: CreateRideRequest): CreateRideResponse

    @POST("api/rides/update.php")
    suspend fun updateRide(@Body body: UpdateRideRequest): RideActionResponse

    @POST("api/rides/cancel.php")
    suspend fun cancelRide(@Body body: CancelRideRequest): RideActionResponse

    @POST("api/bookings/create.php")
    suspend fun createBooking(@Body body: CreateBookingRequest): CreateBookingResponse

    @GET("api/bookings/mine.php")
    suspend fun myBookings(): MyBookingsResponse

    @POST("api/bookings/action.php")
    suspend fun bookingAction(@Body body: BookingActionRequest): BookingActionResponse

    @GET("api/vehicles/mine.php")
    suspend fun myVehicles(): MyVehiclesResponse

    // Admin-managed car categories (seats + label), from /admin/settings.php?tab=categories.
    // Shown as the category choices when registering/editing a vehicle.
    @GET("api/vehicles/categories.php")
    suspend fun vehicleCategories(): VehicleCategoriesResponse

    // Document parts are nullable: they're only sent (and only required by
    // the backend) while admin vehicle-document verification is switched
    // back on (see vehicleVerificationEnabled() server-side). Normally this
    // call carries just the vehicle number/car name/category -- AC/Non-AC
    // is chosen per ride (createRide/updateRide), not per vehicle.
    @Multipart
    @POST("api/vehicles/add.php")
    suspend fun addVehicle(
        @Part("vehicle_number") vehicleNumber: okhttp3.RequestBody,
        @Part("car_name") carName: okhttp3.RequestBody,
        @Part("category_seats") categorySeats: okhttp3.RequestBody,
        @Part permitDoc: MultipartBody.Part? = null,
        @Part rcDoc: MultipartBody.Part? = null,
        @Part dlDoc: MultipartBody.Part? = null,
        @Part vehiclePhoto: MultipartBody.Part? = null,
    ): AddVehicleResponse

    @POST("api/vehicles/update.php")
    suspend fun updateVehicle(@Body body: UpdateVehicleRequest): AddVehicleResponse

    @POST("api/vehicles/delete.php")
    suspend fun deleteVehicle(@Body body: DeleteVehicleRequest): AddVehicleResponse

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

    @GET("api/chat/thread.php")
    suspend fun chatThread(@Query("booking_id") bookingId: Int): ChatThreadResponse

    @POST("api/chat/send.php")
    suspend fun sendMessage(@Body body: SendMessageRequest): ChatActionResponse

    @POST("api/chat/request_phone.php")
    suspend fun requestPhone(@Body body: BookingIdRequest): ChatActionResponse

    @POST("api/chat/respond_phone.php")
    suspend fun respondPhone(@Body body: RespondPhoneRequest): ChatActionResponse

    @GET("api/chat/unread_count.php")
    suspend fun chatUnreadCount(): ChatUnreadCountResponse

    @POST("api/push/register.php")
    suspend fun registerPushToken(@Body body: RegisterPushTokenRequest): RegisterPushTokenResponse
}

/** Free OpenStreetMap geocoding (Nominatim) -- no API key needed. Used only to
 * place From/To pins on the trip-details map; usage is tiny (a couple of
 * lookups per screen view), well within Nominatim's fair-use policy. */
interface NominatimApi {
    @GET("search")
    suspend fun search(
        @Query("q") query: String,
        @Query("format") format: String = "json",
        @Query("limit") limit: Int = 1,
    ): List<NominatimResult>

    @GET("reverse")
    suspend fun reverse(
        @Query("lat") lat: Double,
        @Query("lon") lon: Double,
        @Query("format") format: String = "json",
        @Query("zoom") zoom: Int = 10,
    ): NominatimReverseResult
}

data class NominatimResult(val lat: String, val lon: String, val display_name: String? = null)

data class NominatimReverseResult(val display_name: String? = null, val address: NominatimAddress? = null)

data class NominatimAddress(
    val city: String? = null,
    val town: String? = null,
    val village: String? = null,
    val suburb: String? = null,
    val state_district: String? = null,
    val state: String? = null,
) {
    /** Best-guess city/town label for a reverse-geocoded point. */
    fun bestLabel(): String? = city ?: town ?: village ?: suburb ?: state_district ?: state
}

object NominatimClient {
    @Volatile private var api: NominatimApi? = null
    fun get(): NominatimApi {
        api?.let { return it }
        synchronized(this) {
            api?.let { return it }
            val headerInterceptor = Interceptor { chain ->
                val req = chain.request().newBuilder()
                    .addHeader("User-Agent", "GoByCab-App/1.0 (contact: admin@gobycab.in)")
                    .build()
                chain.proceed(req)
            }
            val client = OkHttpClient.Builder().addInterceptor(headerInterceptor).build()
            val built = Retrofit.Builder()
                .baseUrl("https://nominatim.openstreetmap.org/")
                .client(client)
                .addConverterFactory(GsonConverterFactory.create())
                .build()
            val created = built.create(NominatimApi::class.java)
            api = created
            return created
        }
    }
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
        Result.failure(ApiException(msg ?: "Server error (${e.code()}). Please try again."))
    } catch (e: Exception) {
        Result.failure(ApiException(e.message ?: "Network error. Please check your internet connection."))
    }
}
