package com.gobycab.app.data

data class GoogleLoginRequest(val id_token: String)
data class FacebookLoginRequest(val access_token: String)
data class SocialLoginResponse(val ok: Boolean, val token: String? = null, val user: User? = null, val error: String? = null)

data class CompleteProfileRequest(val name: String, val mobile: String)
data class CompleteProfileResponse(val ok: Boolean, val user: User? = null, val error: String? = null)

data class User(
    val id: Int,
    val name: String,
    val mobile: String?,
    val email: String?,
    val avatar_url: String? = null,
    val is_admin: Boolean,
    val profile_complete: Boolean,
)

data class MeResponse(
    val ok: Boolean,
    val user: User? = null,
    val has_approved_vehicle: Boolean = false,
    val pending_due_amount: Double = 0.0,
    val blocked_for_dues: Boolean = false,
    val blocked_for_cancellations_today: Boolean = false,
    val cancellations_today: Int = 0,
    val error: String? = null,
)

data class Ride(
    val id: Int,
    val from_city: String,
    val to_city: String,
    val via_stops: String?,
    val ride_date: String,
    val departure_time: String,
    val price_per_seat: Double,
    val vehicle_number: String,
    val category_seats: Int,
    val ac_type: String,
    val driver_name: String,
    val driver_mobile: String? = null,
    val seats_left: Int = 0,
    val status: String? = null,
    val car_name: String? = null,
)

data class RideSearchResponse(val ok: Boolean, val rides: List<Ride> = emptyList(), val error: String? = null)

data class Seat(val id: Int, val label: String, val available: Boolean)
data class RideDetailResponse(val ok: Boolean, val ride: Ride? = null, val seats: List<Seat> = emptyList(), val error: String? = null)

data class CreateRideRequest(
    val vehicle_id: Int,
    val from_city: String,
    val to_city: String,
    val via_stops: String?,
    val ride_date: String,
    val departure_time: String,
    val price_per_seat: Double,
    val seats_offered: Int,
    val ac_type: String,
)
data class CreateRideResponse(val ok: Boolean, val ride_id: Int? = null, val error: String? = null)

data class UpdateRideRequest(
    val ride_id: Int,
    val from_city: String,
    val to_city: String,
    val via_stops: String?,
    val ride_date: String,
    val departure_time: String,
    val price_per_seat: Double,
    val ac_type: String,
)
data class CancelRideRequest(val ride_id: Int, val reason: String)
data class RideActionResponse(val ok: Boolean, val status: String? = null, val error: String? = null)

data class CreateBookingRequest(val ride_id: Int, val seat_ids: List<Int>)
data class CreateBookingResponse(val ok: Boolean, val booking_id: Int? = null, val total_fare: Double? = null, val error: String? = null)

data class DriverBooking(
    val id: Int,
    val passenger_name: String,
    val seats_booked: Int,
    val total_fare: Double,
    val status: String,
)

data class MyRide(
    val ride_id: Int,
    val from_city: String,
    val to_city: String,
    val ride_date: String,
    val departure_time: String,
    val status: String,
    val pending_count: Int,
    val bookings: List<DriverBooking> = emptyList(),
)

data class PassengerBooking(
    val id: Int,
    val ride_id: Int,
    val from_city: String,
    val to_city: String,
    val ride_date: String,
    val departure_time: String,
    val seats_booked: Int,
    val total_fare: Double,
    val driver_name: String,
    val status: String,
)

data class MyBookingsResponse(
    val ok: Boolean,
    val as_driver: List<MyRide> = emptyList(),
    val as_passenger: List<PassengerBooking> = emptyList(),
    val error: String? = null,
)

data class BookingActionRequest(
    val booking_id: Int,
    val action: String,
    val reason: String? = null,
    val rating: Int? = null,
    val comment: String? = null,
)
data class BookingActionResponse(val ok: Boolean, val status: String? = null, val cancellations_today: Int? = null, val error: String? = null)

data class Vehicle(val id: Int, val vehicle_number: String, val category_seats: Int, val status: String, val car_name: String? = null, val rejection_reason: String? = null)
data class MyVehiclesResponse(val ok: Boolean, val vehicles: List<Vehicle> = emptyList(), val error: String? = null)
data class VehicleCategory(val seats: Int, val label: String)
data class VehicleCategoriesResponse(val ok: Boolean, val categories: List<VehicleCategory> = emptyList(), val error: String? = null)
data class AddVehicleResponse(val ok: Boolean, val vehicle_id: Int? = null, val error: String? = null)
data class UpdateVehicleRequest(val vehicle_id: Int, val vehicle_number: String, val car_name: String, val category_seats: Int)
data class DeleteVehicleRequest(val vehicle_id: Int)

data class Due(val id: Int, val from_city: String, val to_city: String, val ride_date: String, val seats: Int, val rate: Double, val amount: Double, val status: String)
data class DuesResponse(val ok: Boolean, val dues: List<Due> = emptyList(), val total_due: Double = 0.0, val error: String? = null)
data class PayStubRequest(val due_id: Int)
data class PayStubResponse(val ok: Boolean, val total_due: Double = 0.0, val error: String? = null)

data class ReportResponse(val ok: Boolean, val error: String? = null)

data class ChatMessage(
    val id: Int,
    val sender_id: Int,
    val from_me: Boolean,
    val sender_name: String,
    val kind: String, // text | phone_request | phone_approved | phone_declined
    val message: String?,
    val created_at: String,
)

data class ChatThreadResponse(
    val ok: Boolean,
    val messages: List<ChatMessage> = emptyList(),
    val phone_status: String = "none", // none | requested | approved | declined
    val phone_requested_by_me: Boolean = false,
    val can_respond: Boolean = false,
    val other_mobile: String? = null,
    val my_mobile: String? = null,
    val error: String? = null,
)

data class BookingIdRequest(val booking_id: Int)
data class SendMessageRequest(val booking_id: Int, val message: String)
data class RespondPhoneRequest(val booking_id: Int, val approve: Boolean)
data class ChatActionResponse(val ok: Boolean, val status: String? = null, val error: String? = null)

data class ChatThread(
    val booking_id: Int,
    val booking_status: String,
    val from_city: String,
    val to_city: String,
    val ride_date: String,
    val other_name: String,
    val last_message: String?,
    val last_at: String?,
    val from_me: Boolean = false,
    val unread_count: Int = 0,
)
data class ChatInboxResponse(val ok: Boolean, val threads: List<ChatThread> = emptyList(), val total_unread: Int = 0, val error: String? = null)
data class ChatUnreadCountResponse(val ok: Boolean, val count: Int = 0, val error: String? = null)

data class RegisterPushTokenRequest(val token: String, val platform: String = "android")
data class RegisterPushTokenResponse(val ok: Boolean, val error: String? = null)
