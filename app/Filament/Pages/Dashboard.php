<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Order;
use App\Models\User;
use App\Models\Product;
use Carbon\Carbon;

class Dashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static string $view = 'filament.pages.dashboard';

    public $ordersToday;
    public $totalCustomers;
    public $activeProducts;
    public $pendingOrders;
    public $deliveredOrders;

    public function mount(): void
    {
        $this->ordersToday = Order::whereDate('created_at', Carbon::today())->count();
        $this->totalCustomers = User::count(); // Assuming all users are customers for now
        $this->activeProducts = Product::where('status', true)->count();
        $this->pendingOrders = Order::where('status', 'pending')->count();
        $this->deliveredOrders = Order::where('status', 'delivered')->count();
    }
}
