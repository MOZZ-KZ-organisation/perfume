<?php

namespace Database\Seeders;

use App\Models\BonusSetting;
use App\Models\Collection;
use App\Models\DeliveryMethod;
use App\Models\DeliveryZonePrice;
use App\Models\Document;
use App\Models\LoyaltyLevel;
use App\Models\Page;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // $settings = [
        //     [
        //         'key_name' => 'registration_bonus',
        //         'value' => 3000.00,
        //         'days_valid' => 30,
        //         'description' => 'Бонус за регистрацию в приложении',
        //     ],
        //     [
        //         'key_name' => 'birthday_bonus',
        //         'value' => 5000.00,
        //         'days_valid' => 30,
        //         'description' => 'Бонус на день рождения пользователя',
        //     ],
        // ];
        // foreach ($settings as $setting) {
        //     BonusSetting::updateOrCreate(
        //         ['key_name' => $setting['key_name']],
        //         $setting
        //     );
        // }
        // PickupPoint::create([
        //     'name'    => 'Kaspi Red Point',
        //     'address' => 'ул. Абая 25'
        // ]);
        // PickupPoint::create([
        //     'name'    => 'Halyk Bank Point',
        //     'address' => 'пр. Назарбаева 100'
        // ]);
        // Product::insert([
        //     [
        //         'name' => 'Parfum de Vie | Scented home diffuser',
        //         'description' => 'Аромат для дома, стойкий и стильный.',
        //         'price' => 22225,
        //         'discount' => 0,
        //         'is_new' => true,
        //     ],
        //     [
        //         'name' => 'Amber Gold | Scented home diffuser',
        //         'description' => 'Насыщенный аромат с восточными нотками.',
        //         'price' => 22225,
        //         'discount' => 10,
        //         'is_new' => false,
        //     ],
        //     [
        //         'name' => 'Blooming Desert | Eau de parfum',
        //         'description' => 'Цветочный аромат с нотами жасмина.',
        //         'price' => 35000,
        //         'discount' => 15,
        //         'is_new' => true,
        //     ],
        //     [
        //         'name' => 'Tengri | Eau de parfum',
        //         'description' => 'Свежий аромат для повседневного использования.',
        //         'price' => 28000,
        //         'discount' => 5,
        //         'is_new' => false,
        //     ],
        // ]);
        // $levels = [
        //     [
        //         'name'             => 'Новичок',
        //         'threshold'        => 0,
        //         'cashback_percent' => 3,
        //     ],
        //     [
        //         'name'             => 'Silver',
        //         'threshold'        => 50000,
        //         'cashback_percent' => 5,
        //     ],
        //     [
        //         'name'             => 'Gold',
        //         'threshold'        => 250000,
        //         'cashback_percent' => 7,
        //     ],
        //     [
        //         'name'             => 'Platinum',
        //         'threshold'        => 500000,
        //         'cashback_percent' => 10,
        //     ],
        // ];
        // foreach ($levels as $level) {
        //     LoyaltyLevel::updateOrCreate(
        //         ['name' => $level['name']],
        //         $level
        //     );
        // }
        // $discount = Collection::create([
        //     'name' => 'Скидки',
        //     'cover_image' => 'covers/discount.jpg',
        // ]);
        // $perfume = Collection::create([
        //     'name' => 'Парфюмерия',
        //     'cover_image' => 'covers/perfume.jpg',
        // ]);
        // $diffuser = Collection::create([
        //     'name' => 'Аромадиффузоры',
        //     'cover_image' => 'covers/diffuser.jpg',
        // ]);
        // $discount->products()->attach([1, 2]);  
        // $perfume->products()->attach([3]);      
        // $diffuser->products()->attach([4]);  
        // $rewards = [
        //     [
        //         'product_id'  => 1,
        //         'tokens_cost' => 10,
        //     ],
        //     [
        //         'product_id'  => 2,
        //         'tokens_cost' => 20,
        //     ],
        //     [
        //         'product_id'  => 3,
        //         'tokens_cost' => 30,
        //     ]
        // ];
        // foreach ($rewards as $reward) {
        //     Reward::updateOrCreate(
        //         ['product_id' => $reward['product_id']],
        //         ['tokens_cost' => $reward['tokens_cost']]
        //     );
        // }
        // $zones = [
        //     [
        //         'zone'  => 'kz_1',
        //         'price' => 0,
        //     ],
        //     [
        //         'zone'  => 'kz_2',
        //         'price' => 500,
        //     ],
        //     [
        //         'zone'  => 'kz_3',
        //         'price' => 1000,
        //     ],
        // ];
        // foreach ($zones as $zone) {
        //     DeliveryZonePrice::updateOrCreate(
        //         ['zone' => $zone['zone']],
        //         ['price' => $zone['price']]
        //     );
        // }
        // DeliveryMethod::updateOrCreate(
        //     ['code' => 'pickup'],
        //     ['name' => 'Самовывоз', 'is_active' => true]
        // );
        // DeliveryMethod::updateOrCreate(
        //     ['code' => 'courier'],
        //     ['name' => 'Доставка курьером', 'is_active' => true]
        // );
        // Page::updateOrCreate(
        //     ['key' => 'about'],
        //     [
        //         'title'   => 'О нас',
        //         'content' => "change"
        //     ]
        // );
        // $documents = [
        //     [
        //         'key'   => 'loyalty',
        //         'title' => 'Условия программы лояльности',
        //         'file_path' => 'documents/loyalty.pdf',
        //     ],
        //     [
        //         'key'   => 'offer',
        //         'title' => 'Публичная оферта',
        //         'file_path' => 'documents/offer.pdf',
        //     ],
        //     [
        //         'key'   => 'privacy',
        //         'title' => 'Политика обработки персональных данных',
        //         'file_path' => 'documents/privacy.pdf',
        //     ],
        // ];
        // foreach ($documents as $doc) {
        //     Document::updateOrCreate(
        //         ['key' => $doc['key']],
        //         $doc
        //     );
        // }
    }
}
