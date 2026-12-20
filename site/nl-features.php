/**
 * نوکیالند | بخش‌های تتیس: قیمت‌بندی موبایل در صفحه اصلی، صفحه پیگیری سفارش، ریدایرکت وام
 * شورت‌کدها: [nl_price_rails]  [nl_order_track]
 */

if (!function_exists('nlx_fa')) {
	function nlx_fa($s)
	{
		return strtr((string) $s, array('0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹'));
	}
}

if (!function_exists('nlx_mil')) {
	/* 4500000 => ۴٫۵ */
	function nlx_mil($toman)
	{
		$m = round(((float) $toman) / 1000000, 1);
		$s = (floor($m) == $m) ? (string) (int) $m : number_format($m, 1, '٫', '');
		return nlx_fa($s);
	}
}

/* صفحه وام حذف شده؛ آدرس قدیمی به دسته گوشی‌ها برود */
add_action('template_redirect', function () {
	$path = trim((string) parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH), '/');
	if ($path === 'loan-request' || strpos($path, 'loan-request/') === 0) {
		wp_safe_redirect(home_url('/product-category/mobile/'), 301);
		exit;
	}
}, 1);

/* ---------------------------------------------------------------- *
 *  قیمت‌بندی موبایل‌ها
 * ---------------------------------------------------------------- */
add_shortcode('nl_price_rails', function () {
	if (!function_exists('wc_get_product')) {
		return '';
	}
	$ranges = array(
		array(0, 4000000, 'گوشی زیر ۴ میلیون تومان', 'اقتصادی، ساده و بادوام'),
		array(4000000, 6000000, 'گوشی ۴ تا ۶ میلیون تومان', 'پرطرفدارترین بازه قیمت'),
		array(6000000, 9000000, 'گوشی ۶ تا ۹ میلیون تومان', 'امکانات بیشتر، طراحی خاص‌تر'),
		array(9000000, 0, 'گوشی بالای ۹ میلیون تومان', 'بهترین‌های دکمه‌ای نوکیا'),
	);
	$base = home_url('/product-category/mobile/');
	$bands = array();

	foreach ($ranges as $i => $r) {
		$meta = array(
			'relation' => 'AND',
			array('key' => '_stock_status', 'value' => 'instock'),
		);
		if ($r[1] > 0) {
			$meta[] = array('key' => '_price', 'value' => array($r[0], $r[1] - 1), 'compare' => 'BETWEEN', 'type' => 'NUMERIC');
		} else {
			$meta[] = array('key' => '_price', 'value' => $r[0], 'compare' => '>=', 'type' => 'NUMERIC');
		}
		$q = new WP_Query(array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => 40,
			'fields'              => 'ids',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'tax_query'           => array(array('taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array('mobile'), 'include_children' => true)),
			'meta_query'          => $meta,
		));
		$items = array();
		foreach (array_unique($q->posts) as $id) {
			$p = wc_get_product($id);
			if (!$p || !$p->is_visible() || !$p->is_in_stock()) {
				continue;
			}
			$price = (float) $p->get_price();
			if ($price <= 0 || $price < $r[0] || ($r[1] > 0 && $price >= $r[1])) {
				continue;
			}
			$items[] = array($price, $p);
		}
		if (count($items) < 2) {
			continue;
		}
		usort($items, function ($a, $b) {
			return $a[0] <=> $b[0];
		});
		$items = array_slice($items, 0, 12);
		$bands[] = array('r' => $r, 'items' => $items, 'n' => $i + 1);
	}

	if (!$bands) {
		return '';
	}

	ob_start();
	?>
<section class="nlpr" id="nl-prices" dir="rtl">
<style>
.nlpr{--b:#2549c4;--bd:#16349a;--n:#0a1c51;--ink:#131f39;--mute:#5a6785;--line:#dfe6f5;--tint:#eef2fd;--g:#f2b63f;--g2:#fbd574;--e:cubic-bezier(.2,.8,.2,1);direction:rtl;color:var(--ink);padding:30px 0 10px;font-family:inherit}
.nlpr *,.nlpr *::before,.nlpr *::after{box-sizing:border-box;min-width:0}
.nlpr a{color:inherit;text-decoration:none}
.nlpr h2,.nlpr h3,.nlpr p{margin:0}
.nlpr-head{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:14px}
.nlpr-kick{display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:800;color:var(--b);background:var(--tint);border:1px solid #d6e0fa;padding:4px 12px;border-radius:999px;margin-bottom:8px}
.nlpr-kick::before{content:"";width:7px;height:7px;border-radius:50%;background:var(--g)}
.nlpr-head h2{font-size:clamp(21px,3vw,30px);font-weight:900;line-height:1.45;color:var(--ink)}
.nlpr-head h2::before{display:none!important}
.nlpr-chips{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;max-width:100%}
.nlpr-chips::-webkit-scrollbar{display:none}
.nlpr-chips a{flex:none;font-size:12.5px;font-weight:800;padding:8px 14px;border-radius:999px;background:#fff;border:1.5px solid var(--line);border-bottom-width:3px;transition:border-color .25s,color .25s,transform .2s var(--e)}
.nlpr-chips a:hover{border-color:var(--b);color:var(--b)}
.nlpr-chips a:active{transform:translateY(2px)}
.nlpr-band{background:#fff;border:1px solid var(--line);border-radius:24px;padding:16px;margin-bottom:14px;box-shadow:0 24px 40px -36px rgba(37,73,196,.6);scroll-margin-top:150px}
.nlpr-band:nth-of-type(even){background:linear-gradient(180deg,#f7f9ff,#fff)}
.nlpr-bh{display:flex;align-items:center;gap:12px;margin-bottom:12px}
.nlpr-bh .t{flex:1}
.nlpr-bh h3{font-size:clamp(16px,2.2vw,20px);font-weight:900;line-height:1.5}
.nlpr-bh p{font-size:13px;color:var(--mute)}
.nlpr-lcd{flex:none;display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:112px;padding:6px 12px;border-radius:14px;background:linear-gradient(180deg,#f4f7ff,#dfe7fc);border:2px solid var(--n);box-shadow:inset 0 2px 6px rgba(16,26,56,.16);color:var(--n);line-height:1.25}
.nlpr-lcd small{font-size:10.5px;font-weight:700;opacity:.75}
.nlpr-lcd b{font-size:16px;font-weight:900;letter-spacing:0;direction:rtl}
.nlpr-all{flex:none;display:inline-flex;align-items:center;gap:6px;height:42px;padding:0 14px;border-radius:12px;background:var(--b);color:#fff!important;font-weight:800;font-size:13px;box-shadow:0 12px 20px -12px var(--b);transition:background .25s,transform .25s var(--e)}
.nlpr-all:hover{background:var(--bd);transform:translateY(-2px)}
.nlpr-all svg{width:15px;height:15px}
.nlpr-wrap{position:relative}
.nlpr-rail{display:flex;gap:10px;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;padding:2px 2px 8px;overscroll-behavior-x:contain}
.nlpr-rail::-webkit-scrollbar{display:none}
.nlpr-card{flex:none;width:calc((100% - 10px)/2.25);scroll-snap-align:start;display:flex;flex-direction:column;background:#fff;border:1px solid var(--line);border-radius:18px;padding:8px;transition:transform .35s var(--e),box-shadow .35s}
.nlpr-ph{position:relative;aspect-ratio:1/1;border-radius:13px;background:var(--tint);overflow:hidden;display:grid;place-items:center}
.nlpr-ph img{width:100%!important;height:100%!important;object-fit:contain;display:block;transition:transform .5s var(--e)}
.nlpr-off{position:absolute;top:8px;right:8px;font-size:11px;font-weight:900;color:var(--n);background:var(--g);padding:2px 9px;border-radius:999px}
.nlpr-nm{font-size:13.5px;font-weight:800;line-height:1.7;margin:8px 4px 4px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:3.4em}
.nlpr-pr{margin:auto 4px 2px;font-size:13.5px;font-weight:900;color:var(--b);line-height:1.6}
.nlpr-from{font-size:11.5px;font-weight:700;color:var(--mu,#5a6785);margin-inline-end:2px}
.nlpr-pr del{font-size:11.5px;color:#8a95b0;font-weight:600;display:block}
.nlpr-pr ins{text-decoration:none}
.nlpr-go{margin-top:8px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:12.5px;font-weight:800;background:#fff;border:1.5px solid var(--line);border-bottom-width:3px;color:var(--ink);transition:border-color .25s,color .25s}
.nlpr-card:hover .nlpr-go{border-color:var(--b);color:var(--b)}
.nlpr-nav{display:none}
@media(hover:hover){.nlpr-card:hover{transform:translateY(-5px);box-shadow:0 26px 40px -30px rgba(37,73,196,.6)}.nlpr-card:hover .nlpr-ph img{transform:scale(1.05)}}
@media(max-width:600px){
.nlpr-bh{flex-wrap:wrap}
.nlpr-bh .t{flex:1 1 100%}
.nlpr-lcd{flex-direction:row;gap:6px;min-width:0;height:42px;padding:0 12px}
.nlpr-lcd small:first-child{display:none}
.nlpr-all{margin-inline-start:auto}
.nlpr-band{padding:12px;border-radius:20px}
}
@media(min-width:700px){.nlpr-card{width:calc((100% - 30px)/4)}}
@media(min-width:1024px){
.nlpr{padding:44px 0 16px}
.nlpr-band{padding:20px}
.nlpr-card{width:calc((100% - 50px)/6)}
.nlpr-nav{display:flex;gap:6px}
.nlpr-nav button{width:42px;height:42px;border-radius:12px;background:#fff;border:1.5px solid var(--line);border-bottom-width:3px;display:grid;place-items:center;cursor:pointer;color:var(--ink);padding:0}
.nlpr-nav button:hover{border-color:var(--b);color:var(--b)}
.nlpr-nav svg{width:16px;height:16px}
}
@media(prefers-reduced-motion:reduce){.nlpr *{transition:none!important}}
</style>
<div class="nlpr-head">
	<div>
		<span class="nlpr-kick">خرید بر اساس بودجه</span>
		<h2>گوشی نوکیای مناسب جیب شما</h2>
	</div>
	<nav class="nlpr-chips" aria-label="بازه‌های قیمت">
		<?php foreach ($bands as $b) : ?>
			<a href="#nl-price-<?php echo (int) $b['n']; ?>"><?php echo esc_html(str_replace('گوشی ', '', $b['r'][2])); ?></a>
		<?php endforeach; ?>
	</nav>
</div>
<?php foreach ($bands as $b) :
	$r = $b['r'];
	$min = $b['items'][0][0];
	$max = end($b['items'])[0];
	$url = add_query_arg(array_filter(array('min_price' => (int) $r[0], 'max_price' => $r[1] > 0 ? (int) $r[1] : null)), $base);
	?>
<div class="nlpr-band" id="nl-price-<?php echo (int) $b['n']; ?>">
	<div class="nlpr-bh">
		<div class="t">
			<h3><?php echo esc_html($r[2]); ?></h3>
			<p><?php echo esc_html($r[3]); ?>؛ <?php echo esc_html(nlx_fa(count($b['items']))); ?> مدل موجود</p>
		</div>
		<div class="nlpr-lcd" aria-label="بازه قیمت موجود">
			<small>قیمت از</small>
			<b><?php echo esc_html(nlx_mil($min)); ?><?php if ($max > $min) : ?> تا <?php echo esc_html(nlx_mil($max)); ?><?php endif; ?></b>
			<small>میلیون تومان</small>
		</div>
		<div class="nlpr-nav" aria-hidden="true">
			<button type="button" data-nlpr="1" tabindex="-1"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M9 6l6 6-6 6"/></svg></button>
			<button type="button" data-nlpr="-1" tabindex="-1"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M15 6l-6 6 6 6"/></svg></button>
		</div>
		<a class="nlpr-all" href="<?php echo esc_url($url); ?>">مشاهده همه<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M15 6l-6 6 6 6"/></svg></a>
	</div>
	<div class="nlpr-rail">
		<?php foreach ($b['items'] as $it) :
			$p = $it[1];
			$link = get_permalink($p->get_id());
			$off = '';
			if ($p->is_on_sale() && $p->is_type('simple')) {
				$reg = (float) $p->get_regular_price();
				$sale = (float) $p->get_sale_price();
				if ($reg > 0 && $sale > 0 && $sale < $reg) {
					$off = nlx_fa(round(100 - $sale * 100 / $reg)) . '٪';
				}
			}
			?>
		<a class="nlpr-card" href="<?php echo esc_url($link); ?>">
			<span class="nlpr-ph">
				<?php echo $p->get_image('woocommerce_thumbnail', array('loading' => 'lazy', 'decoding' => 'async', 'alt' => esc_attr($p->get_name()))); ?>
				<?php if ($off) : ?><span class="nlpr-off"><?php echo esc_html($off); ?> تخفیف</span><?php endif; ?>
			</span>
			<span class="nlpr-nm"><?php echo esc_html($p->get_name()); ?></span>
			<span class="nlpr-pr"><?php echo wp_kses_post($p->is_type('variable') ? '<small class="nlpr-from">از</small> ' . wc_price($p->get_variation_price('min', true)) : $p->get_price_html()); ?></span>
			<span class="nlpr-go">مشاهده و خرید</span>
		</a>
		<?php endforeach; ?>
	</div>
</div>
<?php endforeach; ?>
<script>
(function(){var s=document.currentScript,r=s&&s.closest('.nlpr');if(!r)return;
r.addEventListener('click',function(e){var b=e.target.closest('[data-nlpr]');if(!b)return;var band=b.closest('.nlpr-band'),rail=band&&band.querySelector('.nlpr-rail');if(!rail)return;var d=parseInt(b.getAttribute('data-nlpr'),10);rail.scrollBy({left:d*rail.clientWidth*0.85,behavior:'smooth'})});
})();
</script>
</section>
	<?php
	return ob_get_clean();
});

/* ---------------------------------------------------------------- *
 *  صفحه پیگیری سفارش
 * ---------------------------------------------------------------- */
add_shortcode('nl_order_track', function () {
	$form = do_shortcode('[nikan-track-orders]');
	ob_start();
	?>
<div class="nlot" dir="rtl">
<style>
.nlot{--b:#2549c4;--bd:#16349a;--n:#0a1c51;--ink:#131f39;--mute:#5a6785;--line:#dfe6f5;--tint:#eef2fd;--g:#f2b63f;--g2:#fbd574;--e:cubic-bezier(.2,.8,.2,1);direction:rtl;color:var(--ink);font-family:inherit;line-height:1.8;font-size:15px;padding:22px 0 40px}
.nlot *,.nlot *::before,.nlot *::after{box-sizing:border-box;min-width:0}
.nlot h1,.nlot h2,.nlot h3,.nlot p{margin:0}
.nlot a{color:inherit;text-decoration:none}
.nlot-wrap{width:min(1180px,100% - 28px);margin-inline:auto}
.nlot-top{text-align:center;margin-bottom:18px}
.nlot-kick{display:inline-flex;align-items:center;gap:7px;font-size:12.5px;font-weight:800;color:var(--b);background:var(--tint);border:1px solid #d6e0fa;padding:4px 12px;border-radius:999px;margin-bottom:8px}
.nlot-kick::before{content:"";width:7px;height:7px;border-radius:50%;background:var(--g)}
.nlot-top h1{font-size:clamp(24px,4vw,38px);font-weight:900;line-height:1.4;color:var(--ink)}
.nlot-top p{color:var(--mute);max-width:56ch;margin:6px auto 0}
.nlot-grid{display:grid;gap:16px}
/* phone */
.nlot-phone{position:relative;border-radius:34px;padding:18px 16px 16px;background:radial-gradient(ellipse at 20% -10%,#3a63d8,transparent 55%),linear-gradient(165deg,#132b78,var(--n) 70%);box-shadow:0 40px 60px -40px rgba(10,28,81,.9),inset 0 1px 0 rgba(255,255,255,.18);color:#fff}
.nlot-speaker{width:64px;height:6px;border-radius:6px;background:rgba(255,255,255,.18);margin:0 auto 12px}
.nlot-brand{text-align:center;font-weight:900;letter-spacing:0;font-size:13px;color:#c9d6ff;margin-bottom:10px}
.nlot-screen{position:relative;border-radius:20px;padding:14px;background:linear-gradient(180deg,#f4f7ff,#dfe7fc);border:3px solid #06112f;box-shadow:inset 0 3px 10px rgba(16,26,56,.2);color:var(--n)}
.nlot-sbar{display:flex;align-items:center;justify-content:space-between;font-size:11px;font-weight:800;margin-bottom:10px;opacity:.85}
.nlot-sig{display:flex;align-items:flex-end;gap:2px;height:12px}
.nlot-sig i{width:3px;background:var(--n);border-radius:1px}
.nlot-sig i:nth-child(1){height:4px}.nlot-sig i:nth-child(2){height:7px}.nlot-sig i:nth-child(3){height:10px}.nlot-sig i:nth-child(4){height:12px}
.nlot-bat{width:22px;height:11px;border:1.5px solid var(--n);border-radius:3px;position:relative}
.nlot-bat::before{content:"";position:absolute;inset:1.5px;right:5px;background:var(--n);border-radius:1px}
.nlot-screen h2{font-size:17px;font-weight:900;margin-bottom:2px}
.nlot-screen .hint{font-size:12.5px;color:#46557d;margin-bottom:12px}
/* the plugin form, reskinned */
.nlot .nikan-track-form-container{all:unset;display:block}
.nlot .nikan-track-form-container::before,.nlot .nikan-track-form-container::after{display:none!important;content:none!important}
.nlot #trackorder{margin:0!important;padding:0!important;background:none!important;border:0!important;box-shadow:none!important}
.nlot .nikan-track-form-fields{display:flex!important;flex-direction:column!important;gap:8px!important;margin:0!important;padding:0!important;background:none!important;border:0!important;box-shadow:none!important;width:auto!important;max-width:none!important}
.nlot .nikan-track-form-fields input.input-text{width:100%!important;height:52px!important;margin:0!important;border-radius:14px!important;border:2px solid #b9c7ee!important;background:#fff!important;color:var(--ink)!important;font:inherit!important;font-size:16px!important;padding:0 14px!important;text-align:right!important;box-shadow:none!important}
.nlot .nikan-track-form-fields input.input-text:focus{border-color:var(--b)!important;box-shadow:0 0 0 4px rgba(37,73,196,.14)!important;outline:0!important}
.nlot .nikan-track-form-fields input.input-text::placeholder{color:#7c88a8!important;opacity:1}
.nlot .nikan-track-form-fields button{position:relative!important;overflow:hidden!important;width:100%!important;height:50px!important;margin:0!important;border:0!important;border-radius:14px!important;background:linear-gradient(135deg,var(--g2),var(--g))!important;color:var(--n)!important;font:inherit!important;font-weight:900!important;font-size:15px!important;box-shadow:0 14px 22px -14px #b97f12!important;border-bottom:3px solid #c8921f!important;cursor:pointer;transition:transform .2s var(--e)}
.nlot .nikan-track-form-fields button:active{transform:translateY(2px)}
.nlot .nikan-track-status{margin:0!important}
.nlot .nikan-track-status:not(:empty){margin-bottom:10px!important;padding:10px 12px;border-radius:12px;background:#fff;border:1.5px solid #cdd8f5;font-size:13.5px;font-weight:700;color:var(--ink)!important;overflow-x:auto}
.nlot .nikan-track-status *{color:var(--ink)!important}
.nlot .nikan-track-status table{width:100%;border-collapse:collapse;font-size:13px}
.nlot .nikan-track-status th,.nlot .nikan-track-status td{padding:7px 8px;border-bottom:1px solid var(--line);text-align:right}
.nlot-keys{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:14px}
.nlot-keys span{height:30px;border-radius:12px 12px 14px 14px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);border-bottom:3px solid rgba(0,0,0,.35);display:grid;place-items:center;font-size:12px;font-weight:800;color:#c9d6ff}
/* steps */
.nlot-card{background:#fff;border:1px solid var(--line);border-radius:24px;padding:18px;box-shadow:0 24px 40px -36px rgba(37,73,196,.6)}
.nlot-card h3{font-size:17px;font-weight:900;margin-bottom:12px}
.nlot-steps{position:relative;list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:14px}
.nlot-steps::before{content:"";position:absolute;right:19px;top:20px;bottom:20px;width:3px;border-radius:3px;background:var(--tint)}
.nlot-steps::after{content:"";position:absolute;right:19px;top:20px;width:3px;border-radius:3px;background:linear-gradient(var(--b),var(--g));height:0;transition:height 1.6s var(--e)}
.nlot.in .nlot-steps::after{height:calc(100% - 40px)}
.nlot-steps li{position:relative;display:flex;gap:12px;align-items:flex-start}
.nlot-steps .ic{position:relative;z-index:1;flex:none;width:41px;height:41px;border-radius:13px;background:#fff;border:1.5px solid var(--line);border-bottom-width:3px;display:grid;place-items:center;color:var(--b)}
.nlot-steps .ic svg{width:20px;height:20px}
.nlot-steps b{display:block;font-size:14.5px;font-weight:900}
.nlot-steps small{display:block;font-size:12.5px;color:var(--mute);line-height:1.7}
.nlot-side{display:grid;gap:12px}
.nlot-mini{display:flex;align-items:center;gap:12px;padding:14px;border-radius:20px;background:#fff;border:1px solid var(--line);transition:transform .3s var(--e),box-shadow .3s}
.nlot-mini .ic{flex:none;width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:var(--tint);color:var(--b)}
.nlot-mini .ic svg{width:22px;height:22px}
.nlot-mini b{display:block;font-size:14.5px;font-weight:900}
.nlot-mini small{display:block;font-size:12.5px;color:var(--mute)}
.nlot-mini .go{margin-inline-start:auto;flex:none;font-size:12.5px;font-weight:800;color:var(--b)}
.nlot-mini.call{background:linear-gradient(150deg,var(--n),var(--b));border-color:transparent;color:#fff}
.nlot-mini.call .ic{background:var(--g);color:var(--n)}
.nlot-mini.call .ic svg{animation:nlot-ring 3.2s 1s infinite;transform-origin:50% 10%}
.nlot-mini.call small{color:#c9d6ff}
.nlot-mini.call .go{color:var(--g2)}
.nlot .ltr{direction:ltr;unicode-bidi:isolate;display:inline-block}
.nlot-faq{margin-top:16px}
.nlot-faq details{border-bottom:1px solid var(--line)}
.nlot-faq details:last-child{border-bottom:0}
.nlot-faq summary{list-style:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:50px;font-weight:800;font-size:14.5px}
.nlot-faq summary::-webkit-details-marker{display:none}
.nlot-faq summary::after{content:"+";flex:none;width:28px;height:28px;border-radius:9px;background:var(--tint);color:var(--b);display:grid;place-items:center;font-weight:900;transition:transform .3s var(--e)}
.nlot-faq details[open] summary::after{transform:rotate(45deg)}
.nlot-faq p{padding:0 0 14px;color:var(--mute);font-size:14px;text-align:justify}
@media(hover:hover){.nlot-mini:hover{transform:translateY(-3px);box-shadow:0 24px 40px -30px rgba(37,73,196,.6)}}
@media(max-width:600px){.nlot-keys{display:none}.nlot-phone{border-radius:28px;padding:14px 12px 14px}}
@media(min-width:900px){
.nlot{padding:40px 0 70px}
.nlot-top{margin-bottom:28px}
.nlot-grid{grid-template-columns:minmax(0,420px) minmax(0,1fr);gap:22px;align-items:start}
.nlot-phone{position:sticky;top:150px}
.nlot-right{display:grid;grid-template-columns:1fr 1fr;gap:16px;align-items:start}
.nlot-right .nlot-faq{grid-column:1/-1;margin-top:0}
}
@keyframes nlot-ring{0%,76%,100%{transform:rotate(0)}79%{transform:rotate(16deg)}82%{transform:rotate(-14deg)}85%{transform:rotate(10deg)}88%{transform:rotate(-6deg)}}
@media(prefers-reduced-motion:reduce){.nlot *,.nlot *::before,.nlot *::after{animation:none!important;transition:none!important}.nlot-steps::after{height:calc(100% - 40px)}}
</style>
<div class="nlot-wrap">
	<div class="nlot-top">
		<span class="nlot-kick">پیگیری آنلاین سفارش</span>
		<h1>سفارشت کجاست؟</h1>
		<p>شماره سفارش یا شماره موبایلی که با آن خرید کرده‌اید را وارد کنید تا آخرین وضعیت سفارش را ببینید.</p>
	</div>
	<div class="nlot-grid">
		<div class="nlot-phone">
			<div class="nlot-speaker" aria-hidden="true"></div>
			<div class="nlot-brand" aria-hidden="true">NOKIALAND</div>
			<div class="nlot-screen">
				<div class="nlot-sbar" aria-hidden="true"><span class="nlot-sig"><i></i><i></i><i></i><i></i></span><span>پیگیری سفارش</span><span class="nlot-bat"></span></div>
				<h2>وضعیت سفارش</h2>
				<p class="hint">مثال: شماره سفارش یا ۰۹۱۲۳۴۵۶۷۸۹</p>
				<?php echo $form; ?>
			</div>
			<div class="nlot-keys" aria-hidden="true"><span>۱</span><span>۲ abc</span><span>۳ def</span><span>۴ ghi</span><span>۵ jkl</span><span>۶ mno</span></div>
		</div>
		<div class="nlot-right">
			<div class="nlot-card">
				<h3>مسیر سفارش شما</h3>
				<ol class="nlot-steps">
					<li><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2.5l2.2 11h10.6L20.5 7H7"/><circle cx="9.5" cy="19.5" r="1.4"/><circle cx="17" cy="19.5" r="1.4"/></svg></span><span><b>ثبت سفارش</b><small>پیامک ثبت سفارش برای شما ارسال می‌شود.</small></span></li>
					<li><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/></svg></span><span><b>بررسی و آماده‌سازی</b><small>سفارش بررسی و بسته‌بندی می‌شود.</small></span></li>
					<li><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg></span><span><b>ارسال با پست</b><small>پس از ارسال، کد رهگیری پستی برایتان پیامک می‌شود.</small></span></li>
					<li><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11l8-7 8 7v9H4z"/><path d="M9 20v-6h6v6"/></svg></span><span><b>تحویل به شما</b><small>بسته به آدرسی که ثبت کرده‌اید تحویل می‌شود.</small></span></li>
				</ol>
			</div>
			<div class="nlot-side">
				<a class="nlot-mini" href="https://tracking.post.ir/" target="_blank" rel="noopener"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/></svg></span><span><b>رهگیری مرسوله پستی</b><small>کد رهگیری پیامک‌شده را در سایت پست وارد کنید</small></span><span class="go">سایت پست</span></a>
				<a class="nlot-mini" href="/my-account/orders/"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8.5" r="3.8"/><path d="M4.5 20c1.4-3.6 4.3-5.4 7.5-5.4s6.1 1.8 7.5 5.4"/></svg></span><span><b>سفارش‌های من</b><small>همه سفارش‌ها در حساب کاربری</small></span><span class="go">مشاهده</span></a>
				<a class="nlot-mini call" href="tel:09960311578"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9a6 6 0 1112 0c0 5 2 6.5 2 6.5H4S6 14 6 9z"/><path d="M10 19a2 2 0 004 0"/></svg></span><span><b>پشتیبانی نوکیالند</b><small class="ltr">۰۹۹۶۰۳۱۱۵۷۸</small></span><span class="go">تماس</span></a>
			</div>
			<div class="nlot-card nlot-faq">
				<h3>سؤالات متداول</h3>
				<details><summary>شماره سفارش را از کجا پیدا کنم؟</summary><p>شماره سفارش در پیامک ثبت سفارش و در بخش «سفارش‌ها»ی حساب کاربری شما آمده است. می‌توانید به‌جای آن، شماره موبایلی که با آن خرید کرده‌اید را هم وارد کنید.</p></details>
				<details><summary>کد رهگیری پستی کی به دستم می‌رسد؟</summary><p>وقتی سفارش با پست ارسال شد، برایتان پیامک می‌آید و کد رهگیری هم جداگانه پیامک می‌شود. با این کد می‌توانید مرسوله را در سایت پست دنبال کنید.</p></details>
				<details><summary>وضعیت سفارشم تغییر نکرده، چه کار کنم؟</summary><p>با پشتیبانی نوکیالند تماس بگیرید و شماره سفارش را بگویید تا وضعیت آن را برایتان بررسی کنیم.</p></details>
			</div>
		</div>
	</div>
</div>
<script>
(function(){var s=document.currentScript,r=s&&s.closest('.nlot');if(!r)return;
if(!('IntersectionObserver' in window)){r.classList.add('in');return}
var st=r.querySelector('.nlot-steps');var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){r.classList.add('in');io.disconnect()}})},{rootMargin:'0px 0px -10%'});io.observe(st);
var i=r.querySelector('#your_order');if(i){i.setAttribute('placeholder','شماره سفارش یا موبایل');i.setAttribute('inputmode','text');i.setAttribute('autocomplete','off')}
})();
</script>
</div>
	<?php
	return ob_get_clean();
});
