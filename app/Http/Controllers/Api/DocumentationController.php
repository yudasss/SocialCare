<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DocumentationController extends Controller
{
    /**
     * Menampilkan antarmuka web dokumentasi REST API SocialCare.
     */
    public function index(): View
    {
        return view('docs.api');
    }

    /**
     * Menghasilkan spesifikasi resmi OpenAPI 3.0 (Swagger) dalam format JSON.
     */
    public function json(): JsonResponse
    {
        $spec = [
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'SocialCare Enterprise Multi-Tenant API',
                'description' => 'Dokumentasi REST API Platform Manajemen Donasi, Penyaluran Bantuan Sosial & Realtime Payment Gateway (QRIS, Virtual Account, E-Wallet, Transfer Bank).',
                'version' => '1.0.0',
                'contact' => [
                    'name' => 'SocialCare Developer Support',
                    'email' => 'dev@socialcare.org',
                    'url' => url('/'),
                ],
            ],
            'servers' => [
                [
                    'url' => url('/api/v1'),
                    'description' => 'Production / Local API Server',
                ],
            ],
            'components' => [
                'securitySchemes' => [
                    'sanctumAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'JWT / Personal Access Token',
                        'description' => 'Gunakan header Authorization: Bearer {token}',
                    ],
                ],
            ],
            'paths' => [
                '/auth/login' => [
                    'post' => [
                        'tags' => ['Authentication'],
                        'summary' => 'Login pengguna dan memperoleh Bearer Token',
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['email', 'password'],
                                        'properties' => [
                                            'email' => ['type' => 'string', 'example' => 'superadmin@socialcare.org'],
                                            'password' => ['type' => 'string', 'example' => 'Admin123!@#'],
                                            'device_name' => ['type' => 'string', 'example' => 'iPhone 15 Pro'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Login berhasil, token diterbitkan.'],
                            '422' => ['description' => 'Kredensial tidak valid.'],
                        ],
                    ],
                ],
                '/donations/checkout' => [
                    'post' => [
                        'tags' => ['Payment Gateway'],
                        'summary' => 'Inisiasi checkout donasi realtime dengan QRIS, Virtual Account, E-Wallet, atau Transfer',
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['organization_id', 'nominal_amount', 'payment_method'],
                                        'properties' => [
                                            'organization_id' => ['type' => 'integer', 'example' => 1],
                                            'donation_program_id' => ['type' => 'integer', 'example' => 1],
                                            'nominal_amount' => ['type' => 'number', 'example' => 100000],
                                            'payment_method' => ['type' => 'string', 'enum' => ['qris', 'bca_va', 'bni_va', 'bri_va', 'mandiri_va', 'gopay', 'shopeepay', 'manual_bank_transfer'], 'example' => 'qris'],
                                            'donor_name' => ['type' => 'string', 'example' => 'Ahmad Fauzi'],
                                            'donor_email' => ['type' => 'string', 'example' => 'donatur.ahmad@gmail.com'],
                                            'donor_phone' => ['type' => 'string', 'example' => '081234567890'],
                                            'is_anonymous' => ['type' => 'boolean', 'example' => false],
                                            'donor_notes' => ['type' => 'string', 'example' => 'Semoga berkah untuk para dhuafa.'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Tagihan donasi realtime berhasil diterbitkan beserta kode QRIS / nomor VA.'],
                        ],
                    ],
                ],
                '/payments/{reference}/status' => [
                    'get' => [
                        'tags' => ['Payment Gateway'],
                        'summary' => 'Polling realtime status pembayaran tagihan',
                        'parameters' => [
                            [
                                'name' => 'reference',
                                'in' => 'path',
                                'required' => true,
                                'schema' => ['type' => 'string'],
                                'description' => 'Kode referensi gateway atau kode donasi unik',
                            ],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Rincian status pembayaran realtime (paid, pending, expired, failed).'],
                        ],
                    ],
                ],
                '/payments/webhook' => [
                    'post' => [
                        'tags' => ['Payment Gateway'],
                        'summary' => 'Callback webhook notifikasi instan dari penyedia payment gateway',
                        'responses' => [
                            '200' => ['description' => 'Webhook berhasil diproses dan donasi sah terverifikasi.'],
                        ],
                    ],
                ],
                '/complaints' => [
                    'post' => [
                        'tags' => ['Layanan Pengaduan'],
                        'summary' => 'Menyampaikan laporan / aspirasi pengaduan publik atau donatur',
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['reporter_name', 'reporter_email', 'category', 'subject', 'description'],
                                        'properties' => [
                                            'reporter_name' => ['type' => 'string', 'example' => 'Ahmad Fauzi'],
                                            'reporter_email' => ['type' => 'string', 'example' => 'ahmad@example.com'],
                                            'reporter_phone' => ['type' => 'string', 'example' => '081234567890'],
                                            'category' => ['type' => 'string', 'enum' => ['donation_issue', 'distribution_fraud', 'service_quality', 'transparency', 'technical', 'other']],
                                            'subject' => ['type' => 'string', 'example' => 'Kwitansi donasi belum terbit'],
                                            'description' => ['type' => 'string', 'example' => 'Saya telah transfer via QRIS namun kwitansi belum muncul.'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Tiket pengaduan diterbitkan beserta kode tiket TKT-YYYYMM-XXXXX.'],
                        ],
                    ],
                ],
                '/complaints/track' => [
                    'get' => [
                        'tags' => ['Layanan Pengaduan'],
                        'summary' => 'Melacak status tindak lanjut pengaduan dengan nomor tiket dan email',
                        'parameters' => [
                            ['name' => 'ticket_code', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']],
                            ['name' => 'reporter_email', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Status dan catatan investigasi solusi pengaduan.'],
                            '404' => ['description' => 'Tiket tidak ditemukan.'],
                        ],
                    ],
                ],
                '/admin/finances/reconciliation' => [
                    'get' => [
                        'tags' => ['Rekonsiliasi Keuangan'],
                        'summary' => 'Kalkulasi pencocokan saldo Payment Gateway vs Buku Besar Kas (Finance)',
                        'security' => [['sanctumAuth' => []]],
                        'parameters' => [
                            ['name' => 'period_start', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string', 'format' => 'date']],
                            ['name' => 'period_end', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string', 'format' => 'date']],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Preview perbandingan gateway gross, fee, ledger amount, dan status selisih.'],
                        ],
                    ],
                ],
                '/admin/finances/reconciliation/commit' => [
                    'post' => [
                        'tags' => ['Rekonsiliasi Keuangan'],
                        'summary' => 'Finalisasi berita acara rekonsiliasi resmi oleh Bendahara',
                        'security' => [['sanctumAuth' => []]],
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['period_start', 'period_end'],
                                        'properties' => [
                                            'period_start' => ['type' => 'string', 'format' => 'date'],
                                            'period_end' => ['type' => 'string', 'format' => 'date'],
                                            'notes' => ['type' => 'string', 'example' => 'Rekonsiliasi mingguan.'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Berita acara rekonsiliasi berhasil dibukukan.'],
                        ],
                    ],
                ],
            ],
        ];

        return response()->json($spec);
    }
}

