<?php
defined( 'ABSPATH' ) || exit;

class NLS_Admin {

	const CAP  = 'manage_woocommerce';
	const PAGE = 'nls';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_head', array( __CLASS__, 'css' ) );

		foreach ( array( 'save_site', 'delete_site', 'test_site', 'bulk', 'push_now', 'unlink', 'all', 'save_settings', 'clear_log' ) as $a ) {
			add_action( 'admin_post_nls_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}

		// Products list: status column + bulk actions.
		add_filter( 'manage_edit-product_columns', array( __CLASS__, 'column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'bulk_actions-edit-product', array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-product', array( __CLASS__, 'handle_list_bulk' ), 10, 3 );

		// Product edit screen.
		add_action( 'add_meta_boxes_product', function () {
			add_meta_box( 'nls_box', 'ارسال به سایت‌های دیگر', array( __CLASS__, 'metabox' ), 'product', 'side', 'default' );
		} );
	}

	public static function menu() {
		add_submenu_page( 'woocommerce', 'همگام‌سازی سایت‌ها', 'همگام‌سازی سایت‌ها', self::CAP, self::PAGE, array( __CLASS__, 'page' ) );
	}

	private static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	private static function action_url( $action, array $args = array() ) {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'nls_' . $action ), $args ), admin_url( 'admin-post.php' ) ), 'nls_' . $action );
	}

	private static function guard( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( 'دسترسی ندارید.' );
		}
		check_admin_referer( 'nls_' . $action );
	}

	private static function notice( $type, $msg ) {
		$list   = (array) get_transient( 'nls_notice_' . get_current_user_id() );
		$list[] = array( $type, $msg );
		set_transient( 'nls_notice_' . get_current_user_id(), array_filter( $list ), 120 );
	}

	private static function back( $fallback = null ) {
		$to = wp_get_referer() ?: ( $fallback ?: self::url() );
		wp_safe_redirect( remove_query_arg( array( 'nls_done' ), $to ) );
		exit;
	}

	public static function notices() {
		$key  = 'nls_notice_' . get_current_user_id();
		$list = get_transient( $key );
		if ( ! $list ) {
			return;
		}
		delete_transient( $key );
		foreach ( (array) $list as $n ) {
			if ( is_array( $n ) && 2 === count( $n ) ) {
				printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $n[0] ), esc_html( $n[1] ) );
			}
		}
	}

	public static function css() {
		echo '<style>
		.nls-badge{display:inline-block;padding:1px 7px;margin:1px;border-radius:10px;font-size:11px;line-height:18px;background:#eee;color:#555;white-space:nowrap}
		.nls-ok{background:#d7f5dd;color:#11632a}.nls-warning{background:#fff3cd;color:#7a5a00}.nls-error{background:#fbe0e0;color:#a00}
		.nls-wrap .form-table th{width:220px}.nls-wrap code{direction:ltr;display:inline-block}
		.nls-box p{margin:6px 0}.nls-box .nls-site{border-bottom:1px solid #eee;padding:6px 0}
		.nls-products td,.nls-products th{vertical-align:middle}.nls-products img{width:36px;height:36px;object-fit:cover}
		.nls-ltr{direction:ltr;text-align:left}
		</style>';
	}

	/* ================================================================ page */

	public static function page() {
		$tab  = sanitize_key( $_GET['tab'] ?? 'sites' );
		$tabs = array(
			'sites'    => 'سایت‌های مقصد',
			'products' => 'محصولات',
			'log'      => 'گزارش',
			'settings' => 'تنظیمات و فید',
			'help'     => 'راهنما',
		);
		echo '<div class="wrap nls-wrap"><h1>همگام‌سازی محصولات با سایت‌های دیگر</h1><nav class="nav-tab-wrapper">';
		foreach ( $tabs as $k => $label ) {
			printf( '<a href="%s" class="nav-tab %s">%s</a>', esc_url( self::url( array( 'tab' => $k ) ) ), $k === $tab ? 'nav-tab-active' : '', esc_html( $label ) );
		}
		echo '</nav>';
		switch ( $tab ) {
			case 'products':
				self::tab_products();
				break;
			case 'log':
				self::tab_log();
				break;
			case 'settings':
				self::tab_settings();
				break;
			case 'help':
				self::tab_help();
				break;
			default:
				isset( $_GET['edit'] ) ? self::site_form( sanitize_key( $_GET['edit'] ) ) : self::tab_sites();
		}
		echo '</div>';
	}

	/* ---------------------------------------------------------------- sites */

	private static function tab_sites() {
		$sites  = NLS_Sites::all();
		$counts = NLS_Links::count_by_site();
		echo '<p><a class="button button-primary" href="' . esc_url( self::url( array( 'edit' => 'new' ) ) ) . '">+ افزودن سایت</a></p>';
		if ( ! $sites ) {
			echo '<p>هنوز سایتی اضافه نشده.</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>نام</th><th>نوع</th><th>آدرس</th><th>وضعیت</th><th>محصولات وصل‌شده</th><th>عملیات</th></tr></thead><tbody>';
		foreach ( $sites as $s ) {
			$c     = $counts[ $s['id'] ] ?? array();
			$flags = array();
			$flags[] = $s['enabled'] ? 'فعال' : 'غیرفعال';
			if ( $s['auto_sync'] ) {
				$flags[] = 'به‌روزرسانی خودکار' . ( 'full' === $s['update_mode'] ? ' (کامل)' : ' (قیمت/موجودی)' );
			}
			if ( $s['auto_create'] ) {
				$flags[] = 'ارسال خودکار محصول جدید';
			}
			echo '<tr><td><strong>' . esc_html( $s['name'] ) . '</strong><br><code>' . esc_html( $s['id'] ) . '</code></td>';
			echo '<td>' . ( 'generic' === $s['type'] ? 'سایت کدنویسی‌شده (API اختصاصی)' : 'ووکامرس' ) . '</td>';
			echo '<td class="nls-ltr">' . esc_html( 'generic' === $s['type'] ? ( $s['endpoint'] ?: $s['url'] ) : $s['url'] ) . '</td>';
			echo '<td>' . esc_html( implode( '، ', $flags ) ) . '</td>';
			echo '<td>' . (int) array_sum( $c );
			foreach ( array( 'ok' => 'سالم', 'warning' => 'هشدار', 'error' => 'خطا' ) as $st => $l ) {
				if ( ! empty( $c[ $st ] ) ) {
					printf( ' <span class="nls-badge nls-%s">%s %d</span>', esc_attr( $st ), esc_html( $l ), (int) $c[ $st ] );
				}
			}
			echo '</td><td>';
			printf( '<a class="button" href="%s">ویرایش</a> ', esc_url( self::url( array( 'edit' => $s['id'] ) ) ) );
			printf( '<a class="button" href="%s">تست اتصال</a> ', esc_url( self::action_url( 'test_site', array( 'site' => $s['id'] ) ) ) );
			printf( '<a class="button" href="%s" onclick="return confirm(\'همه‌ی محصولات این سایت را با SKU پیدا کند و وصل کند؟ (در سایت مقصد چیزی تغییر نمی‌کند)\')">وصل‌کردن با SKU</a> ', esc_url( self::action_url( 'all', array( 'site' => $s['id'], 'mode' => 'link' ) ) ) );
			printf( '<a class="button" href="%s" onclick="return confirm(\'قیمت و موجودی همه‌ی محصولات وصل‌شده دوباره ارسال شود؟\')">ارسال دوباره‌ی قیمت‌ها</a> ', esc_url( self::action_url( 'all', array( 'site' => $s['id'], 'mode' => 'price' ) ) ) );
			printf( '<a class="button" href="%s" onclick="return confirm(\'همه‌ی محصولات منتشرشده به این سایت ارسال شوند؟ محصولاتی که نیستند ساخته می‌شوند.\')">ارسال همه‌ی محصولات</a> ', esc_url( self::action_url( 'all', array( 'site' => $s['id'], 'mode' => 'full' ) ) ) );
			printf( '<a class="button-link-delete" href="%s" onclick="return confirm(\'سایت و همه‌ی اتصال‌های محصولاتش حذف شود؟ (محصولات سایت مقصد حذف نمی‌شوند)\')">حذف</a>', esc_url( self::action_url( 'delete_site', array( 'site' => $s['id'] ) ) ) );
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<p class="description">کارهای گروهی در صف پس‌زمینه انجام می‌شوند (ووکامرس → وضعیت → اقدامات زمان‌بندی‌شده، گروه nokialand-sync). نتیجه را در زبانه‌ی «گزارش» ببینید.</p>';
	}

	private static function site_form( $id ) {
		$s     = 'new' === $id ? NLS_Sites::defaults() : NLS_Sites::get( $id );
		if ( ! $s ) {
			echo '<p>سایت پیدا نشد.</p>';
			return;
		}
		$r     = $s['rules'];
		$saved = function ( $k ) use ( $s ) {
			return '' !== $s[ $k ] ? 'ذخیره شده — برای تغییر، مقدار جدید بنویسید' : '';
		};
		$chk   = function ( $k ) use ( $s ) {
			return checked( ! empty( $s[ $k ] ), true, false );
		};
		?>
		<h2><?php echo 'new' === $id ? 'افزودن سایت' : 'ویرایش «' . esc_html( $s['name'] ) . '»'; ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="nls_save_site">
			<input type="hidden" name="site[id]" value="<?php echo esc_attr( $s['id'] ); ?>">
			<?php wp_nonce_field( 'nls_save_site' ); ?>
			<table class="form-table">
				<tr><th>نام</th><td><input class="regular-text" name="site[name]" value="<?php echo esc_attr( $s['name'] ); ?>"></td></tr>
				<tr><th>نوع سایت مقصد</th><td>
					<select name="site[type]" id="nls-type">
						<option value="woocommerce" <?php selected( $s['type'], 'woocommerce' ); ?>>ووکامرس (وردپرس)</option>
						<option value="generic" <?php selected( $s['type'], 'generic' ); ?>>سایت کدنویسی‌شده / هر سیستم دیگر (API اختصاصی)</option>
					</select></td></tr>
				<tr><th>آدرس سایت</th><td><input class="regular-text nls-ltr" name="site[url]" value="<?php echo esc_attr( $s['url'] ); ?>" placeholder="https://example.com"></td></tr>

				<tr class="nls-wc"><th>Consumer key</th><td><input class="regular-text nls-ltr" name="site[consumer_key]" autocomplete="off" placeholder="<?php echo esc_attr( $saved( 'consumer_key' ) ); ?>">
					<p class="description">در سایت مقصد: ووکامرس ← پیکربندی ← پیشرفته ← REST API ← افزودن کلید، دسترسی «خواندن/نوشتن».</p></td></tr>
				<tr class="nls-wc"><th>Consumer secret</th><td><input class="regular-text nls-ltr" name="site[consumer_secret]" autocomplete="off" placeholder="<?php echo esc_attr( $saved( 'consumer_secret' ) ); ?>"></td></tr>
				<tr class="nls-wc"><th>شیوه‌ی اتصال</th><td>
					<select name="site[rest_style]"><option value="pretty" <?php selected( $s['rest_style'], 'pretty' ); ?>>/wp-json/ (معمول)</option><option value="query" <?php selected( $s['rest_style'], 'query' ); ?>>?rest_route= (وقتی پیوندهای یکتا ساده است یا wp-json بسته است)</option></select>
					<select name="site[auth_method]"><option value="header" <?php selected( $s['auth_method'], 'header' ); ?>>کلید در هدر Authorization</option><option value="query" <?php selected( $s['auth_method'], 'query' ); ?>>کلید در آدرس (وقتی هاست هدر را حذف می‌کند)</option></select>
					<p class="description">اگر تست اتصال خطای 401 داد، گزینه‌ی دوم را امتحان کنید. سایت مقصد باید HTTPS باشد.</p></td></tr>

				<tr class="nls-gen"><th>آدرس دریافت‌کننده (endpoint)</th><td><input class="regular-text nls-ltr" name="site[endpoint]" value="<?php echo esc_attr( $s['endpoint'] ); ?>" placeholder="https://example.com/nls-receiver.php">
					<p class="description">فایل آماده: <code>receiver/nls-receiver.php</code> در پوشه‌ی افزونه (برای سایت‌های PHP/MySQL). برای زبان‌های دیگر: <code>receiver/PROTOCOL.md</code>.</p></td></tr>
				<tr class="nls-gen"><th>کلید امضا (secret)</th><td><input class="regular-text nls-ltr" name="site[secret]" autocomplete="off" placeholder="<?php echo esc_attr( $saved( 'secret' ) ); ?>">
					<p class="description">همین مقدار باید در تنظیمات دریافت‌کننده‌ی سایت مقصد باشد. پیشنهاد: <code><?php echo esc_html( wp_generate_password( 40, false ) ); ?></code></p></td></tr>
				<tr class="nls-gen"><th>توکن (اختیاری)</th><td><input class="regular-text nls-ltr" name="site[token]" autocomplete="off" placeholder="<?php echo esc_attr( $saved( 'token' ) ); ?>">
					<p class="description">اگر API سایت مقصد توکن Bearer می‌خواهد.</p></td></tr>

				<tr><th>فعال</th><td><label><input type="checkbox" name="site[enabled]" value="1" <?php echo $chk( 'enabled' ); ?>> این سایت فعال است</label></td></tr>
				<tr><th>به‌روزرسانی خودکار</th><td>
					<label><input type="checkbox" name="site[auto_sync]" value="1" <?php echo $chk( 'auto_sync' ); ?>> هر وقت محصولِ وصل‌شده اینجا تغییر کرد، در این سایت هم به‌روز شود</label><br>
					<select name="site[update_mode]"><option value="price_stock" <?php selected( $s['update_mode'], 'price_stock' ); ?>>فقط قیمت و موجودی</option><option value="full" <?php selected( $s['update_mode'], 'full' ); ?>>همه‌چیز (نام، توضیحات، دسته، ویژگی‌ها، تصاویر، قیمت، موجودی)</option></select><br>
					<label><input type="checkbox" name="site[auto_create]" value="1" <?php echo $chk( 'auto_create' ); ?>> محصولات جدیدی که اینجا منتشر می‌شوند، خودکار به این سایت هم ارسال شوند</label>
				</td></tr>
				<tr><th>چه چیزی ارسال شود</th><td>
					<label><input type="checkbox" name="site[sync_stock]" value="1" <?php echo $chk( 'sync_stock' ); ?>> موجودی انبار</label><br>
					<label><input type="checkbox" name="site[send_images]" value="1" <?php echo $chk( 'send_images' ); ?>> تصاویر (سایت مقصد آن‌ها را از این سایت دانلود می‌کند)</label>
				</td></tr>
				<tr><th>وضعیت محصول ساخته‌شده در مقصد</th><td><select name="site[create_status]">
					<?php foreach ( array( 'draft' => 'پیش‌نویس (برای بازبینی)', 'publish' => 'منتشرشده', 'pending' => 'در انتظار بررسی', 'private' => 'خصوصی' ) as $k => $l ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['create_status'], $k ); ?>><?php echo esc_html( $l ); ?></option>
					<?php endforeach; ?></select></td></tr>
				<tr><th>قانون قیمت این سایت</th><td>
					قیمت مقصد = ( قیمت این سایت × <input class="small-text nls-ltr" name="site[rules][multiplier]" value="<?php echo esc_attr( $r['multiplier'] ); ?>"> )
					+ <input class="small-text nls-ltr" name="site[rules][percent]" value="<?php echo esc_attr( $r['percent'] ); ?>"> درصد
					+ <input class="small-text nls-ltr" name="site[rules][fixed]" value="<?php echo esc_attr( $r['fixed'] ); ?>"> مبلغ ثابت<br>
					گرد کردن به مضرب <input class="small-text nls-ltr" name="site[rules][round_to]" value="<?php echo esc_attr( $r['round_to'] ); ?>">
					<select name="site[rules][round_mode]"><option value="nearest" <?php selected( $r['round_mode'], 'nearest' ); ?>>نزدیک‌ترین</option><option value="up" <?php selected( $r['round_mode'], 'up' ); ?>>رو به بالا</option><option value="down" <?php selected( $r['round_mode'], 'down' ); ?>>رو به پایین</option></select>
					<p class="description">مثال‌ها: سایت ما تومان و مقصد ریال ← ضریب 10. قیمت مقصد ۵٪ بیشتر ← درصد 5. گرد به هزار تومان ← مضرب 1000. صفر یعنی بدون تغییر.</p>
				</td></tr>
			</table>
			<?php submit_button( 'ذخیره' ); ?>
		</form>
		<script>
		(function(){var t=document.getElementById('nls-type');function u(){var g=t.value==='generic';document.querySelectorAll('.nls-wc').forEach(function(e){e.style.display=g?'none':''});document.querySelectorAll('.nls-gen').forEach(function(e){e.style.display=g?'':'none'});}t.addEventListener('change',u);u();})();
		</script>
		<?php
	}

	public static function handle_save_site() {
		self::guard( 'save_site' );
		$in = wp_unslash( (array) ( $_POST['site'] ?? array() ) );
		$id = NLS_Sites::save( $in );
		self::notice( 'success', 'ذخیره شد. حالا «تست اتصال» را بزنید.' );
		wp_safe_redirect( self::url( array( 'tab' => 'sites' ) ) . '#' . $id );
		exit;
	}

	public static function handle_delete_site() {
		self::guard( 'delete_site' );
		NLS_Sites::delete( sanitize_key( $_GET['site'] ?? '' ) );
		self::notice( 'success', 'سایت حذف شد.' );
		wp_safe_redirect( self::url() );
		exit;
	}

	public static function handle_test_site() {
		self::guard( 'test_site' );
		$site = NLS_Sites::get( sanitize_key( $_GET['site'] ?? '' ) );
		if ( $site ) {
			try {
				self::notice( 'success', $site['name'] . ': ' . NLS_Connector::for_site( $site )->test() );
			} catch ( NLS_Exception $e ) {
				self::notice( 'error', $site['name'] . ': ' . $e->getMessage() );
			}
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	public static function handle_all() {
		self::guard( 'all' );
		$site = NLS_Sites::get( sanitize_key( $_GET['site'] ?? '' ) );
		$mode = sanitize_key( $_GET['mode'] ?? '' );
		if ( $site && in_array( $mode, array( 'full', 'price', 'link' ), true ) ) {
			NLS_Sync::enqueue_all( $site['id'], $mode );
			self::notice( 'success', 'در صف قرار گرفت. پیشرفت را در زبانه‌ی «گزارش» ببینید.' );
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	/* ---------------------------------------------------------------- products tab */

	private static function tab_products() {
		$sites = NLS_Sites::all();
		if ( ! $sites ) {
			echo '<p>اول یک سایت مقصد اضافه کنید.</p>';
			return;
		}
		$s     = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
		$cat   = absint( $_GET['cat'] ?? 0 );
		$paged = max( 1, absint( $_GET['paged'] ?? 1 ) );
		$args  = array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'private', 'draft', 'pending' ),
			'posts_per_page' => 30,
			'paged'          => $paged,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'fields'         => 'ids',
		);
		if ( '' !== $s ) {
			$by_sku = wc_get_product_id_by_sku( $s );
			if ( $by_sku ) {
				$parent          = wp_get_post_parent_id( $by_sku );
				$args['post__in'] = array( $parent ?: $by_sku );
			} else {
				$args['s'] = $s;
			}
		}
		if ( $cat ) {
			$args['tax_query'] = array( array( 'taxonomy' => 'product_cat', 'terms' => $cat ) );
		}
		$q     = new WP_Query( $args );
		$links = NLS_Links::for_products( $q->posts );
		?>
		<form method="get" style="margin:12px 0">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>"><input type="hidden" name="tab" value="products">
			<input type="search" name="s" value="<?php echo esc_attr( $s ); ?>" placeholder="نام یا SKU">
			<?php wp_dropdown_categories( array( 'taxonomy' => 'product_cat', 'name' => 'cat', 'selected' => $cat, 'show_option_all' => 'همه‌ی دسته‌ها', 'hierarchical' => true, 'hide_empty' => false ) ); ?>
			<button class="button">جستجو</button>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="nls_bulk"><?php wp_nonce_field( 'nls_bulk' ); ?>
			<p>
				<select name="mode">
					<option value="full">ارسال کامل (اگر نیست ساخته شود؛ اگر هست به‌روز شود)</option>
					<option value="price">فقط به‌روزرسانی قیمت و موجودی</option>
					<option value="link">فقط وصل‌کردن با SKU (چیزی ارسال نمی‌شود)</option>
					<option value="unlink">قطع اتصال (محصول مقصد دست نمی‌خورد)</option>
				</select>
				به
				<select name="site">
					<option value="__all">همه‌ی سایت‌های فعال</option>
					<?php foreach ( $sites as $site ) : ?>
						<option value="<?php echo esc_attr( $site['id'] ); ?>"><?php echo esc_html( $site['name'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<button class="button button-primary">اجرا برای انتخاب‌شده‌ها</button>
			</p>
			<table class="widefat striped nls-products">
				<thead><tr><td class="check-column"><input type="checkbox" onclick="document.querySelectorAll('.nls-cb').forEach(c=>c.checked=this.checked)"></td><th></th><th>محصول</th><th>SKU</th><th>قیمت</th><th>موجودی</th>
				<?php foreach ( $sites as $site ) : ?><th><?php echo esc_html( $site['name'] ); ?></th><?php endforeach; ?></tr></thead><tbody>
				<?php
				foreach ( $q->posts as $pid ) :
					$p = wc_get_product( $pid );
					if ( ! $p ) {
						continue;
					}
					?>
					<tr>
						<th class="check-column"><input class="nls-cb" type="checkbox" name="ids[]" value="<?php echo (int) $pid; ?>"></th>
						<td><?php echo $p->get_image( array( 36, 36 ) ); // phpcs:ignore ?></td>
						<td><a href="<?php echo esc_url( get_edit_post_link( $pid ) ); ?>"><?php echo esc_html( $p->get_name() ); ?></a>
							<?php echo 'publish' !== $p->get_status() ? ' <span class="nls-badge">' . esc_html( $p->get_status() ) . '</span>' : ''; ?></td>
						<td class="nls-ltr"><?php echo esc_html( $p->get_sku() ); ?></td>
						<td><?php echo wp_kses_post( $p->get_price_html() ); ?></td>
						<td><?php echo esc_html( $p->get_manage_stock() ? (string) $p->get_stock_quantity() : ( 'instock' === $p->get_stock_status() ? 'موجود' : 'ناموجود' ) ); ?></td>
						<?php foreach ( $sites as $site ) : ?>
							<td><?php echo self::badge( $links[ $pid ][ $site['id'] ] ?? null ); // phpcs:ignore ?></td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</form>
		<?php
		echo '<div class="tablenav"><div class="tablenav-pages">' . paginate_links( array( // phpcs:ignore
			'base'    => add_query_arg( 'paged', '%#%' ),
			'format'  => '',
			'current' => $paged,
			'total'   => max( 1, $q->max_num_pages ),
		) ) . '</div></div>';
	}

	private static function badge( $link ) {
		if ( ! $link ) {
			return '<span class="nls-badge" title="وصل نیست">—</span>';
		}
		$labels = array( 'ok' => '✓ وصل', 'warning' => '⚠ هشدار', 'error' => '✗ خطا' );
		$st     = $link['status'] ?: 'ok';
		$title  = trim( ( $link['synced_at'] ? 'آخرین ارسال: ' . $link['synced_at'] . "\n" : '' ) . $link['message'] );
		$html   = sprintf( '<span class="nls-badge nls-%s" title="%s">%s</span>', esc_attr( $st ), esc_attr( $title ), esc_html( $labels[ $st ] ?? $st ) );
		if ( $link['remote_url'] ) {
			$html = sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $link['remote_url'] ), $html );
		}
		return $html;
	}

	public static function handle_bulk() {
		self::guard( 'bulk' );
		$ids  = array_filter( array_map( 'absint', (array) ( $_POST['ids'] ?? array() ) ) );
		$mode = sanitize_key( $_POST['mode'] ?? '' );
		$sid  = sanitize_key( $_POST['site'] ?? '' );
		$sids = '__all' === $sid ? array_keys( NLS_Sites::enabled() ) : array( $sid );
		self::bulk_run( $ids, $sids, $mode );
		self::back();
	}

	private static function bulk_run( array $ids, array $sids, $mode ) {
		if ( ! $ids || ! $sids ) {
			self::notice( 'warning', 'محصول یا سایتی انتخاب نشده.' );
			return;
		}
		if ( 'unlink' === $mode ) {
			foreach ( $ids as $id ) {
				foreach ( $sids as $sid ) {
					NLS_Links::delete( $id, $sid );
				}
			}
			self::notice( 'success', 'اتصال ' . count( $ids ) . ' محصول قطع شد.' );
			return;
		}
		if ( ! in_array( $mode, array( 'full', 'price', 'link' ), true ) ) {
			return;
		}
		// A few products: run now and show the result. More: background queue.
		if ( count( $ids ) * count( $sids ) <= 3 ) {
			foreach ( $ids as $id ) {
				foreach ( $sids as $sid ) {
					$r    = NLS_Sync::push( $id, $sid, $mode );
					$site = NLS_Sites::get( $sid );
					self::notice( $r['ok'] ? 'success' : ( $r['skipped'] ? 'warning' : 'error' ), get_the_title( $id ) . ' → ' . ( $site ? $site['name'] : $sid ) . ': ' . $r['message'] );
				}
			}
			return;
		}
		$n = 0;
		foreach ( $ids as $id ) {
			foreach ( $sids as $sid ) {
				$n += NLS_Sync::enqueue( $id, $sid, $mode, 2 ) ? 1 : 0;
			}
		}
		self::notice( 'success', $n . ' کار در صف قرار گرفت. نتیجه در «گزارش» و ستون وضعیت دیده می‌شود.' );
	}

	/* ---------------------------------------------------------------- log + settings */

	private static function tab_log() {
		$level = sanitize_key( $_GET['level'] ?? '' );
		$sites = NLS_Sites::all();
		$rows  = NLS_Log::latest( 300, $level );
		echo '<p><a href="' . esc_url( self::url( array( 'tab' => 'log' ) ) ) . '">همه</a> | <a href="' . esc_url( self::url( array( 'tab' => 'log', 'level' => 'error' ) ) ) . '">فقط خطاها</a> | <a href="' . esc_url( self::url( array( 'tab' => 'log', 'level' => 'warning' ) ) ) . '">فقط هشدارها</a>';
		echo ' &nbsp; <a class="button" href="' . esc_url( self::action_url( 'clear_log' ) ) . '" onclick="return confirm(\'گزارش پاک شود؟\')">پاک کردن گزارش</a></p>';
		echo '<table class="widefat striped"><thead><tr><th>زمان</th><th>نوع</th><th>سایت</th><th>محصول</th><th>پیام</th></tr></thead><tbody>';
		foreach ( $rows as $r ) {
			$cls = 'error' === $r['level'] ? 'nls-error' : ( 'warning' === $r['level'] ? 'nls-warning' : 'nls-ok' );
			echo '<tr><td class="nls-ltr">' . esc_html( $r['created_at'] ) . '</td><td><span class="nls-badge ' . esc_attr( $cls ) . '">' . esc_html( $r['level'] ) . '</span></td>';
			echo '<td>' . esc_html( $sites[ $r['site_id'] ]['name'] ?? $r['site_id'] ) . '</td>';
			echo '<td>' . ( $r['product_id'] ? '<a href="' . esc_url( get_edit_post_link( $r['product_id'] ) ?: '#' ) . '">#' . (int) $r['product_id'] . '</a>' : '' ) . '</td>';
			echo '<td>' . esc_html( $r['message'] ) . '</td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="5">خالی است.</td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function handle_clear_log() {
		self::guard( 'clear_log' );
		NLS_Log::clear();
		wp_safe_redirect( self::url( array( 'tab' => 'log' ) ) );
		exit;
	}

	private static function tab_settings() {
		$s    = NLS_Sync::settings();
		$feed = rest_url( 'nls/v1/products' );
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="nls_save_settings"><?php wp_nonce_field( 'nls_save_settings' ); ?>
			<table class="form-table">
				<tr><th>کلید اصلی همگام‌سازی خودکار</th><td><label><input type="checkbox" name="auto_sync" value="1" <?php checked( ! empty( $s['auto_sync'] ) ); ?>> تغییرات محصولات خودکار به سایت‌ها فرستاده شود</label>
					<p class="description">اگر خاموش باشد فقط ارسال دستی کار می‌کند (برای وقتی که مثلاً قیمت‌ها را گروهی ویرایش می‌کنید و می‌خواهید بعداً یک‌جا بفرستید).</p></td></tr>
				<tr><th>نگه‌داری گزارش</th><td><input class="small-text" name="log_days" value="<?php echo (int) $s['log_days']; ?>"> روز</td></tr>
				<tr><th>فید محصولات این سایت</th><td>
					<code><?php echo esc_html( $feed ); ?></code><br>
					کلید: <code><?php echo esc_html( $s['feed_key'] ); ?></code>
					<label><input type="checkbox" name="regen_key" value="1"> ساختن کلید جدید</label>
					<p class="description">برای سایت‌هایی که خودشان می‌خواهند فهرست کالاها و قیمت‌ها را بخوانند (حالت pull). کلید را در هدر <code>X-NLS-Key</code> یا پارامتر <code>?key=</code> بفرستند. پارامترها: <code>page</code>، <code>per_page</code> (تا ۱۰۰)، <code>modified_after</code>، و <code>site=&lt;شناسه‌ی سایت&gt;</code> برای اعمال قانون قیمت آن سایت.</p>
				</td></tr>
			</table>
			<?php submit_button( 'ذخیره' ); ?>
		</form>
		<?php
	}

	public static function handle_save_settings() {
		self::guard( 'save_settings' );
		$s              = NLS_Sync::settings();
		$s['auto_sync'] = empty( $_POST['auto_sync'] ) ? 0 : 1;
		$s['log_days']  = max( 1, absint( $_POST['log_days'] ?? 30 ) );
		if ( ! empty( $_POST['regen_key'] ) || '' === $s['feed_key'] ) {
			$s['feed_key'] = wp_generate_password( 32, false );
		}
		update_option( 'nls_settings', $s, false );
		self::notice( 'success', 'ذخیره شد.' );
		wp_safe_redirect( self::url( array( 'tab' => 'settings' ) ) );
		exit;
	}

	private static function tab_help() {
		?>
		<div style="max-width:900px;line-height:2">
		<h2>روش کار</h2>
		<ol>
			<li><strong>سایت مقصد را اضافه کنید.</strong> اگر ووکامرس است: در پنل همان سایت یک کلید REST API با دسترسی خواندن/نوشتن بسازید و اینجا وارد کنید. اگر کدنویسی‌شده است: فایل <code>receiver/nls-receiver.php</code> را (با تنظیم جدول و ستون‌ها) روی آن سایت بگذارید، یا برنامه‌نویسش طبق <code>receiver/PROTOCOL.md</code> یک آدرس دریافت بسازد.</li>
			<li><strong>تست اتصال</strong> را بزنید.</li>
			<li><strong>محصولاتی که از قبل در مقصد هستند</strong> را با دکمه‌ی «وصل‌کردن با SKU» وصل کنید (چیزی در مقصد عوض نمی‌شود). شرط: SKU (شناسه‌ی محصول) در هر دو سایت یکی باشد.</li>
			<li><strong>محصولات جدید</strong> را از زبانه‌ی «محصولات»، از فهرست محصولات ووکامرس (کارهای دسته‌جمعی) یا از جعبه‌ی کنار صفحه‌ی ویرایش محصول بفرستید.</li>
			<li>از این به بعد هر تغییر قیمت یا موجودی محصولِ وصل‌شده خودکار (چند ثانیه بعد، در پس‌زمینه) به مقصد می‌رود؛ طبق قانون قیمتِ همان سایت.</li>
		</ol>
		<h2>نکته‌ها</h2>
		<ul>
			<li>صف پس‌زمینه با WP-Cron اجرا می‌شود؛ اگر سایت بازدید کمی دارد یا WP-Cron خاموش است، یک کران‌جاب واقعی روی هاست برای <code>wp-cron.php</code> بگذارید.</li>
			<li>هر بار فقط وقتی چیزی واقعاً تغییر کرده ارسال می‌شود.</li>
			<li>با WP-CLI: <code>wp nls sites</code>، <code>wp nls test &lt;site&gt;</code>، <code>wp nls push all --site=&lt;site&gt; --mode=price</code></li>
		</ul>
		</div>
		<?php
	}

	/* ================================================================ products list + edit screen */

	public static function column( $cols ) {
		if ( ! NLS_Sites::all() ) {
			return $cols;
		}
		$cols['nls'] = 'سایت‌ها';
		return $cols;
	}

	public static function column_content( $col, $pid ) {
		if ( 'nls' !== $col ) {
			return;
		}
		static $cache = null;
		if ( null === $cache ) {
			global $wp_query;
			$cache = NLS_Links::for_products( wp_list_pluck( (array) $wp_query->posts, 'ID' ) );
		}
		foreach ( NLS_Sites::all() as $site ) {
			$link = $cache[ $pid ][ $site['id'] ] ?? null;
			echo '<div title="' . esc_attr( $site['name'] ) . '">' . esc_html( mb_substr( $site['name'], 0, 12 ) ) . ': ' . self::badge( $link ) . '</div>'; // phpcs:ignore
		}
	}

	public static function bulk_actions( $actions ) {
		foreach ( NLS_Sites::enabled() as $site ) {
			$actions[ 'nls_full__' . $site['id'] ]  = 'ارسال کامل به ' . $site['name'];
			$actions[ 'nls_price__' . $site['id'] ] = 'به‌روزرسانی قیمت در ' . $site['name'];
		}
		return $actions;
	}

	public static function handle_list_bulk( $redirect, $action, $ids ) {
		if ( ! preg_match( '/^nls_(full|price)__([a-z0-9_]+)$/', $action, $m ) || ! current_user_can( self::CAP ) ) {
			return $redirect;
		}
		self::bulk_run( array_map( 'absint', $ids ), array( $m[2] ), $m[1] );
		return $redirect;
	}

	public static function metabox( $post ) {
		$sites = NLS_Sites::all();
		echo '<div class="nls-box">';
		if ( ! $sites ) {
			echo '<p>هیچ سایت مقصدی تعریف نشده. <a href="' . esc_url( self::url() ) . '">افزودن</a></p></div>';
			return;
		}
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>بعد از ذخیره‌ی محصول قابل ارسال است.</p></div>';
			return;
		}
		$links = NLS_Links::for_product( $post->ID );
		foreach ( $sites as $site ) {
			$link = $links[ $site['id'] ] ?? null;
			echo '<div class="nls-site"><p><strong>' . esc_html( $site['name'] ) . '</strong> ' . self::badge( $link ) . '</p>'; // phpcs:ignore
			if ( $link && $link['synced_at'] ) {
				echo '<p class="description">آخرین ارسال: ' . esc_html( $link['synced_at'] ) . '</p>';
			}
			if ( $link && $link['message'] ) {
				echo '<p class="description">' . esc_html( $link['message'] ) . '</p>';
			}
			if ( $site['enabled'] ) {
				printf( '<a class="button button-small" href="%s">%s</a> ', esc_url( self::action_url( 'push_now', array( 'product' => $post->ID, 'site' => $site['id'], 'mode' => 'full' ) ) ), $link ? 'ارسال کامل' : 'ارسال به این سایت' );
				if ( $link ) {
					printf( '<a class="button button-small" href="%s">فقط قیمت</a> ', esc_url( self::action_url( 'push_now', array( 'product' => $post->ID, 'site' => $site['id'], 'mode' => 'price' ) ) ) );
					printf( '<a class="button-link-delete" style="font-size:12px" href="%s" onclick="return confirm(\'اتصال قطع شود؟ محصول در سایت مقصد باقی می‌ماند.\')">قطع اتصال</a>', esc_url( self::action_url( 'unlink', array( 'product' => $post->ID, 'site' => $site['id'] ) ) ) );
				}
			} else {
				echo '<p class="description">غیرفعال</p>';
			}
			echo '</div>';
		}
		echo '<p class="description">اول محصول را ذخیره کنید، بعد ارسال بزنید.</p></div>';
	}

	public static function handle_push_now() {
		self::guard( 'push_now' );
		$pid  = absint( $_GET['product'] ?? 0 );
		$sid  = sanitize_key( $_GET['site'] ?? '' );
		$mode = sanitize_key( $_GET['mode'] ?? 'full' );
		$r    = NLS_Sync::push( $pid, $sid, $mode );
		$site = NLS_Sites::get( $sid );
		self::notice( $r['ok'] ? 'success' : ( $r['skipped'] ? 'warning' : 'error' ), ( $site ? $site['name'] : '' ) . ': ' . $r['message'] );
		self::back();
	}

	public static function handle_unlink() {
		self::guard( 'unlink' );
		NLS_Links::delete( absint( $_GET['product'] ?? 0 ), sanitize_key( $_GET['site'] ?? '' ) );
		self::notice( 'success', 'اتصال قطع شد.' );
		self::back();
	}
}
