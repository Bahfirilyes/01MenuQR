<?php

namespace Database\Seeders;

use App\Models\MenuView;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Compte administrateur + restaurant de démonstration.
 * Identifiants lus dans .env : MENUQR_ADMIN_EMAIL / MENUQR_ADMIN_PASSWORD,
 * MENUQR_DEMO_EMAIL / MENUQR_DEMO_PASSWORD.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('MENUQR_ADMIN_EMAIL', 'admin@menuqr.test')],
            ['name' => 'Administrateur', 'password' => env('MENUQR_ADMIN_PASSWORD', 'change-me-admin'), 'role' => 'admin']
        );

        $owner = User::updateOrCreate(
            ['email' => env('MENUQR_DEMO_EMAIL', 'demo@menuqr.test')],
            ['name' => 'Restaurant démo', 'password' => env('MENUQR_DEMO_PASSWORD', 'change-me-demo'), 'role' => 'owner']
        );

        if ($owner->restaurant) {
            return;
        }

        $r = new Restaurant([
            'name' => 'Dar El Yasmine',
            'slug' => 'dar-el-yasmine',
            'tagline' => ['fr' => 'Cuisine traditionnelle algérienne', 'ar' => 'مطبخ جزائري تقليدي', 'en' => 'Traditional Algerian cuisine'],
            'phone' => '0555 00 00 00',
            'whatsapp' => '213555000000',
            'address' => 'Rue Didouche Mourad',
            'wilaya' => 'Alger',
            'opening_hours' => 'Tous les jours, 11 h – 23 h',
            'color' => '#a8401f',
            'locales' => ['fr', 'ar', 'en'],
            'default_locale' => 'fr',
            'plan' => 'pro',
        ]);
        $r->owner()->associate($owner)->save();

        $menu = [
            [['fr' => 'Entrées', 'ar' => 'المقبلات', 'en' => 'Starters'], [
                [['fr' => 'Chorba frik', 'ar' => 'شوربة فريك', 'en' => 'Chorba frik'], ['fr' => 'Soupe de blé vert concassé, agneau, coriandre', 'ar' => 'حساء الفريك باللحم والكزبرة', 'en' => 'Cracked green wheat soup, lamb, coriander'], 450, true],
                [['fr' => 'Bourek à la viande', 'ar' => 'بوراك باللحم', 'en' => 'Meat bourek'], ['fr' => 'Feuille croustillante, viande hachée, œuf', 'ar' => 'ورقة مقرمشة، لحم مفروم وبيض', 'en' => 'Crispy pastry, minced meat, egg'], 300, false],
                [['fr' => 'Salade méchouia', 'ar' => 'سلاطة مشوية', 'en' => 'Mechouia salad'], ['fr' => 'Poivrons et tomates grillés, huile d\'olive', 'ar' => 'فلفل وطماطم مشوية بزيت الزيتون', 'en' => 'Grilled peppers and tomatoes, olive oil'], 400, false],
            ]],
            [['fr' => 'Plats', 'ar' => 'الأطباق الرئيسية', 'en' => 'Mains'], [
                [['fr' => 'Couscous royal', 'ar' => 'كسكس ملكي', 'en' => 'Royal couscous'], ['fr' => 'Semoule fine, légumes, merguez, poulet et agneau', 'ar' => 'كسكس بالخضر والمرقاز والدجاج ولحم الخروف', 'en' => 'Fine semolina, vegetables, merguez, chicken and lamb'], 1600, true],
                [['fr' => 'Tajine zitoune', 'ar' => 'طاجين الزيتون', 'en' => 'Olive tajine'], ['fr' => 'Poulet, olives vertes, champignons', 'ar' => 'دجاج بالزيتون والفطر', 'en' => 'Chicken, green olives, mushrooms'], 1200, false],
                [['fr' => 'Rechta', 'ar' => 'رشتة', 'en' => 'Rechta'], ['fr' => 'Pâtes fraîches, sauce blanche, poulet, navets', 'ar' => 'عجائن طازجة بالمرق الأبيض والدجاج واللفت', 'en' => 'Fresh noodles, white sauce, chicken, turnips'], 1100, false],
                [['fr' => 'Chakhchoukha', 'ar' => 'شخشوخة', 'en' => 'Chakhchoukha'], ['fr' => 'Galette émiettée, sauce rouge épicée, agneau', 'ar' => 'رقاق مفتت بالمرق الأحمر ولحم الخروف', 'en' => 'Shredded flatbread, spicy red sauce, lamb'], 1300, false],
            ]],
            [['fr' => 'Grillades', 'ar' => 'المشويات', 'en' => 'Grills'], [
                [['fr' => 'Brochettes d\'agneau', 'ar' => 'شواء لحم الخروف', 'en' => 'Lamb skewers'], ['fr' => 'Six brochettes, frites, salade', 'ar' => 'ستة أسياخ مع البطاطا والسلطة', 'en' => 'Six skewers, fries, salad'], 1400, false],
                [['fr' => 'Merguez grillées', 'ar' => 'مرقاز مشوي', 'en' => 'Grilled merguez'], ['fr' => 'Merguez maison, frites, salade', 'ar' => 'مرقاز منزلي مع البطاطا والسلطة', 'en' => 'Homemade merguez, fries, salad'], 1000, false],
            ]],
            [['fr' => 'Desserts', 'ar' => 'الحلويات', 'en' => 'Desserts'], [
                [['fr' => 'Kalb el louz', 'ar' => 'قلب اللوز', 'en' => 'Kalb el louz'], ['fr' => 'Semoule, amandes, sirop à la fleur d\'oranger', 'ar' => 'سميد ولوز وشراب ماء الزهر', 'en' => 'Semolina, almonds, orange blossom syrup'], 250, true],
                [['fr' => 'Makrout', 'ar' => 'مقروط', 'en' => 'Makrout'], ['fr' => 'Semoule fourrée aux dattes, miel', 'ar' => 'سميد محشو بالتمر والعسل', 'en' => 'Date-filled semolina, honey'], 200, false],
            ]],
            [['fr' => 'Boissons', 'ar' => 'المشروبات', 'en' => 'Drinks'], [
                [['fr' => 'Thé à la menthe', 'ar' => 'شاي بالنعناع', 'en' => 'Mint tea'], [], 150, false],
                [['fr' => 'Jus d\'orange pressé', 'ar' => 'عصير برتقال طبيعي', 'en' => 'Fresh orange juice'], [], 250, false],
                [['fr' => 'Citronnade maison', 'ar' => 'عصير ليمون منزلي', 'en' => 'Homemade lemonade'], [], 200, false],
                [['fr' => 'Eau minérale 1 L', 'ar' => 'مياه معدنية 1 ل', 'en' => 'Mineral water 1 L'], [], 80, false],
            ]],
        ];

        foreach ($menu as $pos => [$catName, $items]) {
            $cat = $r->categories()->create(['name' => $catName, 'position' => $pos]);
            foreach ($items as $i => [$name, $desc, $price, $featured]) {
                $cat->items()->make(['name' => $name, 'description' => $desc, 'price' => $price, 'is_featured' => $featured, 'position' => $i])
                    ->restaurant()->associate($r)->save();
            }
        }
        $r->items()->where('price', 1000)->update(['is_available' => false]); // un plat épuisé pour la démo

        for ($t = 1; $t <= 8; $t++) {
            $r->tables()->create(['label' => 'Table '.$t]);
        }

        // Activité d'exemple sur 14 jours (démo uniquement)
        $items = $r->items()->where('is_available', true)->get();
        $tables = $r->tables()->get();
        $counters = [];
        for ($d = 13; $d >= 0; $d--) {
            MenuView::create(['restaurant_id' => $r->id, 'day' => now()->subDays($d)->toDateString(), 'views' => random_int(18, 60) + (13 - $d) * 2]);
            for ($o = 0, $n = random_int(2, 6); $o < $n; $o++) {
                $lines = $items->random(random_int(1, 4))->map(fn ($it) => [
                    'item_id' => $it->id, 'name' => $it->name['fr'], 'qty' => random_int(1, 3), 'price' => $it->price,
                ])->values()->all();
                $day = now()->subDays($d)->toDateString();
                $counters[$day] = ($counters[$day] ?? 0) + 1;
                $order = $r->orders()->make([
                    'business_date' => $day,
                    'number' => $counters[$day],
                    'reference' => $r->formatOrderNumber($counters[$day]),
                    'dining_table_id' => $tables->random()->id,
                    'lines' => $lines,
                    'total' => collect($lines)->sum(fn ($l) => $l['qty'] * $l['price']),
                    'locale' => 'fr',
                ]);
                $at = now()->subDays($d)->setTime(random_int(12, 22), random_int(0, 59));
                $order->created_at = $at->isFuture() ? now()->subMinutes(random_int(5, 300)) : $at;
                $order->save();
            }
        }
    }
}
