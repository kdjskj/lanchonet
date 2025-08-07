<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Category;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Settings;
use App\Models\WhatsappSession;
use App\Models\LoyaltyPoints;
use App\Models\User;

class WhatsAppBotController extends Controller
{
    public function webhook(Request $request)
    {
        // Verificar se é uma mensagem do WhatsApp
        if (!$request->has('Body') || !$request->has('From')) {
            return response('OK', 200);
        }
        
        $from = $request->input('From');
        $body = trim($request->input('Body'));
        $phoneNumber = str_replace('whatsapp:', '', $from);
        
        // Buscar ou criar sessão do usuário
        $session = WhatsappSession::firstOrCreate(
            ['phone_number' => $phoneNumber],
            ['session_data' => json_encode(['step' => 'menu', 'cart' => []])]
        );
        
        $sessionData = json_decode($session->session_data, true);
        
        // Processar mensagem
        $response = $this->processMessage($body, $sessionData, $phoneNumber);
        
        // Atualizar sessão
        $session->update(['session_data' => json_encode($sessionData)]);
        
        // Retornar resposta TwiML
        return response($this->generateTwiML($response), 200)
               ->header('Content-Type', 'text/xml');
    }
    
    private function processMessage($message, &$sessionData, $phoneNumber)
    {
        $settings = Settings::first();
        $step = $sessionData['step'] ?? 'menu';
        
        switch ($step) {
            case 'menu':
                return $this->handleMainMenu($message, $sessionData);
                
            case 'category_selection':
                return $this->handleCategorySelection($message, $sessionData);
                
            case 'product_selection':
                return $this->handleProductSelection($message, $sessionData);
                
            case 'product_customization':
                return $this->handleProductCustomization($message, $sessionData);
                
            case 'cart_review':
                return $this->handleCartReview($message, $sessionData);
                
            case 'checkout':
                return $this->handleCheckout($message, $sessionData, $phoneNumber);
                
            case 'loyalty_check':
                return $this->handleLoyaltyCheck($message, $sessionData, $phoneNumber);
                
            default:
                return $this->showMainMenu($sessionData);
        }
    }
    
    private function handleMainMenu($message, &$sessionData)
    {
        $message = strtolower($message);
        
        switch ($message) {
            case '1':
                return $this->showCategories($sessionData);
            case '2':
                return $this->showCart($sessionData);
            case '3':
                $sessionData['step'] = 'loyalty_check';
                return "🌟 *PROGRAMA DE FIDELIDADE* 🌟\n\nPor favor, digite seu nome completo para verificar seus pontos:";
            case '4':
                return $this->showInfo();
            default:
                return $this->showMainMenu($sessionData);
        }
    }
    
    private function showMainMenu(&$sessionData)
    {
        $sessionData['step'] = 'menu';
        $settings = Settings::first();
        
        $menu = "🍔 *BEM-VINDO À " . strtoupper($settings->site_name ?? 'LANCHONETE') . "!* 🍔\n\n";
        $menu .= "Escolha uma opção:\n\n";
        $menu .= "1️⃣ Ver Cardápio\n";
        $menu .= "2️⃣ Ver Carrinho\n";
        $menu .= "3️⃣ Programa de Fidelidade\n";
        $menu .= "4️⃣ Informações\n\n";
        $menu .= "Digite o número da opção desejada:";
        
        return $menu;
    }
    
    private function showCategories(&$sessionData)
    {
        $categories = Category::where('status', true)->get();
        
        if ($categories->isEmpty()) {
            return "😔 Desculpe, não temos produtos disponíveis no momento.\n\nDigite *menu* para voltar ao início.";
        }
        
        $sessionData['step'] = 'category_selection';
        
        $response = "🍽️ *CATEGORIAS DISPONÍVEIS* 🍽️\n\n";
        
        foreach ($categories as $index => $category) {
            $response .= ($index + 1) . "️⃣ " . $category->name . "\n";
        }
        
        $response .= "\n0️⃣ Voltar ao Menu Principal\n\n";
        $response .= "Digite o número da categoria:";
        
        return $response;
    }
    
    private function handleCategorySelection($message, &$sessionData)
    {
        if ($message === '0') {
            return $this->showMainMenu($sessionData);
        }
        
        $categories = Category::where('status', true)->get();
        $categoryIndex = (int)$message - 1;
        
        if ($categoryIndex < 0 || $categoryIndex >= $categories->count()) {
            return "❌ Opção inválida. Digite um número válido ou 0 para voltar.";
        }
        
        $category = $categories[$categoryIndex];
        $products = $category->products()->where('status', true)->get();
        
        if ($products->isEmpty()) {
            return "😔 Esta categoria não possui produtos disponíveis.\n\nDigite outro número ou 0 para voltar.";
        }
        
        $sessionData['step'] = 'product_selection';
        $sessionData['selected_category'] = $category->id;
        
        $response = "🍔 *" . strtoupper($category->name) . "* 🍔\n\n";
        
        foreach ($products as $index => $product) {
            $response .= ($index + 1) . "️⃣ *" . $product->name . "*\n";
            if ($product->description) {
                $response .= "   " . $product->description . "\n";
            }
            $response .= "   💰 R$ " . number_format($product->base_price, 2, ',', '.') . "\n\n";
        }
        
        $response .= "0️⃣ Voltar às Categorias\n\n";
        $response .= "Digite o número do produto:";
        
        return $response;
    }
    
    private function handleProductSelection($message, &$sessionData)
    {
        if ($message === '0') {
            return $this->showCategories($sessionData);
        }
        
        $category = Category::find($sessionData['selected_category']);
        $products = $category->products()->where('status', true)->get();
        $productIndex = (int)$message - 1;
        
        if ($productIndex < 0 || $productIndex >= $products->count()) {
            return "❌ Opção inválida. Digite um número válido ou 0 para voltar.";
        }
        
        $product = $products[$productIndex];
        $sessionData['step'] = 'product_customization';
        $sessionData['selected_product'] = $product->id;
        $sessionData['current_item'] = [
            'product_id' => $product->id,
            'variants' => [],
            'observations' => '',
            'quantity' => 1
        ];
        
        $response = "🍔 *" . strtoupper($product->name) . "* 🍔\n\n";
        $response .= $product->description . "\n\n";
        $response .= "💰 Preço base: R$ " . number_format($product->base_price, 2, ',', '.') . "\n\n";
        
        // Verificar se tem personalizações disponíveis
        $hasCustomizations = false;
        
        if ($category->allow_flavors) {
            $flavors = $product->variants()->where('type', 'flavor')->where('active', true)->get();
            if ($flavors->count() > 0) {
                $hasCustomizations = true;
                $response .= "🌟 *SABORES DISPONÍVEIS:*\n";
                foreach ($flavors as $index => $flavor) {
                    $price = $flavor->additional_price > 0 ? " (+R$ " . number_format($flavor->additional_price, 2, ',', '.') . ")" : "";
                    $response .= ($index + 1) . ". " . $flavor->name . $price . "\n";
                }
                $response .= "\n";
            }
        }
        
        if (!$hasCustomizations) {
            // Produto sem personalizações, adicionar direto ao carrinho
            $this->addToCart($sessionData);
            return "✅ *" . $product->name . "* adicionado ao carrinho!\n\n" . $this->showCartOptions($sessionData);
        }
        
        $response .= "Digite o número do sabor desejado ou 'pular' para continuar:";
        
        return $response;
    }
    
    private function addToCart(&$sessionData)
    {
        if (!isset($sessionData['cart'])) {
            $sessionData['cart'] = [];
        }
        
        $sessionData['cart'][] = $sessionData['current_item'];
        unset($sessionData['current_item']);
    }
    
    private function showCart(&$sessionData)
    {
        if (!isset($sessionData['cart']) || empty($sessionData['cart'])) {
            return "🛒 Seu carrinho está vazio!\n\nDigite *menu* para ver o cardápio.";
        }
        
        $sessionData['step'] = 'cart_review';
        
        $response = "🛒 *SEU CARRINHO* 🛒\n\n";
        $total = 0;
        
        foreach ($sessionData['cart'] as $index => $item) {
            $product = Product::find($item['product_id']);
            $itemPrice = $product->base_price;
            
            $response .= ($index + 1) . ". *" . $product->name . "*\n";
            $response .= "   Qtd: " . $item['quantity'] . "\n";
            $response .= "   Preço: R$ " . number_format($itemPrice * $item['quantity'], 2, ',', '.') . "\n\n";
            
            $total += $itemPrice * $item['quantity'];
        }
        
        $response .= "💰 *TOTAL: R$ " . number_format($total, 2, ',', '.') . "*\n\n";
        $response .= "1️⃣ Finalizar Pedido\n";
        $response .= "2️⃣ Continuar Comprando\n";
        $response .= "3️⃣ Limpar Carrinho\n";
        $response .= "0️⃣ Menu Principal\n\n";
        $response .= "Digite sua opção:";
        
        return $response;
    }
    
    private function showCartOptions(&$sessionData)
    {
        $response = "O que deseja fazer agora?\n\n";
        $response .= "1️⃣ Ver Carrinho\n";
        $response .= "2️⃣ Continuar Comprando\n";
        $response .= "0️⃣ Menu Principal\n\n";
        $response .= "Digite sua opção:";
        
        return $response;
    }
    
    private function handleCartReview($message, &$sessionData)
    {
        switch ($message) {
            case '1':
                $sessionData['step'] = 'checkout';
                return "📝 *FINALIZAR PEDIDO* 📝\n\nPor favor, digite seu nome completo:";
            case '2':
                return $this->showCategories($sessionData);
            case '3':
                $sessionData['cart'] = [];
                return "🗑️ Carrinho limpo!\n\n" . $this->showMainMenu($sessionData);
            case '0':
                return $this->showMainMenu($sessionData);
            default:
                return "❌ Opção inválida. Digite um número válido.";
        }
    }
    
    private function showInfo()
    {
        $settings = Settings::first();
        
        $response = "ℹ️ *INFORMAÇÕES* ℹ️\n\n";
        $response .= "🏪 " . ($settings->site_name ?? 'Lanchonete') . "\n\n";
        
        if ($settings && $settings->opening_hours) {
            $response .= "🕒 Horário: " . $settings->opening_hours . "\n\n";
        }
        
        $response .= "📱 Para fazer pedidos, use este chat!\n\n";
        $response .= "Digite *menu* para voltar ao início.";
        
        return $response;
    }
    
    private function generateTwiML($message)
    {
        return '<?xml version="1.0" encoding="UTF-8"?>' .
               '<Response>' .
               '<Message>' . htmlspecialchars($message) . '</Message>' .
               '</Response>';
    }
    
    private function handleProductCustomization($message, &$sessionData)
    {
        // Implementação simplificada - adiciona produto ao carrinho
        $this->addToCart($sessionData);
        $product = Product::find($sessionData['selected_product']);
        
        return "✅ *" . $product->name . "* adicionado ao carrinho!\n\n" . $this->showCartOptions($sessionData);
    }
    
    private function handleCheckout($message, &$sessionData, $phoneNumber)
    {
        // Implementação do checkout com seleção de bairro
        if (!isset($sessionData['checkout_step'])) {
            $sessionData['checkout_step'] = 'name';
            $sessionData['checkout_data'] = ['name' => $message];
            return "📍 Agora digite seu endereço completo para entrega:";
        }
        
        if ($sessionData['checkout_step'] === 'name') {
            $sessionData['checkout_step'] = 'address';
            $sessionData['checkout_data']['address'] = $message;
            
            // Mostrar bairros disponíveis
            $neighborhoods = \App\Models\Neighborhood::all();
            if ($neighborhoods->isEmpty()) {
                $sessionData['checkout_step'] = 'payment';
                $sessionData['checkout_data']['neighborhood_id'] = null;
                $sessionData['checkout_data']['delivery_fee'] = 0;
                return "💳 Como deseja pagar?\n\n1️⃣ Dinheiro\n2️⃣ PIX\n3️⃣ Cartão\n\nDigite o número:";
            }
            
            $sessionData['checkout_step'] = 'neighborhood';
            $response = "🏘️ *SELECIONE SEU BAIRRO:*\n\n";
            foreach ($neighborhoods as $index => $neighborhood) {
                $fee = $neighborhood->delivery_fee > 0 ? " (+R$ " . number_format($neighborhood->delivery_fee, 2, ',', '.') . ")" : " (Grátis)";
                $response .= ($index + 1) . "️⃣ " . $neighborhood->name . $fee . "\n";
            }
            $response .= "\nDigite o número do seu bairro:";
            return $response;
        }
        
        if ($sessionData['checkout_step'] === 'neighborhood') {
            $neighborhoods = \App\Models\Neighborhood::all();
            $neighborhoodIndex = (int)$message - 1;
            
            if ($neighborhoodIndex < 0 || $neighborhoodIndex >= $neighborhoods->count()) {
                return "❌ Bairro inválido. Digite um número válido.";
            }
            
            $neighborhood = $neighborhoods[$neighborhoodIndex];
            $sessionData['checkout_step'] = 'payment';
            $sessionData['checkout_data']['neighborhood_id'] = $neighborhood->id;
            $sessionData['checkout_data']['delivery_fee'] = $neighborhood->delivery_fee;
            
            return "💳 Como deseja pagar?\n\n1️⃣ Dinheiro\n2️⃣ PIX\n3️⃣ Cartão\n\nDigite o número:";
        }
        
        if ($sessionData['checkout_step'] === 'payment') {
            $paymentMethods = ['', 'Dinheiro', 'PIX', 'Cartão'];
            $sessionData['checkout_data']['payment'] = $paymentMethods[$message] ?? 'Dinheiro';
            
            // Criar pedido
            $total = 0;
            $orderSummary = "";
            foreach ($sessionData['cart'] as $item) {
                $product = Product::find($item['product_id']);
                $itemPrice = $product->base_price;
                
                $orderSummary .= "- " . $product->name . " (Qtd: " . $item['quantity'] . ") - R$ " . number_format($itemPrice * $item['quantity'], 2, ',', '.') . "\n";

                if (!empty($item['variants'])) {
                    foreach ($item['variants'] as $variantType => $variantIds) {
                        if (!empty($variantIds)) {
                            $variants = \App\Models\ProductVariant::whereIn('id', $variantIds)->pluck('name')->implode(', ');
                            $orderSummary .= "  " . ucfirst($variantType) . ": " . $variants . "\n";
                        }
                    }
                }
                if (!empty($item['observations'])) {
                    $orderSummary .= "  Obs: " . $item['observations'] . "\n";
                }
                $orderSummary .= "\n";

                $total += $itemPrice * $item['quantity'];
            }
            
            // Adicionar taxa de entrega ao total
            $total += $sessionData['checkout_data']['delivery_fee'] ?? 0;

            $order = Order::create([
                'customer_name' => $sessionData['checkout_data']['name'],
                'customer_whatsapp' => $phoneNumber,
                'customer_address' => $sessionData['checkout_data']['address'],
                'payment_method' => $sessionData['checkout_data']['payment'],
                'total_price' => $total,
                'status' => 'pending',
                'neighborhood_id' => $sessionData['checkout_data']['neighborhood_id'] ?? null,
                'delivery_fee' => $sessionData['checkout_data']['delivery_fee'] ?? 0,
            ]);
            
            // Criar itens do pedido
            foreach ($sessionData['cart'] as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => Product::find($item['product_id'])->base_price,
                    'selected_flavors' => $item['variants']['flavor'] ?? [],
                    'selected_addons' => $item['variants']['addon'] ?? [],
                    'selected_complements' => $item['variants']['complement'] ?? [],
                    'selected_drinks' => $item['variants']['drink'] ?? [],
                    'observations' => $item['observations'] ?? null,
                ]);
            }
            
            // Limpar carrinho e resetar sessão
            $sessionData['cart'] = [];
            $sessionData['step'] = 'menu';
            unset($sessionData['checkout_step']);
            unset($sessionData['checkout_data']);
            
            $whatsappMessage = "*NOVO PEDIDO RECEBIDO!*\n\n" .
                               "*Número do Pedido:* #" . $order->id . "\n" .
                               "*Cliente:* " . $order->customer_name . "\n" .
                               "*Endereço:* " . $order->customer_address . "\n" .
                               "*Bairro:* " . ($order->neighborhood->name ?? "Não informado") . "\n" .
                               "*Taxa de Entrega:* R$ " . number_format($order->delivery_fee, 2, ',', '.') . "\n" .
                               "*Método de Pagamento:* " . $order->payment_method . "\n\n" .
                               "*Itens do Pedido:*\n" .
                               $orderSummary .
                               "*Total:* R$ " . number_format($order->total_price, 2, ',', '.') . "\n\n" .
                               "Por favor, confirme o pedido e o tempo de entrega.";

            // Redirecionar para o WhatsApp
            $settings = Settings::first();
            $whatsappLink = "https://api.whatsapp.com/send?phone=" . ($settings->whatsapp_number ?? '') . "&text=" . urlencode($whatsappMessage);
            return "✅ Pedido finalizado com sucesso! Clique no link para enviar o pedido para a lanchonete:\n" . $whatsappLink;
        }
        
        return "❌ Erro no processamento do pedido. Tente novamente.";
    }
    
    private function handleLoyaltyCheck($message, &$sessionData, $phoneNumber)
    {
        // Implementação simplificada do programa de fidelidade
        $sessionData['step'] = 'menu';
        return "🌟 Obrigado pelo interesse no programa de fidelidade!\n\nEm breve teremos novidades para você.\n\nDigite *menu* para voltar ao início.";
    }
}

