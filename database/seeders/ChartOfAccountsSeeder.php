<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChartOfAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [

            /*
            |--------------------------------------------------------------------------
            | 1. ASET
            |--------------------------------------------------------------------------
            */

            [
                'code' => '1101',
                'name' => 'Kas dan Bank',
                'type' => 'asset',
            ],
            [
                'code' => '1102',
                'name' => 'Piutang Usaha',
                'type' => 'asset',
            ],
            [
                'code' => '1103',
                'name' => 'Persediaan Material',
                'type' => 'asset',
            ],
            [
                'code' => '1104',
                'name' => 'Persediaan Properti dalam Pembangunan',
                'type' => 'asset',
            ],
            [
                'code' => '1105',
                'name' => 'Persediaan Properti Siap Jual',
                'type' => 'asset',
            ],

            /*
            |--------------------------------------------------------------------------
            | 2. LIABILITAS
            |--------------------------------------------------------------------------
            */

            [
                'code' => '2101',
                'name' => 'Uang Muka Pelanggan',
                'type' => 'liability',
            ],
            [
                'code' => '2102',
                'name' => 'Utang Usaha',
                'type' => 'liability',
            ],

            /*
            |--------------------------------------------------------------------------
            | 3. EKUITAS
            |--------------------------------------------------------------------------
            */

            [
                'code' => '3101',
                'name' => 'Modal Pemilik',
                'type' => 'equity',
            ],
            [
                'code' => '3102',
                'name' => 'Laba Ditahan',
                'type' => 'equity',
            ],

            /*
            |--------------------------------------------------------------------------
            | 4. PENDAPATAN
            |--------------------------------------------------------------------------
            */

            [
                'code' => '4101',
                'name' => 'Pendapatan Penjualan Properti',
                'type' => 'revenue',
            ],
            [
                'code' => '4201',
                'name' => 'Pendapatan Lain-lain',
                'type' => 'revenue',
            ],

            /*
            |--------------------------------------------------------------------------
            | 5. HARGA POKOK PENJUALAN
            |--------------------------------------------------------------------------
            */

            [
                'code' => '5101',
                'name' => 'Harga Pokok Penjualan (HPP)',
                'type' => 'expense',
            ],

            /*
            |--------------------------------------------------------------------------
            | 6. BEBAN OPERASIONAL
            |--------------------------------------------------------------------------
            */

            [
                'code' => '6101',
                'name' => 'Beban Pemasaran',
                'type' => 'expense',
            ],
            [
                'code' => '6102',
                'name' => 'Beban Administrasi dan Umum',
                'type' => 'expense',
            ],
            [
                'code' => '6103',
                'name' => 'Beban Gaji Administrasi',
                'type' => 'expense',
            ],
            [
                'code' => '6104',
                'name' => 'Beban Listrik dan Air Kantor',
                'type' => 'expense',
            ],
            [
                'code' => '6105',
                'name' => 'Beban Operasional Lain-lain',
                'type' => 'expense',
            ],

            /*
            |--------------------------------------------------------------------------
            | 7. BEBAN NONOPERASIONAL
            |--------------------------------------------------------------------------
            */

            [
                'code' => '7101',
                'name' => 'Beban Nonoperasional',
                'type' => 'expense',
            ],

            /*
            |--------------------------------------------------------------------------
            | 8. BEBAN PAJAK
            |--------------------------------------------------------------------------
            */

            [
                'code' => '8101',
                'name' => 'Beban Pajak Penghasilan',
                'type' => 'expense',
            ],

        ];

        /*
        |--------------------------------------------------------------------------
        | PENAMBAHAN AKUN TANPA MENIMPA DATA EXISTING
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use ($accounts) {

            foreach ($accounts as $account) {

                $existing = DB::table('accounts')
                    ->where('code', $account['code'])
                    ->first();

                if ($existing) {

                    if (
                        $existing->type !== $account['type']
                        || $existing->deleted_at !== null
                        || !$existing->is_active
                    ) {
                        $this->command?->warn(
                            'Akun '.$account['code']
                            .' memerlukan pemeriksaan manual.'
                        );
                    } else {
                        $this->command?->info(
                            'Akun '.$account['code']
                            .' sudah tersedia.'
                        );
                    }

                    continue;
                }

                DB::table('accounts')->insert([

                    'code' => $account['code'],

                    'name' => $account['name'],

                    'type' => $account['type'],

                    'is_active' => true,

                    'deleted_at' => null,

                    'created_at' => now(),

                    'updated_at' => now(),

                ]);

                $this->command?->info(
                    'Akun '.$account['code']
                    .' berhasil ditambahkan: '
                    .$account['name']
                );
            }
        });

        $this->command?->info(
            'Proses Chart of Accounts selesai.'
        );
    }
}