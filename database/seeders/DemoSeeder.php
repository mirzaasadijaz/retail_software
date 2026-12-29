<?php

namespace Database\Seeders;

use App\Enums\MovementType;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Fictional shop with 30 days of stock movements. The people, products and
 * SKUs are invented. Every movement goes through InventoryService, so the demo
 * data obeys the same rules as data entered by hand.
 */
class DemoSeeder extends Seeder
{
    /** name, SKU, price, opening stock, typical daily usage, description */
    private const PRODUCTS = [
        ['Basmati Rice 5 kg', 'GRO-RICE-5K', 2150, 90, 5, 'Long grain rice, sealed bag.'],
        ['Whole Wheat Flour 10 kg', 'GRO-FLOUR-10K', 1380, 70, 4, 'Stone-ground flour.'],
        ['Sunflower Oil 1 L', 'GRO-OIL-1L', 565, 140, 8, 'Refined cooking oil.'],
        ['Red Lentils 1 kg', 'GRO-LENT-1K', 340, 110, 5, null],
        ['Black Tea 475 g', 'BEV-TEA-475', 890, 85, 4, 'Loose leaf blend.'],
        ['Instant Coffee 100 g', 'BEV-COF-100', 1240, 30, 2, 'Freeze-dried, glass jar.'],
        ['Orange Juice 1 L', 'BEV-ORJ-1L', 420, 60, 6, 'Keep refrigerated after opening.'],
        ['Mineral Water 1.5 L', 'BEV-WAT-15', 95, 300, 18, null],
        ['Full Cream Milk 1 L', 'DAI-MILK-1L', 310, 120, 11, 'UHT, long life.'],
        ['Salted Butter 200 g', 'DAI-BUT-200', 640, 32, 2, null],
        ['Dish Soap 500 ml', 'HOM-SOAP-500', 285, 75, 3, 'Lemon scent.'],
        ['Laundry Powder 2 kg', 'HOM-LAUN-2K', 1120, 44, 2, null],
        ['Kitchen Towels 2 pack', 'HOM-TOWL-2P', 390, 28, 3, null],
        ['LED Bulb 12 W', 'ELE-BULB-12', 350, 95, 3, 'Warm white, E27.'],
        ['AA Batteries 4 pack', 'ELE-BATT-4P', 460, 48, 2, 'Alkaline.'],
        ['Notebook A5', 'STA-NOTE-A5', 180, 130, 4, '120 ruled pages.'],
        ['Ballpoint Pens 10 pack', 'STA-PENS-10', 250, 24, 1, 'Blue ink.'],
        ['Gift Wrap Roll', null, 150, 12, 1, 'Assorted patterns, no SKU assigned.'],
    ];

    private const REMOVAL_NOTES = ['Counter sales', 'Counter sales', 'Counter sales', 'Phone order', 'Damaged in storage'];

    public function run(InventoryService $inventory): void
    {
        if (app()->isProduction() && ! config('retail.demo.enabled')) {
            $this->command?->error('Demo data is disabled in production. Set DEMO_MODE=true on a demo server only.');

            return;
        }

        if (User::query()->exists() || Product::withTrashed()->exists()) {
            $this->command?->warn('The database already holds users or products, so no demo data was added.');

            return;
        }

        mt_srand(2026); // Same demo data on every run.

        try {
            DB::transaction(fn () => $this->seed($inventory));
        } finally {
            Carbon::setTestNow();
            mt_srand();
        }

        $this->command?->info('Demo accounts: admin@example.com and staff@example.com');
    }

    private function seed(InventoryService $inventory): void
    {
        $admin = $this->user('Sana Demo', 'admin@example.com', UserRole::Admin);
        $staff = $this->user('Bilal Demo', 'staff@example.com', UserRole::Staff);

        $start = today()->subDays(30);
        $products = [];

        foreach (self::PRODUCTS as $i => [$name, $sku, $price, $stock, $usage, $description]) {
            Carbon::setTestNow($start->copy()->setTime(9, $i * 3));
            $product = $inventory->createProduct(compact('name', 'sku', 'price', 'description'), $stock, $admin);
            $products[] = [$product->id, $stock, $usage, $stock];
        }

        // Up to yesterday, so no movement is ever dated in the future.
        for ($day = 1; $day < 30; $day++) {
            $minute = 0;

            foreach ($products as $i => [$id, $opening, $usage, $balance]) {
                // Restock most products when they run down; leave every fourth to run low.
                if ($i % 4 !== 2 && $balance < $opening * 0.3) {
                    Carbon::setTestNow($start->copy()->addDays($day)->setTime(10, $minute % 60));
                    $balance = $inventory->record($id, MovementType::Add, (int) round($opening * 0.7), $admin, 'Supplier delivery')->balance_after;
                }

                if (mt_rand(1, 100) <= 55 && $balance > 0) {
                    $quantity = min($balance, mt_rand(1, $usage * 3));
                    Carbon::setTestNow($start->copy()->addDays($day)->setTime(12 + intdiv($minute, 60), $minute % 60));
                    $note = self::REMOVAL_NOTES[mt_rand(0, count(self::REMOVAL_NOTES) - 1)];
                    $balance = $inventory->record($id, MovementType::Use, $quantity, $staff, $note)->balance_after;
                }

                $products[$i][3] = $balance;
                $minute += 11;
            }
        }
    }

    private function user(string $name, string $email, UserRole $role): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => config('retail.demo.password')]);
        $user->role = $role;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }
}
