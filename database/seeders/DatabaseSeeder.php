<?php

namespace Database\Seeders;

use App\Models\BomItem;
use App\Models\Employee;
use App\Models\Material;
use App\Models\MaterialStock;
use App\Models\MaterialTransaction;
use App\Models\PackingDay;
use App\Models\PackingLog;
use App\Models\Product;
use App\Models\ProductionDay;
use App\Models\ProductionLog;
use App\Models\ProductionStandards;
use App\Models\ProductStock;
use App\Models\ProductTransaction;
use App\Models\User;
use App\Models\WorkingStation;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ShieldSeeder::class,
        ]);

        $password = Hash::make('password');

        // 1. Admin Users
        $superAdmin = User::firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Super Admin', 'password' => $password]
        );
        $superAdmin->assignRole('super_admin');

        $mktAdmin = User::firstOrCreate(
            ['email' => 'mkt@example.com'],
            ['name' => 'Kepala Divisi Marketing', 'password' => $password]
        );
        $mktAdmin->assignRole('mkt_admin');

        $auxAdmin = User::firstOrCreate(
            ['email' => 'aux@example.com'],
            ['name' => 'Kepala Gudang Bahan Penolong', 'password' => $password]
        );
        $auxAdmin->assignRole('aux_admin');

        $rawAdmin = User::firstOrCreate(
            ['email' => 'raw@example.com'],
            ['name' => 'Kepala Gudang Bahan Baku', 'password' => $password]
        );
        $rawAdmin->assignRole('raw_admin');

        $prodAdmin = User::firstOrCreate(
            ['email' => 'prod@example.com'],
            ['name' => 'Kepala Bagian Produksi', 'password' => $password]
        );
        $prodAdmin->assignRole('prod_admin');

        // 2. Working Stations (working_station)
        $stationsData = [
            ['name' => 'Meja Giling 1', 'job' => 'Pelinting', 'station_type' => 'giling', 'max_employees' => 10],
            ['name' => 'Meja Giling 2', 'job' => 'Pelinting', 'station_type' => 'giling', 'max_employees' => 10],
            ['name' => 'Meja Gunting 1', 'job' => 'Penggunting', 'station_type' => 'giling', 'max_employees' => 8],
            ['name' => 'Meja Kemas 1', 'job' => 'Pengemas', 'station_type' => 'kemas', 'max_employees' => 8],
        ];

        $stations = [];
        foreach ($stationsData as $stationData) {
            $stations[$stationData['name']] = WorkingStation::updateOrCreate(
                ['name' => $stationData['name']],
                $stationData
            );
        }

        // 3. Employees (employees) & Karyawan Users
        $employeesData = [
            [
                'email' => 'siti.aminah@example.com',
                'name' => 'Siti Aminah',
                'gender' => 'perempuan',
                'dob' => '1994-05-12',
                'job' => 'Pelinting',
                'station' => 'Meja Giling 1',
            ],
            [
                'email' => 'dewi.lestari@example.com',
                'name' => 'Dewi Lestari',
                'gender' => 'perempuan',
                'dob' => '1996-08-23',
                'job' => 'Pelinting',
                'station' => 'Meja Giling 2',
            ],
            [
                'email' => 'budi.santoso@example.com',
                'name' => 'Budi Santoso',
                'gender' => 'laki-laki',
                'dob' => '1992-11-04',
                'job' => 'Penggunting',
                'station' => 'Meja Gunting 1',
            ],
            [
                'email' => 'rina.wati@example.com',
                'name' => 'Rina Wati',
                'gender' => 'perempuan',
                'dob' => '1998-02-19',
                'job' => 'Pengemas',
                'station' => 'Meja Kemas 1',
            ],
        ];

        $employees = [];
        foreach ($employeesData as $empData) {
            $empUser = User::firstOrCreate(
                ['email' => $empData['email']],
                ['name' => $empData['name'], 'password' => $password]
            );
            $empUser->assignRole('karyawan');

            $employees[$empData['name']] = Employee::updateOrCreate(
                ['user_id' => $empUser->id],
                [
                    'name' => $empData['name'],
                    'gender' => $empData['gender'],
                    'dob' => $empData['dob'],
                    'job' => $empData['job'],
                    'station_id' => $stations[$empData['station']]->id,
                ]
            );
        }

        // 4. Materials (material) & Material Stocks (material_stock)
        $materialsData = [
            ['code' => 'BB-001', 'name' => 'Tembakau Kasturi', 'material_type' => 'baku', 'unit' => 'kg', 'description' => 'Tembakau bahan baku utama kualitas super', 'stock' => 500],
            ['code' => 'BB-002', 'name' => 'Tembakau Madura', 'material_type' => 'baku', 'unit' => 'kg', 'description' => 'Tembakau campuran aroma khas Madura', 'stock' => 350],
            ['code' => 'BB-003', 'name' => 'Cengkeh Rajang', 'material_type' => 'baku', 'unit' => 'kg', 'description' => 'Cengkeh kering rajang siap campuran linting', 'stock' => 200],
            ['code' => 'BB-004', 'name' => 'Saus Tembakau Spesial', 'material_type' => 'baku', 'unit' => 'liter', 'description' => 'Cairan perisa khusus campuran tembakau', 'stock' => 80],
            ['code' => 'BP-001', 'name' => 'Kertas Ambri', 'material_type' => 'penolong', 'unit' => 'rim', 'description' => 'Kertas pembungkus batang rokok', 'stock' => 120],
            ['code' => 'BP-002', 'name' => 'Lem Rokok', 'material_type' => 'penolong', 'unit' => 'kg', 'description' => 'Lem perekat kertas rokok food-grade', 'stock' => 60],
            ['code' => 'BP-003', 'name' => 'Etiket Jawa Mulia 12', 'material_type' => 'penolong', 'unit' => 'pack', 'description' => 'Kemasan bungkus rokok isi 12 batang', 'stock' => 300],
            ['code' => 'BP-004', 'name' => 'Etiket Jawa Mulia 16', 'material_type' => 'penolong', 'unit' => 'pack', 'description' => 'Kemasan bungkus rokok isi 16 batang', 'stock' => 250],
            ['code' => 'BP-005', 'name' => 'Pita Cukai SKT', 'material_type' => 'penolong', 'unit' => 'lembar', 'description' => 'Pita cukai resmi Sigaret Kretek Tangan', 'stock' => 1000],
        ];

        $materials = [];
        foreach ($materialsData as $matData) {
            $stockQty = $matData['stock'];
            unset($matData['stock']);

            $material = Material::updateOrCreate(
                ['name' => $matData['name']],
                $matData
            );

            MaterialStock::updateOrCreate(
                ['material_id' => $material->id],
                ['quantity' => $stockQty]
            );

            $materials[$material->name] = $material;
        }

        // 5. Material Transactions (material_transaction)
        $materialTransactionsData = [
            [
                'material' => 'Tembakau Kasturi',
                'transaction_type' => 'in',
                'quantity' => 200,
                'status' => 'approved',
                'notes' => 'Penerimaan bahan baku dari supplier Jember',
                'created_by' => $rawAdmin->id,
            ],
            [
                'material' => 'Cengkeh Rajang',
                'transaction_type' => 'out',
                'quantity' => 25,
                'status' => 'approved',
                'notes' => 'Pengeluaran untuk produksi harian Meja Giling 1',
                'created_by' => $rawAdmin->id,
            ],
            [
                'material' => 'Kertas Ambri',
                'transaction_type' => 'in',
                'quantity' => 50,
                'status' => 'pending',
                'notes' => 'Menunggu pengecekan kualitas gudang bahan penolong',
                'created_by' => $auxAdmin->id,
            ],
            [
                'material' => 'Lem Rokok',
                'transaction_type' => 'out',
                'quantity' => 10,
                'status' => 'rejected',
                'notes' => 'Permintaan melebihi jadwal pemakaian mingguan',
                'created_by' => $auxAdmin->id,
            ],
        ];

        foreach ($materialTransactionsData as $mtData) {
            MaterialTransaction::firstOrCreate(
                [
                    'material_id' => $materials[$mtData['material']]->id,
                    'transaction_type' => $mtData['transaction_type'],
                    'quantity' => $mtData['quantity'],
                    'notes' => $mtData['notes'],
                ],
                [
                    'status' => $mtData['status'],
                    'created_by' => $mtData['created_by'],
                ]
            );
        }

        // 6. Products (products) & Product Stocks (product_stock)
        $productsData = [
            [
                'code' => 'PRD-SF-001',
                'name' => 'Rokok Batangan SKT Reguler',
                'unit' => 'batang',
                'product_type' => 'semi-finished',
                'description' => 'Rokok kretek tangan batangan setengah jadi sebelum dikemas',
                'status' => 'active',
                'good_stock' => 12000,
                'rejected_stock' => 250,
            ],
            [
                'code' => 'PRD-SF-002',
                'name' => 'Rokok Batangan SKT Spesial',
                'unit' => 'batang',
                'product_type' => 'semi-finished',
                'description' => 'Rokok kretek tangan varian spesial setengah jadi',
                'status' => 'active',
                'good_stock' => 8500,
                'rejected_stock' => 120,
            ],
            [
                'code' => 'PRD-FN-001',
                'name' => 'Jawa Mulia Kretek 12',
                'unit' => 'bungkus',
                'product_type' => 'finished',
                'description' => 'Rokok kretek tangan Jawa Mulia kemasan isi 12 batang',
                'status' => 'active',
                'good_stock' => 1500,
                'rejected_stock' => 15,
            ],
            [
                'code' => 'PRD-FN-002',
                'name' => 'Jawa Mulia Kretek 16',
                'unit' => 'bungkus',
                'product_type' => 'finished',
                'description' => 'Rokok kretek tangan Jawa Mulia kemasan isi 16 batang',
                'status' => 'active',
                'good_stock' => 1100,
                'rejected_stock' => 10,
            ],
        ];

        $products = [];
        foreach ($productsData as $prodData) {
            $goodStock = $prodData['good_stock'];
            $rejectedStock = $prodData['rejected_stock'];
            unset($prodData['good_stock'], $prodData['rejected_stock']);

            $product = Product::updateOrCreate(
                ['code' => $prodData['code']],
                $prodData
            );

            ProductStock::updateOrCreate(
                ['product_id' => $product->id, 'stock_type' => 'good'],
                ['quantity' => $goodStock]
            );

            ProductStock::updateOrCreate(
                ['product_id' => $product->id, 'stock_type' => 'rejected'],
                ['quantity' => $rejectedStock]
            );

            $products[$product->code] = $product;
        }

        // 6b. Production Standards (production_standards)
        $productionStandardsData = [
            ['product' => 'PRD-SF-001', 'min' => 590, 'max' => 610],
            ['product' => 'PRD-SF-002', 'min' => 580, 'max' => 600],
            ['product' => 'PRD-FN-001', 'min' => 12, 'max' => 12],
            ['product' => 'PRD-FN-002', 'min' => 16, 'max' => 16],
        ];

        foreach ($productionStandardsData as $standardData) {
            ProductionStandards::updateOrCreate(
                ['product_id' => $products[$standardData['product']]->id],
                [
                    'min' => $standardData['min'],
                    'max' => $standardData['max'],
                ]
            );
        }

        // 7. Product Transactions (product_transaction)
        $productTransactionsData = [
            [
                'product' => 'PRD-FN-001',
                'transaction_type' => 'in',
                'quantity' => 500,
                'transaction_date' => now()->subDays(3)->toDateString(),
                'status' => 'approved',
                'created_by' => $prodAdmin->id,
                'notes' => 'Hasil produksi siap jual batch pagi',
            ],
            [
                'product' => 'PRD-FN-001',
                'transaction_type' => 'out',
                'quantity' => 200,
                'transaction_date' => now()->subDays(1)->toDateString(),
                'status' => 'approved',
                'created_by' => $mktAdmin->id,
                'notes' => 'Pengiriman pesanan distributor wilayah Surabaya',
            ],
            [
                'product' => 'PRD-FN-002',
                'transaction_type' => 'out',
                'quantity' => 150,
                'transaction_date' => now()->toDateString(),
                'status' => 'pending',
                'created_by' => $mktAdmin->id,
                'notes' => 'Menunggu konfirmasi pengiriman agen Malang',
            ],
        ];

        foreach ($productTransactionsData as $ptData) {
            ProductTransaction::firstOrCreate(
                [
                    'product_id' => $products[$ptData['product']]->id,
                    'transaction_type' => $ptData['transaction_type'],
                    'quantity' => $ptData['quantity'],
                    'notes' => $ptData['notes'],
                ],
                [
                    'transaction_date' => $ptData['transaction_date'],
                    'status' => $ptData['status'],
                    'created_by' => $ptData['created_by'],
                ]
            );
        }

        // 8. BOM Items (bom_items)
        $bomData = [
            'PRD-SF-001' => [
                ['material' => 'Tembakau Kasturi', 'quantity' => 1.5],
                ['material' => 'Tembakau Madura', 'quantity' => 0.75],
                ['material' => 'Cengkeh Rajang', 'quantity' => 0.5],
                ['material' => 'Saus Tembakau Spesial', 'quantity' => 0.15],
                ['material' => 'Kertas Ambri', 'quantity' => 1],
                ['material' => 'Lem Rokok', 'quantity' => 0.1],
            ],
            'PRD-SF-002' => [
                ['material' => 'Tembakau Kasturi', 'quantity' => 1.8],
                ['material' => 'Cengkeh Rajang', 'quantity' => 0.65],
                ['material' => 'Saus Tembakau Spesial', 'quantity' => 0.2],
                ['material' => 'Kertas Ambri', 'quantity' => 1],
                ['material' => 'Lem Rokok', 'quantity' => 0.1],
            ],
            'PRD-FN-001' => [
                ['material' => 'Etiket Jawa Mulia 12', 'quantity' => 1],
                ['material' => 'Pita Cukai SKT', 'quantity' => 1],
                ['material' => 'Lem Rokok', 'quantity' => 0.05],
            ],
            'PRD-FN-002' => [
                ['material' => 'Etiket Jawa Mulia 16', 'quantity' => 1],
                ['material' => 'Pita Cukai SKT', 'quantity' => 1],
                ['material' => 'Lem Rokok', 'quantity' => 0.05],
            ],
        ];

        foreach ($bomData as $productCode => $items) {
            $product = $products[$productCode];
            foreach ($items as $item) {
                BomItem::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'material_id' => $materials[$item['material']]->id,
                    ],
                    [
                        'quantity' => $item['quantity'],
                    ]
                );
            }
        }

        // 9. Production Days (production_days) & Giling Logs (production_log)
        $dayYesterday = ProductionDay::updateOrCreate(
            ['production_date' => now()->subDay()->toDateString()],
            [
                'output_product_id' => $products['PRD-SF-001']->id,
                'tobacco_material_id' => $materials['Tembakau Kasturi']->id,
                'status' => 'open',
                'notes' => 'Produksi harian reguler',
            ]
        );

        $dayToday = ProductionDay::updateOrCreate(
            ['production_date' => now()->toDateString()],
            [
                'output_product_id' => $products['PRD-SF-002']->id,
                'tobacco_material_id' => $materials['Tembakau Kasturi']->id,
                'status' => 'open',
                'notes' => 'Produksi harian varian spesial',
            ]
        );

        $gilingStationIds = [
            $stations['Meja Giling 1']->id,
            $stations['Meja Giling 2']->id,
        ];
        $dayYesterday->workingStations()->syncWithoutDetaching($gilingStationIds);
        $dayToday->workingStations()->syncWithoutDetaching($gilingStationIds);

        $productionLogsData = [
            [
                'day' => $dayYesterday,
                'employee' => 'Siti Aminah',
                'station' => 'Meja Giling 1',
                'batch_number' => 1,
                'tobacco_used' => 1.0,
                'produced_qty' => 585,
                'rejected_qty' => 15,
            ],
            [
                'day' => $dayYesterday,
                'employee' => 'Siti Aminah',
                'station' => 'Meja Giling 1',
                'batch_number' => 2,
                'tobacco_used' => 1.0,
                'produced_qty' => 590,
                'rejected_qty' => 10,
            ],
            [
                'day' => $dayYesterday,
                'employee' => 'Dewi Lestari',
                'station' => 'Meja Giling 2',
                'batch_number' => 1,
                'tobacco_used' => 1.5,
                'produced_qty' => 875,
                'rejected_qty' => 25,
            ],
            [
                'day' => $dayToday,
                'employee' => 'Siti Aminah',
                'station' => 'Meja Giling 1',
                'batch_number' => 1,
                'tobacco_used' => 1.0,
                'produced_qty' => 592,
                'rejected_qty' => 8,
            ],
            [
                'day' => $dayToday,
                'employee' => 'Siti Aminah',
                'station' => 'Meja Giling 1',
                'batch_number' => 2,
                'tobacco_used' => 0.5,
                'produced_qty' => 294,
                'rejected_qty' => 6,
            ],
        ];

        foreach ($productionLogsData as $logData) {
            /** @var ProductionDay $day */
            $day = $logData['day'];

            ProductionLog::updateOrCreate(
                [
                    'production_day_id' => $day->id,
                    'employee_id' => $employees[$logData['employee']]->id,
                    'batch_number' => $logData['batch_number'],
                ],
                [
                    'station_id' => $stations[$logData['station']]->id,
                    'output_product_id' => $day->output_product_id,
                    'tobacco_used' => $logData['tobacco_used'],
                    'produced_qty' => $logData['produced_qty'],
                    'rejected_qty' => $logData['rejected_qty'],
                    'production_date' => $day->production_date->toDateString(),
                ]
            );
        }

        // 10. Packing Days (packing_days) & Packing Logs (packing_logs)
        $packingToday = PackingDay::updateOrCreate(
            ['packing_date' => now()->toDateString()],
            [
                'input_product_id' => $products['PRD-SF-001']->id,
                'output_product_id' => $products['PRD-FN-001']->id,
                'sticks_per_pack' => 12,
                'status' => 'open',
                'notes' => 'Pengemasan harian Jawa Mulia Kretek 12',
            ]
        );
        $packingToday->workingStations()->syncWithoutDetaching([$stations['Meja Kemas 1']->id]);

        PackingLog::updateOrCreate(
            [
                'packing_day_id' => $packingToday->id,
                'employee_id' => $employees['Rina Wati']->id,
                'batch_number' => 1,
            ],
            [
                'station_id' => $stations['Meja Kemas 1']->id,
                'input_product_id' => $packingToday->input_product_id,
                'output_product_id' => $packingToday->output_product_id,
                'product_used' => 2400,
                'packed_qty' => 198,
                'rejected_qty' => 24,
                'packing_date' => $packingToday->packing_date->toDateString(),
            ]
        );
    }
}
