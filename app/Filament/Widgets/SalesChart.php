<?php

namespace App\Filament\Widgets;

use App\Support\StoreMetrics;
use Filament\Widgets\ChartWidget;

class SalesChart extends ChartWidget
{
    protected static ?int $sort = -8;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 2];

    protected ?string $heading = 'Sales overview';

    protected ?string $description = 'Last 30 days';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $sales = app(StoreMetrics::class)->dailySales(30);

        return [
            'datasets' => [
                [
                    'label' => 'Sales (Rs)',
                    'data' => array_values($sales),
                    'fill' => 'start',
                    'tension' => 0.35,
                    'pointRadius' => 0,
                ],
            ],
            'labels' => array_keys($sales),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'y' => ['beginAtZero' => true, 'suggestedMax' => 10000, 'grid' => ['drawBorder' => false]],
                'x' => ['grid' => ['display' => false], 'ticks' => ['maxTicksLimit' => 8]],
            ],
        ];
    }
}
