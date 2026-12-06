<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = [
        'business_id',
        'outlet_id',
        'shift_id',
        'user_id',
        'type',
        'category',
        'cost_group',
        'amount',
        'payment_source',
        'description',
        'expense_date',
        'reference_no',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date:Y-m-d',
    ];

    public const COST_GROUP_LABELS = [
        'payroll' => 'Gaji & Tunjangan Karyawan',
        'utilities' => 'Listrik, Air & Internet',
        'rent' => 'Sewa Tempat & Gedung',
        'supplies' => 'Kemasan & Perlengkapan',
        'maintenance' => 'Perawatan & Servis',
        'marketing' => 'Pemasaran & Promosi',
        'logistics' => 'Transportasi & Ongkir',
        'tax_admin' => 'Pajak, Bank & Retribusi',
        'other' => 'Biaya Operasional Lainnya',
    ];

    public const PAYMENT_SOURCES = [
        'cash' => 'Tunai / Kas Usaha',
        'bank_transfer' => 'Transfer Rekening Bank',
        'ewallet' => 'E-Wallet / Dompet Digital',
        'other' => 'Sumber Lainnya',
    ];

    public const PRESET_CATEGORIES = [
        ['category' => 'Gaji Karyawan', 'cost_group' => 'payroll', 'hint' => 'Gaji pokok kasir, dapur, atau admin bulanan'],
        ['category' => 'Bonus & Lembur Staf', 'cost_group' => 'payroll', 'hint' => 'Tunjangan makan, transport, lembur, atau THR'],
        ['category' => 'Listrik & PLN', 'cost_group' => 'utilities', 'hint' => 'Token listrik prabayar atau tagihan PLN bulanan'],
        ['category' => 'Air (PDAM)', 'cost_group' => 'utilities', 'hint' => 'Tagihan air PDAM atau isi ulang galon operasional'],
        ['category' => 'Internet & Wi-Fi', 'cost_group' => 'utilities', 'hint' => 'Langganan Wi-Fi outlet dan paket data'],
        ['category' => 'Gas & Bahan Bakar', 'cost_group' => 'utilities', 'hint' => 'Tabung gas LPG dapur atau solar genset'],
        ['category' => 'Sewa Tempat / Ruko', 'cost_group' => 'rent', 'hint' => 'Cicilan sewa ruko, kios, atau booth outlet'],
        ['category' => 'Keamanan & Kebersihan', 'cost_group' => 'rent', 'hint' => 'Iuran sampah, satpam, dan pengelolaan lingkungan'],
        ['category' => 'Kemasan & Perlengkapan', 'cost_group' => 'supplies', 'hint' => 'Cup, plastik, kantong kertas, ATK, kertas thermal'],
        ['category' => 'Perawatan & Servis Alat', 'cost_group' => 'maintenance', 'hint' => 'Servis mesin kopi, AC, kulkas, atau renovasi ringan'],
        ['category' => 'Pemasaran & Iklan', 'cost_group' => 'marketing', 'hint' => 'Iklan Instagram/TikTok, spanduk, atau promo outlet'],
        ['category' => 'Transportasi & Ongkir', 'cost_group' => 'logistics', 'hint' => 'Bensin belanja, parkir, ojek, atau ongkos kirim'],
        ['category' => 'Pajak, Bank & Retribusi', 'cost_group' => 'tax_admin', 'hint' => 'PPh UMKM, admin bank, MDR QRIS, atau retribusi'],
        ['category' => 'Stok Rusak / Kedaluwarsa', 'cost_group' => 'other', 'hint' => 'Beban kerugian produk pecah, basi, atau hilang'],
        ['category' => 'Operasional Lainnya', 'cost_group' => 'other', 'hint' => 'Keperluan operasional lain di luar kategori di atas'],
    ];

    /**
     * Resolve canonical accounting group from explicit group or Indonesian category keywords.
     */
    public static function inferCostGroup(?string $category, ?string $explicitGroup = null, string $type = 'expense'): string
    {
        if ($type !== 'expense') {
            return 'cash_drawer';
        }
        $normalizedGroup = trim((string) $explicitGroup);
        if ($normalizedGroup !== '' && array_key_exists($normalizedGroup, self::COST_GROUP_LABELS)) {
            return $normalizedGroup;
        }

        $cat = strtolower(trim((string) $category));
        if ($cat === '') {
            return 'other';
        }

        $rules = [
            'payroll' => ['gaji', 'karyawan', 'staf', 'pegawai', 'upah', 'bonus', 'lembur', 'tunjangan', 'bpjs', 'thr', 'payroll'],
            'utilities' => ['listrik', 'pln', 'token', 'air', 'pdam', 'internet', 'wifi', 'wi-fi', 'telepon', 'pulsa', 'gas', 'lpg', 'utilit'],
            'rent' => ['sewa', 'kontrak', 'ruko', 'kios', 'booth', 'tempat', 'gedung', 'lapak', 'keamanan', 'kebersihan', 'sampah'],
            'supplies' => ['kemasan', 'packaging', 'plastik', 'kertas', 'struk', 'thermal', 'atk', 'perlengkapan', 'sabun', 'tisu', 'cup'],
            'maintenance' => ['servis', 'service', 'perawatan', 'perbaikan', 'renovasi', 'maintenance', 'teknisi', 'sparepart'],
            'marketing' => ['iklan', 'promo', 'marketing', 'pemasaran', 'spanduk', 'brosur', 'ads', 'sosmed', 'endorse'],
            'logistics' => ['transport', 'bensin', 'bbm', 'ongkir', 'ekspedisi', 'kurir', 'parkir', 'tol', 'kirim'],
            'tax_admin' => ['pajak', 'pph', 'retribusi', 'admin', 'bank', 'qris', 'materai'],
        ];

        foreach ($rules as $group => $keywords) {
            foreach ($keywords as $kw) {
                if (str_contains($cat, $kw)) {
                    return $group;
                }
            }
        }

        return 'other';
    }

    public static function costGroupLabel(?string $group): string
    {
        if ($group === 'cash_drawer') {
            return 'Mutasi Kas Laci';
        }
        return self::COST_GROUP_LABELS[$group ?? ''] ?? 'Biaya Operasional Lainnya';
    }

    public static function presetCatalog(): array
    {
        return [
            'cost_groups' => collect(self::COST_GROUP_LABELS)->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
            ])->values()->all(),
            'categories' => collect(self::PRESET_CATEGORIES)->map(function ($row) {
                return array_merge($row, [
                    'group_label' => self::costGroupLabel($row['cost_group']),
                ]);
            })->all(),
            'payment_sources' => collect(self::PAYMENT_SOURCES)->map(fn ($label, $key) => [
                'key' => $key,
                'label' => $label,
            ])->values()->all(),
        ];
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function shift()
    {
        return $this->belongsTo(CashierShift::class, 'shift_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
