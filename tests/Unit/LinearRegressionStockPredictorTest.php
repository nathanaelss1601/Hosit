<?php

namespace Tests\Unit;

use App\Services\LinearRegressionStockPredictor;
use PHPUnit\Framework\TestCase;

class LinearRegressionStockPredictorTest extends TestCase
{
    public function test_linear_trend_predicts_future_usage(): void
    {
        $predictor = new LinearRegressionStockPredictor();

        $result = $predictor->predict([1.0, 2.0, 3.0, 4.0], 2);

        $this->assertEqualsWithDelta(1.0, $result['slope'], 0.000001);
        $this->assertEqualsWithDelta(1.0, $result['intercept'], 0.000001);
        $this->assertEqualsWithDelta(11.0, $result['forecast_usage'], 0.000001);
        $this->assertEqualsWithDelta(5.5, $result['avg_daily_usage'], 0.000001);
        $this->assertEqualsWithDelta(1.0, $result['r_squared'], 0.000001);
    }

    public function test_constant_usage_stays_constant(): void
    {
        $predictor = new LinearRegressionStockPredictor();

        $result = $predictor->predict([5.0, 5.0, 5.0], 7);

        $this->assertEqualsWithDelta(0.0, $result['slope'], 0.000001);
        $this->assertEqualsWithDelta(5.0, $result['intercept'], 0.000001);
        $this->assertEqualsWithDelta(35.0, $result['forecast_usage'], 0.000001);
    }

    public function test_negative_prediction_is_clamped_to_zero(): void
    {
        $predictor = new LinearRegressionStockPredictor();

        $result = $predictor->predict([10.0, 8.0, 6.0, 4.0], 7);

        $this->assertGreaterThanOrEqual(0.0, $result['forecast_usage']);
    }
}
