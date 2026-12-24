<?php

use App\Support\PerfumeCatalogPricing;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $officialMatrix = PerfumeCatalogPricing::officialMatrix();

        DB::table('products')->orderBy('id')->chunkById(100, function ($products) use ($now, $officialMatrix): void {
            foreach ($products as $product) {
                $isOfficial = isset($officialMatrix[$product->name]);
                $variants = PerfumeCatalogPricing::variantsFor(
                    (string) $product->name,
                    (int) ($product->size_ml ?: 60),
                    (float) ($product->price ?: 95000),
                );

                foreach ($variants as $sizeMl => $pricing) {
                    $existing = DB::table('product_variants')
                        ->where('product_id', $product->id)
                        ->where('size_ml', $sizeMl)
                        ->first();

                    if ($existing) {
                        if ($isOfficial) {
                            DB::table('product_variants')
                                ->where('id', $existing->id)
                                ->update([
                                    'price' => $pricing['price'],
                                    'cost_price' => $pricing['cost_price'],
                                    'updated_at' => $now,
                                ]);
                        }
                    } else {
                        DB::table('product_variants')->insert([
                            'product_id' => $product->id,
                            'size_ml' => $sizeMl,
                            'price' => $pricing['price'],
                            'cost_price' => $pricing['cost_price'],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }

                if ($isOfficial) {
                    DB::table('products')
                        ->where('id', $product->id)
                        ->update([
                            'size_ml' => 35,
                            'price' => $variants[35]['price'],
                            'updated_at' => $now,
                        ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Non-destructive data backfill: keep variants intact on rollback to protect active catalog selections.
    }
};
