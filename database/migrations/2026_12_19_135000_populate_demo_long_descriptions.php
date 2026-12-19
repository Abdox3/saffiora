<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $entries = [
            'velvet-saffron' => [
                'ar' => <<<'HTML'
<style>
  .sf-editorial { display: grid; gap: 2rem; font-family: inherit; }
  .sf-hero-banner { display: grid; gap: 1.5rem; align-items: center; background: linear-gradient(135deg, #161412 0%, #29221a 100%); color: #faf8f5; padding: 2rem; border-radius: 1.5rem; }
  @media (min-width: 768px) { .sf-hero-banner { grid-template-columns: 1.15fr 0.85fr; padding: 2.5rem; } }
  .sf-kicker { display: inline-block; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.14em; color: #f3cf7a; margin-bottom: 0.6rem; }
  .sf-hero-banner h3 { font-size: 1.55rem; font-weight: 800; margin: 0 0 0.75rem; color: #ffffff; }
  .sf-hero-banner p { font-size: 0.92rem; line-height: 1.85; color: #d6d3d1; margin: 0; }
  .sf-hero-img { width: 100%; height: 280px; object-fit: cover; border-radius: 1.15rem; border: 1px solid rgba(243, 207, 122, 0.28); }
  .sf-pillars { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
  .sf-pillar { background: #faf8f5; border: 1px solid #e7e5e4; border-radius: 1.15rem; padding: 1.25rem; }
  .sf-pillar strong { display: block; color: #1c1917; font-size: 0.95rem; margin-bottom: 0.35rem; }
  .sf-pillar span { display: block; color: #57534e; font-size: 0.82rem; line-height: 1.65; }
</style>
<div class="sf-editorial">
  <div class="sf-hero-banner">
    <div>
      <span class="sf-kicker">توقيع سافيورا الفاخر</span>
      <h3>دفء الزعفران الملكي في زجاجة واحدة</h3>
      <p>صُمّم عطر <strong>زعفران مخملي</strong> ليكون بصمتك التي لا تُنسى في الأمسيات والمناسبات الراقية. يبدأ بافتتاحية مشرقة من خيوط الزعفران والبرغموت، قبل أن يكشف عن قلب مخملي من الورد والبخور، ليستقر أخيراً على قاعدة دافئة من خشب الكشمير والعنبر الذهبي تدوم لساعات طويلة.</p>
    </div>
    <img src="/images/editorial/velvet-saffron.jpg" alt="زعفران مخملي — سافيورا" class="sf-hero-img" loading="lazy" />
  </div>
  <div class="sf-pillars">
    <div class="sf-pillar">
      <strong>ثبات استثنائي</strong>
      <span>تركيز بارفان فاخر يدوم من 10 إلى 14 ساعة على البشرة والملابس.</span>
    </div>
    <div class="sf-pillar">
      <strong>مناسب للجنسين</strong>
      <span>توازن متقن بين الدفء الشرقي والنعومة المخملية يناسب جميع الأذواق.</span>
    </div>
    <div class="sf-pillar">
      <strong>مثالي للسهرات والهدايا</strong>
      <span>يأتيك بتغليف أنيق جاهز للإهداء في المناسبات الخاصة.</span>
    </div>
  </div>
</div>
HTML,
                'en' => <<<'HTML'
<style>
  .sf-editorial { display: grid; gap: 2rem; font-family: inherit; }
  .sf-hero-banner { display: grid; gap: 1.5rem; align-items: center; background: linear-gradient(135deg, #161412 0%, #29221a 100%); color: #faf8f5; padding: 2rem; border-radius: 1.5rem; }
  @media (min-width: 768px) { .sf-hero-banner { grid-template-columns: 1.15fr 0.85fr; padding: 2.5rem; } }
  .sf-kicker { display: inline-block; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: #f3cf7a; margin-bottom: 0.6rem; }
  .sf-hero-banner h3 { font-size: 1.55rem; font-weight: 800; margin: 0 0 0.75rem; color: #ffffff; }
  .sf-hero-banner p { font-size: 0.92rem; line-height: 1.8; color: #d6d3d1; margin: 0; }
  .sf-hero-img { width: 100%; height: 280px; object-fit: cover; border-radius: 1.15rem; border: 1px solid rgba(243, 207, 122, 0.28); }
  .sf-pillars { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
  .sf-pillar { background: #faf8f5; border: 1px solid #e7e5e4; border-radius: 1.15rem; padding: 1.25rem; }
  .sf-pillar strong { display: block; color: #1c1917; font-size: 0.95rem; margin-bottom: 0.35rem; }
  .sf-pillar span { display: block; color: #57534e; font-size: 0.82rem; line-height: 1.65; }
</style>
<div class="sf-editorial">
  <div class="sf-hero-banner">
    <div>
      <span class="sf-kicker">Saffiora Signature Extrait</span>
      <h3>Royal Saffron Warmth in Every Drop</h3>
      <p><strong>Velvet Saffron</strong> is crafted to leave an unforgettable trail at evening gatherings and special occasions. Luminous saffron threads and bergamot open into a heart of velvet rose and incense, settling on rich cashmere wood and golden amber.</p>
    </div>
    <img src="/images/editorial/velvet-saffron.jpg" alt="Velvet Saffron — Saffiora" class="sf-hero-img" loading="lazy" />
  </div>
  <div class="sf-pillars">
    <div class="sf-pillar">
      <strong>Lasting Performance</strong>
      <span>Parfum concentration engineered for 10–14 hours of skin and fabric longevity.</span>
    </div>
    <div class="sf-pillar">
      <strong>Unisex Harmony</strong>
      <span>A refined balance of warm spice and velvety woods tailored for everyone.</span>
    </div>
    <div class="sf-pillar">
      <strong>Gift-Ready Presentation</strong>
      <span>Delivered in Saffiora’s signature packaging, ready to present.</span>
    </div>
  </div>
</div>
HTML,
            ],
            'sham-oud' => [
                'ar' => <<<'HTML'
<style>
  .sf-oud-wrap { display: grid; gap: 1.75rem; }
  .sf-oud-grid { display: grid; gap: 1.5rem; align-items: center; }
  @media (min-width: 768px) { .sf-oud-grid { grid-template-columns: 0.9fr 1.1fr; } }
  .sf-oud-photo { width: 100%; height: 290px; object-fit: cover; border-radius: 1.25rem; }
  .sf-oud-copy h3 { font-size: 1.45rem; font-weight: 800; color: #1c1917; margin: 0 0 0.75rem; }
  .sf-oud-copy p { font-size: 0.92rem; line-height: 1.85; color: #44403c; margin: 0 0 1rem; }
  .sf-oud-badge { display: inline-block; background: #fef3c7; color: #92400e; font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.85rem; border-radius: 999px; margin-bottom: 0.75rem; }
</style>
<div class="sf-oud-wrap">
  <div class="sf-oud-grid">
    <img src="/images/editorial/sham-oud.jpg" alt="عود الشام — سافيورا" class="sf-oud-photo" loading="lazy" />
    <div class="sf-oud-copy">
      <span class="sf-oud-badge">عود شرقي أصيل</span>
      <h3>حضور رجولي فخم بلمسة جلد وورد</h3>
      <p>يجمع <strong>عود الشام</strong> بين فخامة العود العميق ونعومة الورد الدمشقي، مع قاعدة جريئة من الجلد وخشب الصندل تمنحك حضوراً واثقاً منذ اللحظة الأولى.</p>
      <p>مثالي لأمسيات الشتاء والاجتماعات الرسمية، بانتشار متوازن يلفت الأنظار دون مبالغة.</p>
    </div>
  </div>
</div>
HTML,
                'en' => <<<'HTML'
<style>
  .sf-oud-wrap { display: grid; gap: 1.75rem; }
  .sf-oud-grid { display: grid; gap: 1.5rem; align-items: center; }
  @media (min-width: 768px) { .sf-oud-grid { grid-template-columns: 0.9fr 1.1fr; } }
  .sf-oud-photo { width: 100%; height: 290px; object-fit: cover; border-radius: 1.25rem; }
  .sf-oud-copy h3 { font-size: 1.45rem; font-weight: 800; color: #1c1917; margin: 0 0 0.75rem; }
  .sf-oud-copy p { font-size: 0.92rem; line-height: 1.8; color: #44403c; margin: 0 0 1rem; }
  .sf-oud-badge { display: inline-block; background: #fef3c7; color: #92400e; font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.85rem; border-radius: 999px; margin-bottom: 0.75rem; }
</style>
<div class="sf-oud-wrap">
  <div class="sf-oud-grid">
    <img src="/images/editorial/sham-oud.jpg" alt="Sham Oud — Saffiora" class="sf-oud-photo" loading="lazy" />
    <div class="sf-oud-copy">
      <span class="sf-oud-badge">Heritage Oriental Oud</span>
      <h3>Bold Masculine Presence with Leather & Rose</h3>
      <p><strong>Sham Oud</strong> pairs deep, resinous oud with a refined whisper of rose, grounded by smooth leather and creamy sandalwood for an unmistakable signature.</p>
      <p>Ideal for cool evenings and formal occasions, delivering a confident, well-balanced projection.</p>
    </div>
  </div>
</div>
HTML,
            ],
            'damask-rose' => [
                'ar' => <<<'HTML'
<style>
  .sf-rose-card { display: grid; gap: 1.5rem; align-items: center; background: linear-gradient(135deg, #fffbeb 0%, #fff1f2 100%); border: 1px solid #fde68a; border-radius: 1.5rem; padding: 2rem; }
  @media (min-width: 768px) { .sf-rose-card { grid-template-columns: 1.1fr 0.9fr; } }
  .sf-rose-card h3 { font-size: 1.45rem; font-weight: 800; color: #1c1917; margin: 0 0 0.75rem; }
  .sf-rose-card p { font-size: 0.92rem; line-height: 1.85; color: #44403c; margin: 0; }
  .sf-rose-img { width: 100%; height: 270px; object-fit: cover; border-radius: 1.15rem; }
</style>
<div class="sf-rose-card">
  <div>
    <h3>أنوثة الورد الدمشقي مع المسك الأبيض</h3>
    <p>تفتح نفحات البرغموت والليتشي الطريق لباقة زهرية آسرة من <strong>الورد الدمشقي</strong> والفاوانيا، تستقر على قاعدة ناعمة من المسك الأبيض وخشب الأرز لترافقك بأناقة طوال اليوم.</p>
  </div>
  <img src="/images/editorial/damask-rose.jpg" alt="ورد دمشقي — سافيورا" class="sf-rose-img" loading="lazy" />
</div>
HTML,
                'en' => <<<'HTML'
<style>
  .sf-rose-card { display: grid; gap: 1.5rem; align-items: center; background: linear-gradient(135deg, #fffbeb 0%, #fff1f2 100%); border: 1px solid #fde68a; border-radius: 1.5rem; padding: 2rem; }
  @media (min-width: 768px) { .sf-rose-card { grid-template-columns: 1.1fr 0.9fr; } }
  .sf-rose-card h3 { font-size: 1.45rem; font-weight: 800; color: #1c1917; margin: 0 0 0.75rem; }
  .sf-rose-card p { font-size: 0.92rem; line-height: 1.8; color: #44403c; margin: 0; }
  .sf-rose-img { width: 100%; height: 270px; object-fit: cover; border-radius: 1.15rem; }
</style>
<div class="sf-rose-card">
  <div>
    <h3>Timeless Damask Rose on Soft White Musk</h3>
    <p>Sparkling bergamot and lychee give way to a luminous heart of <strong>Damask rose</strong> and peony, resting gently on clean white musk and cedarwood for effortless everyday elegance.</p>
  </div>
  <img src="/images/editorial/damask-rose.jpg" alt="Damask Rose — Saffiora" class="sf-rose-img" loading="lazy" />
</div>
HTML,
            ],
        ];

        foreach ($entries as $slug => $copy) {
            DB::table('products')
                ->where('slug', $slug)
                ->whereNull('long_description_ar')
                ->update([
                    'long_description_ar' => $copy['ar'],
                    'long_description_en' => $copy['en'],
                ]);
        }
    }

    public function down(): void
    {
        // Non-destructive rollback: leave admin-authored long descriptions intact.
    }
};
