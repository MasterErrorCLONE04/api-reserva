<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\DiningTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class BookingController extends Controller
{
    // Listar todas las reservas
    public function index()
    {
        $user = Auth::user();

        $query = Booking::with(['user', 'table'])->orderBy('booking_date', 'desc');

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        $bookings = $query->get();
        return response()->json(['success' => true, 'data' => $bookings], 200);
    }

    // Crear nueva reserva
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'table_id' => 'required|exists:dining_tables,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'number_of_people' => 'required|integer|min:1',
            'booking_date' => 'required|date|after_or_equal:today',
            'booking_time' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();
        $data['user_id'] = $request->user()->id; // Asignar dueño de la reserva

        if ($this->hasOverlap($data['table_id'], $data['booking_date'], $data['booking_time'])) {
            return response()->json([
                'success' => false,
                'message' => 'La mesa ya está reservada en ese horario',
            ], 409);
        }

        $booking = Booking::create($data);
        return response()->json(['success' => true, 'data' => $booking], 201);
    }

    // Mostrar una reserva
    public function show($id)
    {
        $booking = Booking::with('user')->find($id);
        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if ($requestUser = Auth::user()) {
            if ($requestUser->role !== 'admin' && $booking->user_id !== $requestUser->id) {
                return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
            }
        }

        return response()->json(['success' => true, 'data' => $booking], 200);
    }

    // Actualizar reserva
    public function update(Request $request, $id)
    {
        $booking = Booking::find($id);
        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        $requestUser = $request->user();
        $isOwner = $booking->user_id === $requestUser->id;
        $isAdmin = $requestUser->role === 'admin';

        if (!$isOwner && !$isAdmin) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $validator = Validator::make($request->all(), [
            'customer_name' => 'string|max:255',
            'customer_phone' => 'string|max:20',
            'number_of_people' => 'integer|min:1',
            'booking_date' => 'date',
            'booking_time' => 'string',
            'status' => 'in:pending,confirmed,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Evitar que un usuario cambie el owner
        $data = $request->except('user_id');

        // Validar solapamiento solo si cambian mesa/fecha/hora/status no cancelado
        $tableId = $data['table_id'] ?? $booking->table_id;
        $bookingDate = $data['booking_date'] ?? $booking->booking_date;
        $bookingTime = $data['booking_time'] ?? $booking->booking_time;

        if ($booking->status !== 'cancelled') {
            if ($this->hasOverlap($tableId, $bookingDate, $bookingTime, $booking->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'La mesa ya está reservada en ese horario',
                ], 409);
            }
        }

        $booking->update($data);
        return response()->json(['success' => true, 'data' => $booking], 200);
    }

    // Eliminar reserva
    public function destroy($id)
    {
        $booking = Booking::find($id);
        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        $requestUser = Auth::user();
        $isOwner = $booking->user_id === $requestUser->id;
        $isAdmin = $requestUser->role === 'admin';

        if (!$isOwner && !$isAdmin) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $booking->delete();
        return response()->json(['success' => true, 'message' => 'Booking deleted'], 200);
    }

    /**
     * Verifica solapamiento de reservas de una mesa en una fecha y hora (duración 1h).
     */
    private function hasOverlap(int $tableId, string $date, string $time, ?int $ignoreId = null): bool
    {
        $start = Carbon::parse("$date $time");
        $end = (clone $start)->addHour();

        $bookings = Booking::where('table_id', $tableId)
            ->where('booking_date', $date)
            ->where('status', '!=', 'cancelled')
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->get();

        foreach ($bookings as $b) {
            $bStart = Carbon::parse($b->booking_date.' '.$b->booking_time);
            $bEnd = (clone $bStart)->addHour();
            if ($start < $bEnd && $end > $bStart) {
                return true;
            }
        }

        return false;
    }
}