<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $customers = $this->buildQuery($validated['search'] ?? null)
            ->latest()
            ->paginate(15)
            ->appends($request->query());

        return view('owner.customers.index', compact('customers'));
    }

    public function exportCsv(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $baseQuery = $this->buildQuery($validated['search'] ?? null)->latest();
        $totalCustomers = (clone $baseQuery)->count();

        $filename = 'Data_Pelanggan_UyuyJastip_'.now('Asia/Jakarta')->format('Ymd_Hi').'.csv';

        return response()->streamDownload(function () use ($baseQuery, $totalCustomers, $validated) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['DATA PELANGGAN TERDAFTAR — UYUY JASTIP']);
            fputcsv($handle, ['Diekspor Pada', now('Asia/Jakarta')->format('d M Y H:i').' WIB']);
            if (! empty($validated['search'])) {
                fputcsv($handle, ['Filter Pencarian', $this->sanitizeCsvCell((string) $validated['search'])]);
            }
            fputcsv($handle, ['Total Pelanggan', $totalCustomers]);
            fputcsv($handle, []);

            fputcsv($handle, ['No', 'Nama Lengkap', 'Nomor WhatsApp', 'Email', 'Kota / Kabupaten', 'Alamat Default', 'Kode Pos', 'Total Pesanan', 'Terdaftar (WIB)']);

            $index = 0;
            foreach ($baseQuery->cursor() as $customer) {
                $index++;
                fputcsv($handle, [
                    $index,
                    $this->sanitizeCsvCell((string) $customer->full_name),
                    $this->sanitizeCsvCell((string) ($customer->phone_number ?? '')),
                    $this->sanitizeCsvCell((string) ($customer->user?->email ?? '')),
                    $this->sanitizeCsvCell((string) ($customer->city ?? '')),
                    $this->sanitizeCsvCell((string) ($customer->default_address ?? '')),
                    $this->sanitizeCsvCell((string) ($customer->postal_code ?? '')),
                    (int) $customer->orders_count,
                    $customer->created_at?->copy()->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildQuery(?string $search)
    {
        $query = Customer::with(['user'])->withCount('orders');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('email', 'like', "%{$search}%");
                    });
            });
        }

        return $query;
    }

    private function sanitizeCsvCell(string $value): string
    {
        $trimmed = ltrim($value, " \t\r\n");
        if ($value !== '' && (in_array($value[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)
            || ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)))) {
            return "'".$value;
        }

        return $value;
    }
}
