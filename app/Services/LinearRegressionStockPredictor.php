<?php

namespace App\Services;

class LinearRegressionStockPredictor
{
    /**
     * Hitung model linear y = slope * x + intercept dari seri harian pemakaian.
     *
     * @param array<int, float|int> $dailyUsage
     * @return array{slope: float, intercept: float, r_squared: float, forecast_usage: float, avg_daily_usage: float}
     */
    public function predict(array $dailyUsage, int $forecastDays): array
    {
        $dailyUsage = array_values(array_map(fn ($value) => (float) $value, $dailyUsage));
        $n = count($dailyUsage);

        if ($n === 0 || $forecastDays <= 0) {
            return [
                'slope' => 0.0,
                'intercept' => 0.0,
                'r_squared' => 0.0,
                'forecast_usage' => 0.0,
                'avg_daily_usage' => 0.0,
            ];
        }

        $sumX = 0.0;
        $sumY = 0.0;
        $sumXY = 0.0;
        $sumX2 = 0.0;

        foreach ($dailyUsage as $x => $y) {
            $sumX += $x;
            $sumY += $y;
            $sumXY += $x * $y;
            $sumX2 += $x * $x;
        }

        $denominator = ($n * $sumX2) - ($sumX * $sumX);

        if (abs($denominator) < 0.0000001) {
            $slope = 0.0;
            $intercept = $n > 0 ? $sumY / $n : 0.0;
        } else {
            $slope = (($n * $sumXY) - ($sumX * $sumY)) / $denominator;
            $intercept = ($sumY - ($slope * $sumX)) / $n;
        }

        $forecastUsage = 0.0;
        for ($x = $n; $x < $n + $forecastDays; $x++) {
            $forecastUsage += max(($slope * $x) + $intercept, 0.0);
        }

        $meanY = $sumY / $n;
        $totalVariation = 0.0;
        $residualVariation = 0.0;

        foreach ($dailyUsage as $x => $y) {
            $predicted = max(($slope * $x) + $intercept, 0.0);
            $totalVariation += ($y - $meanY) ** 2;
            $residualVariation += ($y - $predicted) ** 2;
        }

        $rSquared = $totalVariation > 0.0000001
            ? max(0.0, min(1.0, 1 - ($residualVariation / $totalVariation)))
            : 0.0;

        return [
            'slope' => $slope,
            'intercept' => $intercept,
            'r_squared' => $rSquared,
            'forecast_usage' => $forecastUsage,
            'avg_daily_usage' => $n > 0 ? $forecastUsage / $forecastDays : 0.0,
        ];
    }
}
