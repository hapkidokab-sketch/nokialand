/* موقت — ابزار اجرای یک‌باره تتیس برای ویرایش داده المنتور. بعد از استفاده حذف شود. */
add_action('admin_init', function () {
	if (!isset($_GET['tetis_run']) || $_GET['tetis_run'] !== 'nl20261220b' || !current_user_can('manage_options')) {
		return;
	}
	$do = isset($_GET['do']) ? sanitize_key($_GET['do']) : '';
	$id = isset($_GET['pid']) ? (int) $_GET['pid'] : 0;
	$out = array('do' => $do, 'pid' => $id);

	$load = function ($id) {
		$raw = get_post_meta($id, '_elementor_data', true);
		$data = is_string($raw) ? json_decode($raw, true) : $raw;
		return array($raw, is_array($data) ? $data : null);
	};
	$walk = function (&$els, $cb) use (&$walk) {
		foreach ($els as $k => &$el) {
			$r = $cb($el, $k, $els);
			if ($r === 'remove') {
				unset($els[$k]);
				continue;
			}
			if (!empty($el['elements']) && is_array($el['elements'])) {
				$walk($el['elements'], $cb);
				$el['elements'] = array_values($el['elements']);
			}
		}
		unset($el);
	};
	$save = function ($id, $raw, $data) {
		$bk = 'tetis_bak_elementor_' . $id . '_20261220b';
		if (get_option($bk, null) === null) {
			add_option($bk, $raw, '', 'no');
		}
		update_post_meta($id, '_elementor_data', wp_slash(wp_json_encode(array_values($data))));
		delete_post_meta($id, '_elementor_element_cache');
		delete_post_meta($id, '_elementor_css');
		if (class_exists('\Elementor\Plugin')) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		clean_post_cache($id);
		return $bk;
	};

	list($raw, $data) = $load($id);
	if (!$data) {
		$out['error'] = 'no elementor data';
	} elseif ($do === 'dump') {
		$list = array();
		$walk($data, function (&$el) use (&$list) {
			$s = isset($el['settings']) ? $el['settings'] : array();
			$list[] = array(
				'id' => $el['id'],
				't'  => isset($el['widgetType']) ? $el['widgetType'] : $el['elType'],
				'sc' => isset($s['shortcode']) ? $s['shortcode'] : '',
				'len' => strlen(isset($s['editor']) ? $s['editor'] : (isset($s['html']) ? $s['html'] : '')),
			);
		});
		$out['els'] = $list;
	} elseif ($do === 'acc') {
		$log = array();
		$walk($data, function (&$el) use (&$log) {
			if ($el['id'] !== '3cd69d31' || !isset($el['settings']['editor'])) {
				return;
			}
			$h = $el['settings']['editor'];
			$h = preg_replace('~<section class="band">\s*<div class="promo">\s*<h2>لوازم جانبی نوکیا</h2>.*?</section>~su', "\n[nl_acc_rail]\n", $h, 1, $c1);
			$log = array('acc_replaced' => $c1, 'sc' => substr_count($h, '[nl_acc_rail]'));
			$el['settings']['editor'] = $h;
		});
		$out['log'] = $log;
		if (!empty($log['acc_replaced'])) { $out['backup'] = $save($id, $raw, $data); $out['saved'] = true; } else { $out['saved'] = false; }
	} elseif ($do === 'home') {
		$log = array();
		$walk($data, function (&$el) use (&$log) {
			if ($el['id'] !== '3cd69d31' || !isset($el['settings']['editor'])) {
				return;
			}
			$h = $el['settings']['editor'];
			$h = preg_replace('~<section[^>]*nl-installment[^>]*>.*?</section>~su', '', $h, -1, $c1);
			$h = preg_replace('~<a[^>]*href="[^"]*loan-request[^"]*"[^>]*>\s*خرید اقساطی\s*</a>~u', '<a class="card" href="#nl-prices">گوشی بر اساس بودجه</a>', $h, -1, $c2);
			$c3 = 0;
			if (strpos($h, '[nl_price_rails]') === false) {
				$p = strpos($h, 'id="nl-cats"');
				$e = $p !== false ? strpos($h, '</section>', $p) : false;
				if ($e !== false) {
					$h = substr($h, 0, $e + 10) . "\n[nl_price_rails]\n" . substr($h, $e + 10);
					$c3 = 1;
				}
			}
			$log = array('installment_removed' => $c1, 'perk_card_replaced' => $c2, 'rails_inserted' => $c3, 'loan_left' => substr_count($h, 'loan-request'));
			$el['settings']['editor'] = $h;
		});
		$out['log'] = $log;
		if (!empty($log) && $log['installment_removed'] === 1 && $log['perk_card_replaced'] === 1 && $log['rails_inserted'] === 1) {
			$out['backup'] = $save($id, $raw, $data);
			$out['saved'] = true;
		} else {
			$out['saved'] = false;
		}
	} elseif ($do === 'track') {
		$log = array('removed' => 0, 'shortcode' => 0);
		$walk($data, function (&$el) use (&$log) {
			if ($el['id'] === '552c9a1') {
				$log['removed']++;
				return 'remove';
			}
			if ($el['id'] === '18e7004' && isset($el['settings']['shortcode'])) {
				$el['settings']['shortcode'] = '[nl_order_track]';
				$log['shortcode']++;
			}
		});
		$out['log'] = $log;
		if ($log['removed'] === 1 && $log['shortcode'] === 1) {
			$out['backup'] = $save($id, $raw, $data);
			$out['saved'] = true;
		} else {
			$out['saved'] = false;
		}
	}
	wp_send_json($out);
});
