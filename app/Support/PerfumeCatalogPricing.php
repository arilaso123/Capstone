<?php

namespace App\Support;

final class PerfumeCatalogPricing
{
    /**
     * Authoritative 3-size variant pricing (35 ml, 60 ml, 100 ml) with distinct prices
     * and vendor procurement cost_price for all 15 official In Parfume best-sellers.
     *
     * @return array<string, array<int, array{price:int, cost_price:int}>>
     */
    public static function officialMatrix(): array
    {
        return [
            'Baccarat Rouge 540' => [
                35 => ['price' => 72000, 'cost_price' => 42000],
                60 => ['price' => 125000, 'cost_price' => 74000],
                100 => ['price' => 189000, 'cost_price' => 112000],
            ],
            'Christian Dior Sauvage EDP' => [
                35 => ['price' => 58000, 'cost_price' => 34000],
                60 => ['price' => 98000, 'cost_price' => 58000],
                100 => ['price' => 148000, 'cost_price' => 88000],
            ],
            'Creed Aventus' => [
                35 => ['price' => 75000, 'cost_price' => 45000],
                60 => ['price' => 132000, 'cost_price' => 79000],
                100 => ['price' => 198000, 'cost_price' => 118000],
            ],
            "YSL Libre L'Absolu Platine" => [
                35 => ['price' => 68000, 'cost_price' => 40000],
                60 => ['price' => 118000, 'cost_price' => 70000],
                100 => ['price' => 176000, 'cost_price' => 105000],
            ],
            'Chanel No. 5' => [
                35 => ['price' => 62000, 'cost_price' => 36000],
                60 => ['price' => 105000, 'cost_price' => 62000],
                100 => ['price' => 158000, 'cost_price' => 94000],
            ],
            'Bvlgari Aqua Pour Homme' => [
                35 => ['price' => 52000, 'cost_price' => 30000],
                60 => ['price' => 89000, 'cost_price' => 52000],
                100 => ['price' => 135000, 'cost_price' => 80000],
            ],
            'Carolina Herrera 212 Sexy Men' => [
                35 => ['price' => 54000, 'cost_price' => 31000],
                60 => ['price' => 92000, 'cost_price' => 54000],
                100 => ['price' => 139000, 'cost_price' => 82000],
            ],
            'Etienne Aigner In Leather Man' => [
                35 => ['price' => 50000, 'cost_price' => 29000],
                60 => ['price' => 86000, 'cost_price' => 50000],
                100 => ['price' => 129000, 'cost_price' => 76000],
            ],
            'The Body Shop White Musk' => [
                35 => ['price' => 45000, 'cost_price' => 26000],
                60 => ['price' => 78000, 'cost_price' => 45000],
                100 => ['price' => 118000, 'cost_price' => 69000],
            ],
            'Parfums de Marly Delina' => [
                35 => ['price' => 74000, 'cost_price' => 44000],
                60 => ['price' => 129000, 'cost_price' => 77000],
                100 => ['price' => 195000, 'cost_price' => 116000],
            ],
            'Giorgio Armani Acqua Di Gio Absolu' => [
                35 => ['price' => 59000, 'cost_price' => 35000],
                60 => ['price' => 102000, 'cost_price' => 60000],
                100 => ['price' => 154000, 'cost_price' => 91000],
            ],
            'Azzaro The Most Wanted' => [
                35 => ['price' => 60000, 'cost_price' => 35000],
                60 => ['price' => 104000, 'cost_price' => 61000],
                100 => ['price' => 156000, 'cost_price' => 93000],
            ],
            'Maison Margiela By The Fireplace' => [
                35 => ['price' => 70000, 'cost_price' => 41000],
                60 => ['price' => 122000, 'cost_price' => 72000],
                100 => ['price' => 185000, 'cost_price' => 110000],
            ],
            'Diptyque Philosykos' => [
                35 => ['price' => 66000, 'cost_price' => 39000],
                60 => ['price' => 115000, 'cost_price' => 68000],
                100 => ['price' => 172000, 'cost_price' => 102000],
            ],
            'Parfums de Marly Layton' => [
                35 => ['price' => 76000, 'cost_price' => 45000],
                60 => ['price' => 135000, 'cost_price' => 80000],
                100 => ['price' => 205000, 'cost_price' => 122000],
            ],
        ];
    }

    /**
     * Resolve 35/60/100 ml variants for a product by name, or compute proportional fallback prices
     * from its base size/price for custom Owner-added products.
     *
     * @return array<int, array{price:int, cost_price:int}>
     */
    public static function variantsFor(string $productName, int $baseSizeMl = 60, float $basePrice = 95000): array
    {
        $matrix = self::officialMatrix();
        if (isset($matrix[$productName])) {
            return $matrix[$productName];
        }

        $base60 = match ($baseSizeMl) {
            35 => max(45000, (int) (round(($basePrice / 0.58) / 1000) * 1000)),
            100 => max(45000, (int) (round(($basePrice / 1.50) / 1000) * 1000)),
            default => max(45000, (int) (round($basePrice / 1000) * 1000)),
        };

        $price35 = max(35000, (int) (round(($base60 * 0.58) / 1000) * 1000));
        $price100 = (int) (round(($base60 * 1.50) / 1000) * 1000);

        return [
            35 => ['price' => $price35, 'cost_price' => (int) (round(($price35 * 0.58) / 1000) * 1000)],
            60 => ['price' => $base60, 'cost_price' => (int) (round(($base60 * 0.58) / 1000) * 1000)],
            100 => ['price' => $price100, 'cost_price' => (int) (round(($price100 * 0.58) / 1000) * 1000)],
        ];
    }
}
