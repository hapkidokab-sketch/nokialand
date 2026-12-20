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

if (!function_exists('nlx_pr_css')) {
	function nlx_pr_css()
	{
		static $done = false;
		if ($done) {
			return;
		}
		$done = true;
		?>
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
		<?php
	}
}

if (!function_exists('nlx_pr_card')) {
	function nlx_pr_card($p, $attr = '')
	{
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
		<a class="nlpr-card"<?php echo $attr; ?> href="<?php echo esc_url($link); ?>">
			<span class="nlpr-ph">
				<?php echo $p->get_image('woocommerce_thumbnail', array('loading' => 'lazy', 'decoding' => 'async', 'alt' => esc_attr($p->get_name()))); ?>
				<?php if ($off) : ?><span class="nlpr-off"><?php echo esc_html($off); ?> تخفیف</span><?php endif; ?>
			</span>
			<span class="nlpr-nm"><?php echo esc_html($p->get_name()); ?></span>
			<span class="nlpr-pr"><?php echo wp_kses_post($p->is_type('variable') ? '<small class="nlpr-from">از</small> ' . wc_price($p->get_variation_price('min', true)) : $p->get_price_html()); ?></span>
			<span class="nlpr-go">مشاهده و خرید</span>
		</a>
		<?php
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
<?php nlx_pr_css(); ?>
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
		<?php foreach ($b['items'] as $it) { nlx_pr_card($it[1]); } ?>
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
.elementor-top-section:has(.nlot){z-index:1!important}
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

/* ---------------------------------------------------------------- *
 *  لوازم جانبی صفحه اصلی  [nl_acc_rail]
 * ---------------------------------------------------------------- */
add_shortcode('nl_acc_rail', function () {
	if (!function_exists('wc_get_product')) {
		return '';
	}
	$q = new WP_Query(array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'posts_per_page'      => 40,
		'fields'              => 'ids',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
		'tax_query'           => array(array('taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => array('accessories'), 'include_children' => true)),
		'meta_query'          => array(array('key' => '_stock_status', 'value' => 'instock')),
	));
	$names = array('bat' => 'باتری', 'chg' => 'شارژر', 'mem' => 'مموری', 'case' => 'گارد و قاب', 'etc' => 'سایر');
	$order = array_flip(array_keys($names));
	$items = array();
	foreach (array_unique($q->posts) as $id) {
		$p = wc_get_product($id);
		if (!$p || !$p->is_visible() || !$p->is_in_stock() || (float) $p->get_price() <= 0) {
			continue;
		}
		$nm = $p->get_name();
		if (has_term('battery', 'product_cat', $id)) {
			$g = 'bat';
		} elseif (has_term('sdcard', 'product_cat', $id)) {
			$g = 'mem';
		} elseif (mb_strpos($nm, 'شارژر') !== false) {
			$g = 'chg';
		} elseif (preg_match('/گارد|قاب|کاور/u', $nm)) {
			$g = 'case';
		} else {
			$g = 'etc';
		}
		$items[] = array($g, (float) $p->get_price(), $p);
	}
	if (count($items) < 2) {
		return '';
	}
	usort($items, function ($a, $b) use ($order) {
		return array($order[$a[0]], $a[1]) <=> array($order[$b[0]], $b[1]);
	});
	$items = array_slice($items, 0, 16);
	$groups = array();
	foreach ($items as $it) {
		$groups[$it[0]] = isset($groups[$it[0]]) ? $groups[$it[0]] + 1 : 1;
	}
	$all = home_url('/product-category/accessories/');

	ob_start();
	?>
<section class="nlpr nlac" id="nl-acc" dir="rtl">
<?php nlx_pr_css(); ?>
<style>
.nlac{padding:26px 0 10px}
.nlac-box{position:relative;overflow:hidden;border-radius:26px;padding:18px 14px 14px;background:radial-gradient(120% 90% at 100% 0,#2549c4 0,#16349a 42%,#0a1c51 100%);box-shadow:0 30px 50px -36px rgba(10,28,81,.9);color:#fff}
.nlac-box::before{content:"";position:absolute;inset:0;pointer-events:none;opacity:.22;background-image:radial-gradient(rgba(255,255,255,.55) 1px,transparent 1.4px);background-size:14px 14px;-webkit-mask-image:linear-gradient(200deg,#000,transparent 60%);mask-image:linear-gradient(200deg,#000,transparent 60%)}
.nlac-top{position:relative;display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.nlac-top .t{flex:1 1 220px}
.nlac h2{font-size:clamp(21px,3vw,30px);font-weight:900;line-height:1.45;color:#fff!important}
.nlac h2::before{display:none!important}
.nlac-top p{font-size:13.5px;color:#fff;opacity:.92}
.nlac-bat{flex:none;display:flex;align-items:center;gap:8px;height:46px;padding:0 12px;border-radius:14px;background:linear-gradient(180deg,#f4f7ff,#dfe7fc);border:2px solid #0a1c51;color:#0a1c51;font-weight:900;font-size:13px;box-shadow:inset 0 2px 6px rgba(16,26,56,.16)}
.nlac-bat .cell{position:relative;display:flex;gap:2px;width:34px;height:18px;padding:2px;border:2px solid currentColor;border-radius:4px}
.nlac-bat .cell::after{content:"";position:absolute;left:-5px;top:4px;width:3px;height:6px;border-radius:2px 0 0 2px;background:currentColor}
.nlac-bat .cell i{flex:1;border-radius:1px;background:currentColor;opacity:.12;animation:2.4s steps(1) infinite}
.nlac-bat .cell i:nth-child(1){animation-name:nlac-c4}.nlac-bat .cell i:nth-child(2){animation-name:nlac-c3}.nlac-bat .cell i:nth-child(3){animation-name:nlac-c2}.nlac-bat .cell i:nth-child(4){animation-name:nlac-c1}
@keyframes nlac-c4{0%,19%{opacity:.12}20%,100%{opacity:1}}
@keyframes nlac-c3{0%,39%{opacity:.12}40%,100%{opacity:1}}
@keyframes nlac-c2{0%,59%{opacity:.12}60%,100%{opacity:1}}
@keyframes nlac-c1{0%,79%{opacity:.12}80%,100%{opacity:1}}
.nlac .nlpr-all{background:linear-gradient(180deg,#fbd574,#f2b63f);color:#0a1c51!important;box-shadow:0 12px 22px -12px #f2b63f}
.nlac .nlpr-all:hover{background:#fbd574}
.nlac-tabs{position:relative;display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;margin:0 -14px 12px;padding:0 14px}
.nlac-tabs::-webkit-scrollbar{display:none}
.nlac-tabs button{flex:none;min-height:40px;padding:0 14px;border-radius:999px;border:1.5px solid rgba(255,255,255,.28);border-bottom-width:3px;background:rgba(255,255,255,.08);color:#fff;font:inherit;font-size:13px;font-weight:800;cursor:pointer;transition:background .25s,border-color .25s,color .25s,transform .2s cubic-bezier(.2,.8,.2,1)}
.nlac-tabs button small{font-size:11px;opacity:.8;margin-inline-start:4px}
.nlac-tabs button:active{transform:translateY(2px)}
.nlac-tabs button[aria-pressed="true"]{background:#fff;border-color:#fff;color:#0a1c51}
.nlac .nlpr-rail{position:relative}
.nlac .nlpr-card{color:#131f39;border-color:transparent;box-shadow:0 18px 30px -24px rgba(0,0,0,.7)}
.nlac .nlpr-card[hidden]{display:none}
.nlac .nlpr-card .nlpr-tag{position:absolute;top:8px;right:8px;font-size:10.5px;font-weight:800;color:#16349a;background:#fff;border:1px solid #d6e0fa;padding:1px 8px;border-radius:999px}
@media(min-width:700px){.nlac-box{padding:22px 20px 18px}.nlac-tabs{margin:0 0 14px;padding:0}}
@media(min-width:1024px){.nlac{padding:40px 0 16px}.nlac-box{padding:26px 26px 20px;border-radius:30px}}
@media(prefers-reduced-motion:reduce){.nlac-bat .cell i{animation:none;opacity:1}}
</style>
<div class="nlac-box">
	<div class="nlac-top">
		<div class="t">
			<h2>لوازم جانبی نوکیا</h2>
			<p>شارژر، باتری و دیگر لوازم گوشی‌های نوکیا؛ <?php echo esc_html(nlx_fa(count($items))); ?> کالای موجود</p>
		</div>
		<span class="nlac-bat" aria-hidden="true"><span class="cell"><i></i><i></i><i></i><i></i></span>شارژ کامل</span>
		<a class="nlpr-all" href="<?php echo esc_url($all); ?>">مشاهده همه<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M15 6l-6 6 6 6"/></svg></a>
	</div>
	<?php if (count($groups) > 1) : ?>
	<div class="nlac-tabs" role="group" aria-label="فیلتر لوازم جانبی">
		<button type="button" data-nlac="all" aria-pressed="true">همه<small><?php echo esc_html(nlx_fa(count($items))); ?></small></button>
		<?php foreach ($groups as $g => $c) : ?>
		<button type="button" data-nlac="<?php echo esc_attr($g); ?>" aria-pressed="false"><?php echo esc_html($names[$g]); ?><small><?php echo esc_html(nlx_fa($c)); ?></small></button>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	<div class="nlpr-rail nlac-rail">
		<?php foreach ($items as $it) { nlx_pr_card($it[2], ' data-g="' . esc_attr($it[0]) . '"'); } ?>
	</div>
</div>
<script>
(function(){var s=document.currentScript,r=s&&s.closest('.nlac');if(!r)return;
r.addEventListener('click',function(e){var b=e.target.closest('[data-nlac]');if(!b)return;var g=b.getAttribute('data-nlac');
r.querySelectorAll('[data-nlac]').forEach(function(x){x.setAttribute('aria-pressed',x===b?'true':'false')});
r.querySelectorAll('.nlac-rail .nlpr-card').forEach(function(c){c.hidden=!(g==='all'||c.getAttribute('data-g')===g)});
var rail=r.querySelector('.nlac-rail');rail.scrollLeft=0;rail.dispatchEvent(new Event('scroll'))});
})();
</script>
</section>
	<?php
	return ob_get_clean();
});

/* ---------------------------------------------------------------- *
 *  موشن گوشی دکمه‌ای (خانه و پیگیری سفارش) — پیشوند nlm
 * ---------------------------------------------------------------- */
add_action('wp_footer', function () {
	if (is_admin() || !(is_front_page() || is_page(8165))) {
		return;
	}
	?>
<style id="nlm-css">
.nlm-on .nlm-k{opacity:0;transform:translateY(18px) scale(.95);transition:opacity .6s cubic-bezier(.2,.8,.2,1) var(--d,0s),transform .7s cubic-bezier(.2,.8,.2,1) var(--d,0s)}
.nlm-on .nlm-k.nlm-in{opacity:1;transform:none}
.nlm-tx{display:inline;}
.nlm-on .nlm-typing .nlm-tx{display:inline-block;clip-path:inset(0 0 0 100%);animation:nlm-type var(--t,.9s) steps(var(--n,16)) forwards}
@keyframes nlm-type{to{clip-path:inset(0 0 0 0)}}
.nlm-cur{display:inline-block;width:.12em;min-width:3px;height:.95em;margin-inline-start:.12em;vertical-align:-.1em;border-radius:1px;background:#f2b63f;opacity:0}
.nlm-on .nlm-typing .nlm-cur{animation:nlm-blink .5s steps(1) var(--t,.9s) 5 forwards}
@keyframes nlm-blink{0%{opacity:1}50%{opacity:0}100%{opacity:0}}
/* LCD هیرو */
.nlm-lcd{position:absolute;z-index:3;top:30%;right:-4px;width:172px;padding:8px 9px 7px;border-radius:16px;background:#0a1c51;box-shadow:0 22px 36px -22px rgba(10,28,81,.9),inset 0 1px 0 rgba(255,255,255,.14);direction:ltr;font-family:inherit;animation:nlm-float 5s ease-in-out infinite;pointer-events:none}
.nlm-lcd .scr{border-radius:9px;padding:6px 8px 5px;background:linear-gradient(180deg,#f4f7ff,#d9e3fb);box-shadow:inset 0 2px 7px rgba(16,26,56,.25);color:#0a1c51}
.nlm-lcd .bar{display:flex;align-items:center;justify-content:space-between;font-size:10.5px;font-weight:900;line-height:1}
.nlm-lcd .sig,.nlm-lcd .bat{display:flex;align-items:flex-end;gap:1.5px;height:10px}
.nlm-lcd .sig i{width:3px;background:currentColor;border-radius:1px;animation:nlm-sig 2.6s steps(1) infinite}
.nlm-lcd .sig i:nth-child(1){height:3px}.nlm-lcd .sig i:nth-child(2){height:5px;animation-delay:.2s}.nlm-lcd .sig i:nth-child(3){height:7.5px;animation-delay:.4s}.nlm-lcd .sig i:nth-child(4){height:10px;animation-delay:.6s}
@keyframes nlm-sig{0%{opacity:.15}12%,100%{opacity:1}}
.nlm-lcd .bat{align-items:center;gap:1px;padding:1px;height:9px;border:1.5px solid currentColor;border-radius:2px;position:relative}
.nlm-lcd .bat::after{content:"";position:absolute;right:-3.5px;top:2px;width:2px;height:3px;background:currentColor}
.nlm-lcd .bat i{width:3px;height:100%;background:currentColor}
.nlm-lcd .ln{display:flex;align-items:center;justify-content:center;min-height:30px;margin:4px 0 2px;font-size:16px;font-weight:900;letter-spacing:.5px;white-space:nowrap;overflow:hidden}
.nlm-lcd .ln.fa{direction:rtl;letter-spacing:0;font-size:14px}
.nlm-lcd .ln b{font-weight:900}
.nlm-lcd .ln .c{display:inline-block;width:2px;height:15px;margin:0 2px;background:currentColor;animation:nlm-blink2 .9s steps(1) infinite}
@keyframes nlm-blink2{50%{opacity:0}}
.nlm-lcd .soft{display:flex;justify-content:space-between;font-size:9.5px;font-weight:800;opacity:.7;direction:rtl}
.nlm-lcd .keys{display:grid;grid-template-columns:repeat(3,1fr);gap:4px;margin-top:7px}
.nlm-lcd .keys i{height:9px;border-radius:5px;background:rgba(255,255,255,.16);transition:background .12s}
.nlm-lcd .keys i.on{background:#f2b63f;box-shadow:0 0 10px #f2b63f}
@keyframes nlm-float{50%{transform:translateY(-8px)}}
.nlm-ring{animation:nlm-ring .9s cubic-bezier(.2,.8,.2,1) 2}
@keyframes nlm-ring{0%,100%{transform:rotate(0)}15%{transform:rotate(-14deg)}30%{transform:rotate(12deg)}45%{transform:rotate(-9deg)}60%{transform:rotate(6deg)}}
/* مار پیکسلی */
.nlm-snake{position:relative;height:18px;margin:8px 0;overflow:hidden;pointer-events:none}
.nlm-snake::before{content:"";position:absolute;inset:8px 0 auto;height:2px;background-image:radial-gradient(circle,#c9d5f5 1px,transparent 1.3px);background-size:10px 2px;background-position:center}
.nlm-snake .trk{position:absolute;inset:0}
.nlm-snake .s{position:absolute;top:5px;right:-80px;width:8px;height:8px;border-radius:2px;background:#2549c4;box-shadow:10px 0 #2549c4,20px 0 #3d5fd0,30px 0 #5a77d8,40px 0 #7a92e1,50px 0 #a3b5ec}
.nlm-snake .f{position:absolute;top:5px;width:8px;height:8px;border-radius:2px;background:#f2b63f;animation:nlm-blink2 .8s steps(1) infinite}
.nlm-snake.nlm-in .trk{animation:nlm-slither 11s steps(110) infinite}
@keyframes nlm-slither{to{transform:translateX(calc(-100% - 100px))}}
/* نوار پیشرفت ریل */
.nlm-prog{display:flex;align-items:center;gap:10px;margin-top:4px;direction:rtl}
.nlm-prog .n{flex:none;min-width:52px;height:28px;padding:0 9px;border-radius:9px;display:grid;place-items:center;font-size:12px;font-weight:900;color:#0a1c51;background:linear-gradient(180deg,#f4f7ff,#dfe7fc);border:1.5px solid #0a1c51}
.nlm-prog .tr{flex:1;height:8px;border-radius:5px;background:repeating-linear-gradient(270deg,#dfe6f5 0 10px,transparent 10px 12px);overflow:hidden}
.nlm-prog .tr b{display:block;height:100%;width:100%;background:repeating-linear-gradient(270deg,#2549c4 0 10px,transparent 10px 12px);transform-origin:100% 50%;transform:scaleX(.1);transition:transform .35s cubic-bezier(.2,.8,.2,1)}
.nlac .nlm-prog .n{border-color:#fff}
.nlac .nlm-prog .tr{background:repeating-linear-gradient(270deg,rgba(255,255,255,.18) 0 10px,transparent 10px 12px)}
.nlac .nlm-prog .tr b{background:repeating-linear-gradient(270deg,#f2b63f 0 10px,transparent 10px 12px)}
.nlm-prog[hidden]{display:none}
@media(max-width:699px){.nlm-lcd{width:138px;top:auto;bottom:22%;right:-2px;padding:6px 7px 6px}.nlm-lcd .ln{font-size:13px;min-height:24px}.nlm-lcd .ln.fa{font-size:12px}.nlm-lcd .keys{display:none}}
@media(prefers-reduced-motion:reduce){.nlm-on .nlm-k{opacity:1;transform:none;transition:none}.nlm-on .nlm-typing .nlm-tx{clip-path:none;animation:none}.nlm-cur,.nlm-snake{display:none}.nlm-lcd,.nlm-lcd *{animation:none!important}}
</style>
<script id="nlm-js">
(function(){
var RM=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
var D=document,root=D.querySelector('.nl26')||D.querySelector('.nlot');if(!root||!('IntersectionObserver' in window))return;
var FA='۰۱۲۳۴۵۶۷۸۹',fa=function(s){return String(s).replace(/\d/g,function(d){return FA[d]})};
D.documentElement.classList.add('nlm-on');
function io(fn,m){var o=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){fn(e.target);o.unobserve(e.target)}})},{rootMargin:m||'0px 0px -10% 0px'});return o}

/* ۱) ورود کلیدی (مثل فشردن دکمه کیپد) */
var groups=[].slice.call(D.querySelectorAll('.nl26 .perks, .nl26 .nl-catgrid, .nl26 .band .grid, .nlpr-band, .nlac-box, .nlot-side'));
var gio=io(function(g){var k=g.querySelectorAll('.nlm-k');for(var i=0;i<k.length;i++){(function(el){el.classList.add('nlm-in');setTimeout(function(){el.classList.remove('nlm-k','nlm-in');el.style.removeProperty('--d')},1500)})(k[i])}});
groups.forEach(function(g){var kids=g.matches('.nlpr-band,.nlac-box')?g.querySelectorAll('.nlpr-card'):g.children;var n=0;
 for(var i=0;i<kids.length;i++){var c=kids[i];if(c.tagName==='STYLE'||c.tagName==='SCRIPT')continue;c.classList.add('nlm-k');c.style.setProperty('--d',(Math.min(n,7)*0.07)+'s');n++}
 if(RM){[].forEach.call(g.querySelectorAll('.nlm-k'),function(x){x.classList.remove('nlm-k')})}else gio.observe(g)});
[].forEach.call(D.querySelectorAll('.nl26 .nl-soldier, .nl26 .band .promo'),function(b){if(RM)return;b.classList.add('nlm-k');io(function(x){x.classList.add('nlm-in');setTimeout(function(){x.classList.remove('nlm-k','nlm-in')},1500)}).observe(b)});

/* ۲) تیترها مثل تایپ پیامک با کیپد */
if(!RM){var hio=io(function(h){h.classList.add('nlm-typing')});
[].forEach.call(D.querySelectorAll('.nl26 .band > h2, .nl26 .band h2, .nlpr-head h2, .nlac h2, .nlot h2'),function(h){if(h.querySelector('.nlm-tx'))return;
 var len=(h.textContent||'').trim().length;if(!len||len>60)return;var sp=D.createElement('span');sp.className='nlm-tx';
 while(h.firstChild)sp.appendChild(h.firstChild);h.appendChild(sp);var c=D.createElement('span');c.className='nlm-cur';c.setAttribute('aria-hidden','true');h.appendChild(c);
 var n=Math.min(Math.max(len,8),28);h.style.setProperty('--n',n);h.style.setProperty('--t',(n*0.045).toFixed(2)+'s');hio.observe(h)})}

/* ۳) بازه قیمت مثل شماره‌گیری */
if(!RM){var lio=io(function(b){var f=b.textContent,i=0,t=setInterval(function(){i++;if(i>12){clearInterval(t);b.textContent=f;return}b.textContent=f.replace(/[۰-۹]/g,function(){return FA[Math.random()*10|0]})},55)});
[].forEach.call(D.querySelectorAll('.nlpr-lcd b'),function(b){lio.observe(b)})}

/* ۴) نوار پیشرفت و شمارنده ریل‌ها */
[].forEach.call(D.querySelectorAll('.nlpr-rail'),function(rail){if(rail.nextElementSibling&&rail.nextElementSibling.classList.contains('nlm-prog'))return;
 var p=D.createElement('div');p.className='nlm-prog';p.setAttribute('aria-hidden','true');p.innerHTML='<span class="n"></span><span class="tr"><b></b></span>';rail.parentNode.insertBefore(p,rail.nextSibling);
 var n=p.querySelector('.n'),b=p.querySelector('b'),raf=0;
 function up(){raf=0;var cards=[].filter.call(rail.querySelectorAll('.nlpr-card'),function(c){return !c.hidden});var tot=cards.length,max=rail.scrollWidth-rail.clientWidth;
  if(!tot||max<4){p.hidden=true;return}p.hidden=false;var sl=Math.abs(rail.scrollLeft),r=Math.min(1,sl/max);var w=cards[0].getBoundingClientRect().width+10;
  var seen=Math.min(tot,Math.max(1,Math.round((sl+rail.clientWidth+4)/w)));n.textContent=fa(seen)+' / '+fa(tot);b.style.transform='scaleX('+Math.max(.06,seen/tot)+')'}
 rail.addEventListener('scroll',function(){if(!raf)raf=requestAnimationFrame(up)},{passive:true});window.addEventListener('resize',up);setTimeout(up,60)});

/* ۵) مار پیکسلی بین بخش‌ها */
if(!RM){var sio=new IntersectionObserver(function(es){es.forEach(function(e){e.target.classList.toggle('nlm-in',e.isIntersecting)})});
[D.getElementById('nl-prices'),D.getElementById('nl-acc')].forEach(function(t){if(!t||!t.parentNode)return;var s=D.createElement('div');s.className='nlm-snake';s.setAttribute('aria-hidden','true');
 s.innerHTML='<span class="trk"><i class="s"></i></span><i class="f" style="left:'+(14+Math.random()*30|0)+'%"></i>';t.parentNode.insertBefore(s,t);sio.observe(s)})}

/* ۶) گوشی LCD در هیرو: اسم مدل‌ها و شماره‌گیری */
var art=D.querySelector('.nl-hero3__art');
if(art){var L=D.createElement('div');L.className='nlm-lcd';L.setAttribute('aria-hidden','true');
 L.innerHTML='<div class="scr"><div class="bar"><span class="sig"><i></i><i></i><i></i><i></i></span><span class="clk"></span><span class="bat"><i></i><i></i><i></i></span></div><div class="ln"><b></b><span class="c"></span></div><div class="soft"><span>منو</span><span>نوکیالند</span></div></div><div class="keys"><i></i><i></i><i></i><i></i><i></i><i></i></div>';
 if(getComputedStyle(art).position==='static')art.style.position='relative';art.appendChild(L);
 var clk=L.querySelector('.clk'),ln=L.querySelector('.ln'),tx=L.querySelector('.ln b'),keys=L.querySelectorAll('.keys i');
 function tick(){var d=new Date();clk.textContent=fa(('0'+d.getHours()).slice(-2)+':'+('0'+d.getMinutes()).slice(-2))}tick();setInterval(tick,15000);
 var seq=[['NOKIA 1200'],['NOKIA 6300'],['NOKIA 215 4G'],['۰۹۹۶۰۳۱۱۵۷۸',1],['در حال تماس…',1,1],['NOKIA 3310'],['NOKIA 130'],['HOPE K35']];
 var si=0,vis=true,busy=false;
 new IntersectionObserver(function(es){vis=es[0].isIntersecting;if(vis&&!busy)run()}).observe(art);
 function press(){var k=keys[Math.random()*keys.length|0];k.classList.add('on');setTimeout(function(){k.classList.remove('on')},140)}
 function run(){if(RM){tx.textContent='NOKIA';return}if(!vis||D.hidden){busy=false;return}busy=true;var it=seq[si%seq.length];si++;
  ln.classList.toggle('fa',!!it[1]);var s=it[0],i=0,instant=it[2];
  if(instant){tx.textContent=s;setTimeout(del,1500);return}
  tx.textContent='';var t=setInterval(function(){i++;tx.textContent=s.slice(0,i);if(s.charAt(i-1)!==' ')press();if(i>=s.length){clearInterval(t);setTimeout(del,1600)}},it[1]?120:95);
  function del(){var j=tx.textContent.length,u=setInterval(function(){j--;tx.textContent=tx.textContent.slice(0,Math.max(0,j));if(j<=0){clearInterval(u);setTimeout(run,350)}},35)}}
 if(RM)tx.textContent='NOKIA';else setTimeout(run,900)}

/* ۷) کارت پشتیبانی: شماره‌گیری و زنگ */
var bd=D.querySelector('.nl-hero3__badge');
if(bd&&!RM){var num=bd.querySelector('small'),ic=bd.querySelector('i');if(num){var full=num.textContent;num.style.display='inline-block';num.style.minWidth=num.getBoundingClientRect().width+'px';
 function dial(){if(D.hidden)return;var i=0;num.textContent='';var t=setInterval(function(){i++;num.textContent=full.slice(0,i);if(i>=full.length){clearInterval(t);if(ic){ic.classList.remove('nlm-ring');void ic.offsetWidth;ic.classList.add('nlm-ring')}}},85)}
 setTimeout(dial,2600);setInterval(dial,11000)}}
})();
</script>
	<?php
}, 30);
