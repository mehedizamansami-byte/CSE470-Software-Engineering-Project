<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\Dispute;
use App\Models\Faq;
use App\Models\JobDelivery;
use App\Models\MarketplaceJob;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Post;
use App\Models\SupportTicket;
use App\Models\TeamMember;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Services\Ai\LocalAiEngine;
use App\Services\AnalyticsService;
use App\Services\AuditLogger;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use Illuminate\Database\Seeder;

/**
 * Sample data so all 22 features can be demonstrated right after "php artisan migrate --seed".
 * Uses per-module existence checks so running db:seed again stays safe and idempotent.
 */
class DemoDataSeeder extends Seeder
{
    public function run(
        SubscriptionService $subscriptions,
        PaymentService $payments,
        LocalAiEngine $ai,
        OrderService $orders,
        AnalyticsService $analytics,
    ): void {
        $seller = User::where('email', 'seller@brandbondhu.test')->firstOrFail();
        $collaborator = User::where('email', 'collaborator@brandbondhu.test')->firstOrFail();
        $designer = User::where('email', 'designer@brandbondhu.test')->firstOrFail();
        $admin = User::where('email', 'admin@brandbondhu.test')->firstOrFail();

        // Features 1–10 core demo data (guarded per module)
        if (! $seller->shop()->exists()) {
            // Feature 3: shop profile
            $seller->shop()->create([
                'name' => 'Rongdhonu Fashion House',
                'category' => 'Fashion & Clothing',
                'description' => 'Handpicked ethnic and modern wear for women and men, delivered all over Bangladesh.',
                'phone' => '01711000001',
                'email' => 'hello@rongdhonu.test',
                'address' => 'House 12, Road 5, Dhanmondi',
                'city' => 'Dhaka',
                'facebook_url' => 'https://facebook.com/rongdhonu.fashion',
            ]);

            // Feature 5 + 6: Free plan with welcome credits, then a paid Basic plan (simulated bKash)
            $subscriptions->startFree($seller, grantCredits: true);
            $basic = Plan::where('slug', 'basic')->firstOrFail();
            $payment = $payments->createForPlan($seller, $basic);
            $payment->update(['method' => 'bkash', 'account' => '017****0001']);
            $payments->complete($payment);

            // Feature 4: an active collaborator
            TeamMember::create([
                'seller_id' => $seller->id,
                'user_id' => $collaborator->id,
                'email' => $collaborator->email,
                'name' => $collaborator->name,
                'permissions' => ['brand_kit', 'style_guide', 'content', 'seo', 'banners', 'products', 'orders'],
                'status' => TeamMember::STATUS_ACTIVE,
                'invited_at' => now()->subDays(3),
                'accepted_at' => now()->subDays(3),
            ]);
            AuditLogger::log($seller, 'team.invited', 'Invited collaborator@brandbondhu.test with workspace permissions', $seller);
            AuditLogger::log($seller, 'team.joined', 'accepted the invitation and joined the team', $collaborator);

            // Feature 8: an active brand kit
            $input = [
                'business_name' => 'Rongdhonu Fashion House',
                'industry' => 'Fashion & Clothing',
                'audience' => 'young professionals in Dhaka',
                'personality' => 'traditional',
            ];
            $kit = $seller->brandKits()->create($input + [
                'name' => 'Rongdhonu main brand',
                'created_by' => $seller->id,
                'is_active' => true,
            ] + $ai->brandKit($input));
            AuditLogger::log($seller, 'brand_kit.created', "Generated brand kit \"{$kit->name}\"", $seller);

            // Feature 9: its style guide
            $guide = $ai->styleGuide($kit->toAiArray(), 'modern');
            $seller->styleGuides()->create([
                'brand_kit_id' => $kit->id,
                'title' => $guide['title'],
                'preset' => 'modern',
                'sections' => $guide['sections'],
                'rules' => $guide['rules'],
            ]);
            AuditLogger::log($seller, 'style_guide.generated', "Generated the style guide for \"{$kit->name}\"", $seller);

            // Feature 10: posts in every state
            $posts = [
                ['Eid panjabi launch', 'scheduled', now()->addMinutes(25), 30, 'facebook'],
                ['Weekend flash sale', 'scheduled', now()->addDays(2)->setTime(20, 0), 60, 'both'],
                ['Customer review: Nusrat', 'draft', null, null, 'instagram'],
                ['New cotton saree collection', 'published', now()->subDays(2)->setTime(19, 30), null, 'facebook'],
            ];

            foreach ($posts as [$title, $status, $when, $remind, $platform]) {
                $captions = $ai->captions(['topic' => $title, 'brand' => 'Rongdhonu Fashion House', 'tone' => 'friendly', 'platform' => $platform]);
                $seller->posts()->create([
                    'created_by' => $status === 'draft' ? $collaborator->id : $seller->id,
                    'title' => $title,
                    'caption' => $captions['captions'][0],
                    'hashtags' => implode(' ', array_slice($captions['hashtags'], 0, 5)),
                    'platform' => $platform,
                    'status' => $status,
                    'scheduled_at' => $when,
                    'remind_before' => $remind,
                    'published_at' => $status === Post::STATUS_PUBLISHED ? $when : null,
                ]);
            }
            AuditLogger::log($seller, 'post.created', 'Created scheduled post "Eid panjabi launch"', $collaborator);

            // Feature 3: designer portfolio
            $profile = $designer->designerProfile()->create([
                'headline' => 'Logo, packaging and social media designer',
                'bio' => 'I help small Bangladeshi brands look professional online. 5 years of experience with fashion, food and handicraft shops.',
                'skills' => ['Logo design', 'Facebook banners', 'Packaging', 'Brand guidelines'],
                'starting_price' => 1500,
                'experience_years' => 5,
                'location' => 'Chattogram',
                'portfolio_url' => 'https://www.behance.net/',
                'is_available' => true,
            ]);
            $profile->items()->createMany([
                ['title' => 'Logo for Mishti Bari sweets', 'category' => 'Logo', 'description' => 'A warm, traditional logo for a family sweet shop in Sylhet.'],
                ['title' => 'Eid campaign banners', 'category' => 'Social media', 'description' => '12 Facebook banners for a clothing page, 3x more reach than the year before.'],
                ['title' => 'Jute bag packaging', 'category' => 'Packaging', 'description' => 'Eco-friendly packaging design for a handicraft exporter.'],
            ]);

            // Feature 7: welcome notifications
            $collaborator->notify(new AppNotification('You joined a team', 'You can now work on Rongdhonu Fashion House workspace.', route('dashboard', [], false), 'success'));
            $designer->notify(new AppNotification('Welcome to BrandBondhu!', 'Explore open design jobs in the Designer Marketplace.', route('marketplace.jobs.index', [], false), 'success'));
            $admin->notify(new AppNotification('Admin tip', 'Check Platform analytics, Pricing tiers, Disputes, and Support tickets in the Admin menu.', route('admin.analytics', [], false)));
        }

        // Feature 11: saved hashtag & SEO templates (EN + BN)
        if (! $seller->hashtagTemplates()->exists()) {
            $seller->hashtagTemplates()->createMany([
                [
                    'created_by' => $seller->id,
                    'name' => 'Eid Ethnic Wear Tags (EN)',
                    'category' => 'Fashion & Clothing',
                    'language' => 'en',
                    'hashtags' => '#RongdhonuFashion #EidCollectionBD #CottonPanjabi #DhakaStyle #OnlineShoppingBD #CashOnDeliveryBD',
                    'seo_title' => 'Eid Cotton Panjabi & Saree | Rongdhonu Fashion House Bangladesh',
                    'seo_description' => 'Shop breathable handloom Eid panjabis and sarees from Rongdhonu Fashion House with fast home delivery across Bangladesh.',
                    'seo_keywords' => 'eid panjabi bangladesh, cotton saree dhaka, rongdhonu fashion house',
                ],
                [
                    'created_by' => $seller->id,
                    'name' => 'ঈদ ও বৈশাখী কালেকশন (বাংলা)',
                    'category' => 'Fashion & Clothing',
                    'language' => 'bn',
                    'hashtags' => '#ঈদকালেকশন #বাংলাদেশিশপ #অনলাইনশপিংবিডি #দেশিব্র্যান্ড #ঢাকাশপিং #হোমডেলিভারি',
                    'seo_title' => 'ঈদ স্পেশাল পাঞ্জাবি ও শাড়ি | রংধনু ফ্যাশন হাউস বাংলাদেশ',
                    'seo_description' => 'রংধনু ফ্যাশন হাউসে সেরা মানের দেশি পাঞ্জাবি ও সুতি শাড়ি। সারা বাংলাদেশে ক্যাশ অন হোম ডেলিভারি।',
                    'seo_keywords' => 'ঈদ পাঞ্জাবি, সুতি শাড়ি ঢাকা, অনলাইন শপিং বাংলাদেশ',
                ],
            ]);
        }

        // Feature 12: seller custom banner
        if (! $seller->bannerTemplates()->where('is_preset', false)->exists()) {
            $seller->bannerTemplates()->create([
                'created_by' => $seller->id,
                'name' => 'Rongdhonu Eid Launch Banner',
                'category' => 'promo',
                'width' => 1200,
                'height' => 630,
                'is_preset' => false,
                'config' => [
                    'headline' => 'EID PANJABI COLLECTION',
                    'subheadline' => 'Pure Bangladeshi Cotton · Starting from BDT 1,450',
                    'cta' => 'Inbox "EID" to Order',
                    'badge_text' => 'RONGDHONU',
                    'bg_color' => '#006A4E',
                    'accent_color' => '#E9B44C',
                    'text_color' => '#FFFFFF',
                    'font_family' => 'Playfair Display',
                    'layout' => 'centered',
                    'bg_image_path' => null,
                ],
            ]);
        }

        // Features 13 & 21: product catalog
        if (! $seller->products()->exists()) {
            $seller->products()->createMany([
                [
                    'created_by' => $seller->id,
                    'name' => 'Handloom Cotton Eid Panjabi',
                    'sku' => 'RFH-PNJ-01',
                    'category' => 'Clothing & Apparel',
                    'price' => 1850,
                    'stock' => 28,
                    'description' => 'Soft breathable 100% cotton panjabi with subtle collar embroidery, tailored for Dhaka weather.',
                    'highlights' => ['100% breathable cotton', 'Sizes M, L, XL, XXL available', 'Cash on delivery all over Bangladesh'],
                ],
                [
                    'created_by' => $seller->id,
                    'name' => 'Tangail Handwoven Cotton Saree',
                    'sku' => 'RFH-SR-02',
                    'category' => 'Saree & Ethnic Wear',
                    'price' => 2650,
                    'stock' => 15,
                    'description' => 'Authentic Tangail weave cotton saree with traditional border and matching running blouse piece.',
                    'highlights' => ['Authentic Tangail handloom', 'Lightweight all-day comfort', 'Matching blouse piece included'],
                ],
                [
                    'created_by' => $seller->id,
                    'name' => 'Jamdani Embroidered Salwar Kameez',
                    'sku' => 'RFH-SK-03',
                    'category' => 'Saree & Ethnic Wear',
                    'price' => 3400,
                    'stock' => 12,
                    'description' => 'Festive 3-piece Jamdani motif salwar kameez crafted for Eid gatherings and family celebrations.',
                    'highlights' => ['Festive 3-piece unstitched set', 'Soft cotton inner lining', 'Gift-ready packaging'],
                ],
                [
                    'created_by' => $seller->id,
                    'name' => 'Eco Jute Everyday Tote Bag',
                    'sku' => 'RFH-BG-04',
                    'category' => 'Footwear & Bags',
                    'price' => 950,
                    'stock' => 4,
                    'description' => 'Sturdy laminated Bangladeshi jute tote bag with zipper closure and inner pocket.',
                    'highlights' => ['Eco-friendly golden jute', 'Fits 14-inch laptop', 'Water-resistant lining'],
                ],
                [
                    'created_by' => $seller->id,
                    'name' => 'Rajshahi Silk Printed Scarf',
                    'sku' => 'RFH-AC-05',
                    'category' => 'Accessories & Jewelry',
                    'price' => 1250,
                    'stock' => 19,
                    'description' => 'Lightweight printed Rajshahi silk scarf in festive emerald and gold tones.',
                    'highlights' => ['Pure Rajshahi silk blend', 'Vibrant colour-fast print', 'Ideal gift item'],
                ],
            ]);
        }

        // Features 18 & 20: customers, coupons, and orders
        if (! $seller->coupons()->exists()) {
            $seller->coupons()->createMany([
                [
                    'code' => 'EID15',
                    'type' => Coupon::TYPE_PERCENTAGE,
                    'value' => 15,
                    'min_order_value' => 1500,
                    'usage_limit' => 50,
                    'expires_at' => now()->addDays(45),
                    'is_active' => true,
                ],
                [
                    'code' => 'WELCOME100',
                    'type' => Coupon::TYPE_FIXED,
                    'value' => 100,
                    'min_order_value' => 800,
                    'usage_limit' => 100,
                    'expires_at' => now()->addDays(90),
                    'is_active' => true,
                ],
            ]);
        }

        if (! $seller->customers()->exists()) {
            $c1 = $seller->customers()->create(['name' => 'Nusrat Jahan', 'phone' => '01712345678', 'email' => 'nusrat@example.com', 'address' => 'House 14, Road 7, Dhanmondi', 'city' => 'Dhaka']);
            $c2 = $seller->customers()->create(['name' => 'Tariqul Islam', 'phone' => '01819876543', 'address' => 'GEC Circle, Nasirabad', 'city' => 'Chattogram']);
            $c3 = $seller->customers()->create(['name' => 'Maliha Chowdhury', 'phone' => '01911223344', 'address' => 'Zindabazar Main Road', 'city' => 'Sylhet']);

            $prods = $seller->products()->orderBy('id')->get();
            if ($prods->count() >= 3) {
                $o1 = $orders->create($seller, $seller, $c1, [['product_id' => $prods[0]->id, 'quantity' => 1], ['product_id' => $prods[1]->id, 'quantity' => 1]], 80, 'EID15', 'Please call before delivery.');
                $orders->transitionStatus($o1, Order::STATUS_DELIVERED);

                $o2 = $orders->create($seller, $seller, $c2, [['product_id' => $prods[2]->id, 'quantity' => 1]], 120, 'WELCOME100', 'Gift wrap requested.');
                $orders->transitionStatus($o2, Order::STATUS_CONFIRMED);

                $orders->create($seller, $collaborator, $c3, [['product_id' => $prods[0]->id, 'quantity' => 2]], 120, null, 'Size L and XL.');
            }
        }

        // Features 15 & 22: sentiment comments, competitors, and post engagement heatmap data
        if (! $seller->socialComments()->exists()) {
            $analytics->syncSimulatedComments($seller);
        }
        if (! $seller->postEngagements()->exists()) {
            $analytics->syncSimulatedEngagements($seller);
        }
        if (! $seller->competitors()->exists()) {
            $seller->competitors()->createMany([
                ['name' => 'Deshi Loom Studio', 'page_url' => 'https://facebook.com/deshiloomstudio', 'category' => 'Fashion & Clothing', 'followers' => 42000, 'avg_engagement_rate' => 4.6, 'posts_per_week' => 6, 'price_tier' => 'Premium', 'notes' => 'Posts Reels at 8 PM on Fridays; strong storytelling.'],
                ['name' => 'Dhaka Cotton Craft', 'page_url' => 'https://facebook.com/dhakacottoncraft', 'category' => 'Fashion & Clothing', 'followers' => 18500, 'avg_engagement_rate' => 3.2, 'posts_per_week' => 4, 'price_tier' => 'Mid-range', 'notes' => 'Frequent free-delivery weekend flash sales.'],
                ['name' => 'Banglar Taant House', 'category' => 'Saree & Ethnic Wear', 'followers' => 29000, 'avg_engagement_rate' => 5.1, 'posts_per_week' => 5, 'price_tier' => 'Mid-range', 'notes' => 'Uses Bangla captions and live try-on sessions.'],
            ]);
        }

        // Feature 14: designer marketplace jobs, delivery, chat, review, and open dispute sample
        if (! $seller->postedJobs()->exists()) {
            $approvedJob = $seller->postedJobs()->create([
                'created_by' => $seller->id,
                'designer_id' => $designer->id,
                'title' => 'Eid Campaign Social Banner Pack',
                'category' => 'Social Media Banners',
                'description' => 'Need 6 matching Facebook & Instagram banners using our emerald and gold brand kit.',
                'budget' => 2500,
                'deadline' => now()->addDays(7),
                'status' => MarketplaceJob::STATUS_APPROVED,
                'accepted_at' => now()->subDays(5),
                'approved_at' => now()->subDays(1),
            ]);
            $approvedJob->deliveries()->create([
                'designer_id' => $designer->id,
                'message' => 'Uploaded all 6 high-resolution banners matching Rongdhonu brand kit colours and typography.',
                'status' => JobDelivery::STATUS_APPROVED,
            ]);
            $approvedJob->messages()->createMany([
                ['sender_id' => $seller->id, 'body' => 'Please highlight free Dhaka delivery on orders over ৳1,500.'],
                ['sender_id' => $designer->id, 'body' => 'Done! Included clear Bangla and English versions in the pack.'],
            ]);
            $approvedJob->review()->create([
                'seller_id' => $seller->id,
                'designer_id' => $designer->id,
                'rating' => 5,
                'comment' => 'Delivered ahead of schedule and nailed our traditional festive aesthetic!',
            ]);

            $disputedJob = $seller->postedJobs()->create([
                'created_by' => $seller->id,
                'designer_id' => $designer->id,
                'title' => 'Festive Gift Box Packaging Artwork',
                'category' => 'Product Packaging',
                'description' => 'Print-ready die-cut gift box artwork for Eid panjabi orders.',
                'budget' => 3200,
                'deadline' => now()->addDays(4),
                'status' => MarketplaceJob::STATUS_DISPUTED,
                'accepted_at' => now()->subDays(2),
            ]);
            $disputedJob->messages()->create([
                'sender_id' => $seller->id,
                'body' => 'Checking in on the print-ready CMYK file.',
            ]);
            $disputedJob->disputes()->create([
                'opened_by' => $seller->id,
                'reason' => 'Clarification needed on print bleed specs',
                'details' => 'Requesting admin review on scope for additional box size variant.',
                'status' => Dispute::STATUS_OPEN,
            ]);
        }

        // Feature 16: published FAQs & sample support tickets
        if (! Faq::exists()) {
            Faq::insert([
                ['question' => 'How do AI credits work on BrandBondhu?', 'answer' => 'Each AI action costs a small number of credits (for example 5 for a full Brand Kit, 1 for captions/SEO, 2 for product descriptions). You receive monthly credits with your plan and can buy one-time credit packs anytime.', 'category' => 'AI & Credits', 'sort_order' => 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
                ['question' => 'Are bKash, Nagad and card payments real money?', 'answer' => 'No. Payments in this CSE470 demo are simulated using test OTP and PIN flows so you can test plans, credit top-ups, and PDF invoices safely.', 'category' => 'Billing & Payments', 'sort_order' => 2, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
                ['question' => 'Can I switch BrandBondhu to Bangla?', 'answer' => 'Yes! Click the Bangla/English globe toggle in the top bar or choose your preferred language inside Account settings. AI captions, hashtags, SEO text and product descriptions all support Bangla.', 'category' => 'General', 'sort_order' => 3, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
                ['question' => 'How do I bulk-import products from Excel or Google Sheets?', 'answer' => 'Export your sheet as a CSV file with at least "name" and "price" columns, then open Products > Bulk CSV upload. You can also download the sample CSV template.', 'category' => 'Orders & Catalog', 'sort_order' => 4, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
                ['question' => 'How does hiring a designer in the Marketplace work?', 'answer' => 'Browse verified designers, view their portfolio and reviews, post a job with your budget, chat directly inside the job page, request revisions if needed, approve the delivery, and leave a rating.', 'category' => 'Marketplace', 'sort_order' => 5, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
                ['question' => 'How do collaborator permissions work?', 'answer' => 'Sellers can invite staff from Team & audit log and choose exact feature permissions (such as Products, Orders, Content manager, or Brand kits). Every workspace action is tracked in the audit log.', 'category' => 'Account & Security', 'sort_order' => 6, 'is_published' => true, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (! SupportTicket::exists()) {
            $t1 = $seller->supportTickets()->create([
                'subject' => 'Question about bulk CSV category format',
                'category' => 'technical',
                'priority' => 'normal',
                'status' => SupportTicket::STATUS_OPEN,
            ]);
            $t1->replies()->create([
                'user_id' => $seller->id,
                'body' => 'Can I include custom category names in my CSV upload or only the default dropdown ones?',
                'is_admin' => false,
            ]);

            $t2 = $designer->supportTickets()->create([
                'subject' => 'Portfolio image size recommendation',
                'category' => 'marketplace',
                'priority' => 'low',
                'status' => SupportTicket::STATUS_RESOLVED,
                'rating' => 5,
                'rating_feedback' => 'Quick and helpful guidance!',
                'resolved_at' => now()->subDay(),
            ]);
            $t2->replies()->createMany([
                ['user_id' => $designer->id, 'body' => 'What image resolution looks sharpest in the designer portfolio grid?', 'is_admin' => false],
                ['user_id' => $admin->id, 'body' => 'We recommend 1200x800 JPG or WebP files under 4 MB for crisp previews.', 'is_admin' => true],
            ]);
        }
    }
}
