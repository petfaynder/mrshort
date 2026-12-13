<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class Gamification extends Cluster
{
    protected static ?string $navigationIcon = 'heroicon-o-trophy';

    protected static ?string $navigationLabel = 'Oyunlaştırma';

    protected static ?string $clusterBreadcrumb = 'Oyunlaştırma';

    protected static ?int $navigationSort = 40;
}
