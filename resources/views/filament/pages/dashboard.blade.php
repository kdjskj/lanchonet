<x-filament-panels::page>
    <x-filament-widgets::widgets
        :data="$this->data"
        :widgets="[
            \Filament\Widgets\StatsOverviewWidget::class => [
                \Filament\Widgets\StatsOverviewWidget\Stat::make("Pedidos Hoje", $ordersToday)
                    ->description("Pedidos recebidos hoje")
                    ->color("primary"),
                \Filament\Widgets\StatsOverviewWidget\Stat::make("Total Clientes", $totalCustomers)
                    ->description("Número total de clientes")
                    ->color("success"),
                \Filament\Widgets\StatsOverviewWidget\Stat::make("Produtos Ativos", $activeProducts)
                    ->description("Produtos disponíveis no cardápio")
                    ->color("info"),
                \Filament\Widgets\StatsOverviewWidget\Stat::make("Pedidos Pendentes", $pendingOrders)
                    ->description("Pedidos aguardando ação")
                    ->color("warning"),
                \Filament\Widgets\StatsOverviewWidget\Stat::make("Pedidos Entregues", $deliveredOrders)
                    ->description("Pedidos finalizados com sucesso")
                    ->color("success"),
            ],
        ]"
    />
</x-filament-panels::page>

