<?php

namespace App\Http\Controllers;

use App\Services\DummyDataService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class FrontendPreviewController extends Controller
{
    private function sharedViewData(?string $preferredRole = null): array
    {
        $state = DummyDataService::getState();
        $user = DummyDataService::getActiveUser($preferredRole);
        $pendingVerificationCount = collect($state['bookings'])
            ->where('status', 'menunggu_verifikasi')
            ->count();

        return [
            'gor' => DummyDataService::gorInfo(),
            'bank' => DummyDataService::bankInfo(),
            'timeSlots' => DummyDataService::timeSlots(),
            'courts' => $state['courts'],
            'users' => $state['users'],
            'bookings' => $state['bookings'],
            'backups' => $state['backups'],
            'currentUser' => $user,
            'pendingVerificationCount' => $pendingVerificationCount,
            'todayDate' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
        ];
    }

    public function landing()
    {
        return view('pages.landing', $this->sharedViewData());
    }

    public function login()
    {
        return view('pages.login', $this->sharedViewData());
    }

    public function postLogin(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        $password = (string) $request->input('password');
        $state = DummyDataService::getState();

        $matched = collect($state['users'])->first(function ($u) use ($email, $password) {
            return strtolower($u['email']) === $email && $u['password'] === $password;
        });

        if (!$matched) {
            return back()
                ->withInput(['email' => $request->input('email')])
                ->with('login_error', 'Email atau password tidak valid. Gunakan tombol Akun Demo di atas untuk mencoba.');
        }

        $state['activeUserId'] = $matched['id'];
        DummyDataService::saveState($state);

        if (in_array($matched['role'], ['admin', 'owner'], true)) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('customer.dashboard');
    }

    public function register()
    {
        return view('pages.register', $this->sharedViewData());
    }

    public function postRegister(Request $request)
    {
        $state = DummyDataService::getState();
        $newUser = [
            'id' => 'user-' . time(),
            'name' => trim((string) $request->input('name', 'Pengguna Baru')),
            'email' => trim((string) $request->input('email', 'baru@lebahbadminton.id')),
            'phone' => trim((string) $request->input('phone', '081200000000')),
            'password' => (string) $request->input('password', 'password123'),
            'bookingCount' => 0,
            'joinedAt' => Carbon::now('Asia/Jakarta')->format('Y-m-d'),
            'role' => 'customer',
        ];
        $state['users'][] = $newUser;
        DummyDataService::saveState($state);

        return redirect()->route('login')->with('register_success', 'Akun berhasil dibuat! Silakan masuk menggunakan akun Anda.');
    }

    public function switchRole(string $role)
    {
        $state = DummyDataService::getState();
        $target = DummyDataService::getUserByRole(in_array($role, ['customer', 'admin', 'owner'], true) ? $role : 'customer');
        $state['activeUserId'] = $target['id'];
        DummyDataService::saveState($state);

        if (in_array($target['role'], ['admin', 'owner'], true)) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('customer.dashboard');
    }

    public function logout()
    {
        return redirect()->route('landing');
    }

    // ==================== CUSTOMER ====================

    public function customerDashboard()
    {
        $data = $this->sharedViewData('customer');
        $myBookings = collect($data['bookings'])
            ->where('customerId', $data['currentUser']['id'])
            ->values()
            ->all();
        $data['myBookings'] = $myBookings;

        return view('pages.customer.dashboard', $data);
    }

    public function booking()
    {
        return view('pages.customer.booking', $this->sharedViewData('customer'));
    }

    public function postBooking(Request $request)
    {
        $state = DummyDataService::getState();
        $user = DummyDataService::getActiveUser('customer');
        $courtId = (string) $request->input('court_id');
        $date = (string) $request->input('date');
        $startHour = (int) $request->input('start_hour');
        $endHour = (int) $request->input('end_hour');

        $court = collect($state['courts'])->firstWhere('id', $courtId) ?? $state['courts'][0];
        $hours = max(1, $endHour - $startHour);
        $totalPrice = $hours * (int) $court['pricePerHour'];
        $id = 'bkg-' . time();
        $code = 'LB-' . str_replace('-', '', $date) . '-' . rand(100, 999);

        $newBooking = [
            'id' => $id,
            'code' => $code,
            'customerId' => $user['id'],
            'customerName' => $user['name'],
            'customerEmail' => $user['email'],
            'customerPhone' => $user['phone'],
            'courtId' => $court['id'],
            'courtName' => $court['name'],
            'date' => $date,
            'startHour' => $startHour,
            'endHour' => $endHour,
            'totalPrice' => $totalPrice,
            'paidAmount' => 0,
            'remainingAmount' => $totalPrice,
            'paymentScheme' => 'lunas',
            'paymentStatus' => 'belum_bayar',
            'status' => 'menunggu_pembayaran',
            'bookingSource' => 'online',
            'paymentProof' => null,
            'paymentProofLabel' => null,
            'createdAt' => Carbon::now('Asia/Jakarta')->toIso8601String(),
            'adminNotes' => null,
        ];

        array_unshift($state['bookings'], $newBooking);
        DummyDataService::saveState($state);

        return redirect()->route('customer.payment', ['bookingId' => $id]);
    }

    public function payment(string $bookingId)
    {
        $data = $this->sharedViewData('customer');
        $booking = collect($data['bookings'])->firstWhere('id', $bookingId);
        $data['booking'] = $booking;

        return view('pages.customer.payment', $data);
    }

    public function postPayment(Request $request, string $bookingId)
    {
        $state = DummyDataService::getState();
        $scheme = $request->input('payment_scheme', 'lunas') === 'dp' ? 'dp' : 'lunas';

        foreach ($state['bookings'] as &$b) {
            if ($b['id'] === $bookingId) {
                $total = (int) $b['totalPrice'];
                $paid = $scheme === 'dp' ? (int) round($total * 0.5) : $total;
                $b['paymentScheme'] = $scheme;
                $b['paidAmount'] = $paid;
                $b['remainingAmount'] = max(0, $total - $paid);
                $b['paymentStatus'] = $scheme === 'dp' ? 'dp' : 'lunas';
                $b['status'] = 'menunggu_verifikasi';
                $b['paymentProof'] = '/images/WhatsApp_Image_2026-12-03_at_16.44.52.jpeg';
                $b['paymentProofLabel'] = 'Transfer BCA (' . strtoupper($scheme) . ') — ' . DummyDataService::formatCurrency($paid);
                break;
            }
        }
        unset($b);

        DummyDataService::saveState($state);

        return redirect()->route('customer.history.detail', ['bookingId' => $bookingId])
            ->with('success_message', 'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi admin.');
    }

    public function history()
    {
        $data = $this->sharedViewData('customer');
        $data['myBookings'] = collect($data['bookings'])
            ->where('customerId', $data['currentUser']['id'])
            ->values()
            ->all();

        return view('pages.customer.history', $data);
    }

    public function cancelBooking(string $bookingId)
    {
        $state = DummyDataService::getState();
        foreach ($state['bookings'] as &$b) {
            if ($b['id'] === $bookingId && $b['status'] === 'menunggu_pembayaran') {
                $b['status'] = 'dibatalkan';
                $b['adminNotes'] = 'Dibatalkan oleh pelanggan.';
                break;
            }
        }
        unset($b);
        DummyDataService::saveState($state);

        return redirect()->route('customer.history')->with('success_message', 'Booking berhasil dibatalkan.');
    }

    public function bookingDetail(string $bookingId)
    {
        $data = $this->sharedViewData('customer');
        $data['booking'] = collect($data['bookings'])->firstWhere('id', $bookingId);

        return view('pages.customer.booking-detail', $data);
    }

    public function customerProfile()
    {
        return view('pages.customer.profile', $this->sharedViewData('customer'));
    }

    // ==================== ADMIN & OWNER ====================

    public function adminDashboard()
    {
        $data = $this->sharedViewData('admin_panel');
        $data['analytics'] = DummyDataService::analyticsData();

        return view('pages.admin.dashboard', $data);
    }

    public function adminCourts()
    {
        return view('pages.admin.courts', $this->sharedViewData('admin_panel'));
    }

    public function adminSchedule()
    {
        return view('pages.admin.schedule', $this->sharedViewData('admin_panel'));
    }

    public function adminBookings()
    {
        return view('pages.admin.bookings', $this->sharedViewData('admin_panel'));
    }

    public function adminCustomers()
    {
        $data = $this->sharedViewData('admin_panel');
        $data['customers'] = collect($data['users'])->where('role', 'customer')->values()->all();

        return view('pages.admin.customers', $data);
    }

    public function adminReports()
    {
        return view('pages.admin.reports', $this->sharedViewData('admin_panel'));
    }

    public function adminBackup()
    {
        return view('pages.admin.backup', $this->sharedViewData('admin_panel'));
    }

    public function adminProfile()
    {
        return view('pages.admin.profile', $this->sharedViewData('admin_panel'));
    }
}
