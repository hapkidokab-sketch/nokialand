/**
 * تتیس شیت سینک — اسکریپت گوگل شیت (نسخه ۲: ستون‌های ۱۲ ماهه / ۲۴ ماهه)
 * آژانس دیجیتال مارکتینگ تتیس | tetisagency.ir
 *
 * این کد را در گوگل شیت از منوی «افزونه‌ها > Apps Script» جایگزین کد قبلی کنید.
 * آدرس سایت و کلید از صفحه تنظیمات افزونه در وردپرس پر شده‌اند.
 *
 * هر کالا یک ردیف است. گوشی‌ها دو تنوع «گارانتی ۱۲ ماهه» و «گارانتی ۲۴ ماهه» دارند؛
 * کالاهای بدون گارانتی (لوازم جانبی) فقط ستون‌های ۱۲ ماهه را دارند.
 * خانه خالی یعنی «قیمت سایت دست نخورد».
 */

var TSS = {
  SITE: '{{SITE}}',
  KEY: '{{KEY}}',
  SHEET: 'قیمت محصولات',
  BATCH: 40,
  PARTNER: 'همکار'          // ستون قیمت همکار از نقشی ساخته می‌شود که عنوانش این کلمه را دارد
};

var STOCK_MAP = { 'موجود': 'instock', 'ناموجود': 'outofstock', 'پیش‌خرید': 'onbackorder' };
var STOCK_REV = { instock: 'موجود', outofstock: 'ناموجود', onbackorder: 'پیش‌خرید' };
var RE12 = /(۱۲|12)\s*ماهه/;
var RE24 = /(۲۴|24)\s*ماهه/;

// ستون‌ها (۱-مبنا)
var C = { ID12: 1, ID24: 2, NAME: 3, REG12: 4, REG24: 5, PAR12: 6, PAR24: 7, STOCK: 8, STATUS: 9, TIME: 10 };
var HEADERS = ['شناسه ۱۲', 'شناسه ۲۴', 'نام کالا', 'قیمت کالا ۱۲ ماهه', 'قیمت کالا ۲۴ ماهه',
  'قیمت همکار ۱۲ ماهه', 'قیمت همکار ۲۴ ماهه', 'موجودی', 'وضعیت', 'آخرین ارسال'];

/* ───────────── منو ───────────── */

function onOpen() {
  SpreadsheetApp.getUi()
    .createMenu('🔱 همگام‌سازی سایت')
    .addItem('۱) دریافت محصولات از سایت (ساخت / به‌روزرسانی شیت)', 'tssPull')
    .addItem('۲) فعال‌سازی ارسال خودکار قیمت‌ها', 'tssInstall')
    .addSeparator()
    .addItem('ارسال ردیف‌های انتخاب‌شده به سایت', 'tssPushSelection')
    .addItem('ارسال همه قیمت‌ها به سایت', 'tssPushAll')
    .addSeparator()
    .addItem('تست اتصال به سایت', 'tssPing')
    .addItem('راهنما', 'tssHelp')
    .addToUi();
}

/* ───────────── ارتباط با سایت ───────────── */

function tssCall_(path, body) {
  body = body || {};
  body.key = TSS.KEY;
  var res = UrlFetchApp.fetch(TSS.SITE.replace(/\/$/, '') + '/wp-json/tetis-sheet/v1/' + path, {
    method: 'post',
    contentType: 'application/json',
    headers: { 'X-Tetis-Key': TSS.KEY },
    payload: JSON.stringify(body),
    muteHttpExceptions: true,
    followRedirects: true
  });
  var code = res.getResponseCode();
  var text = res.getContentText();
  var json;
  try { json = JSON.parse(text); } catch (e) {
    throw new Error('پاسخ نامعتبر از سایت (کد ' + code + '). احتمالاً فایروال یا هاست جلوی درخواست را گرفته است.');
  }
  if (code >= 400) throw new Error((json && json.message) || ('خطای ' + code));
  return json;
}

function tssPing() {
  var ui = SpreadsheetApp.getUi();
  try {
    var r = tssCall_('ping');
    ui.alert('✅ اتصال برقرار است\nسایت: ' + r.site + '\nنسخه افزونه: ' + r.version);
  } catch (e) {
    ui.alert('❌ اتصال برقرار نشد\n' + e.message);
  }
}

function tssPartnerRole_(roles) {
  var ids = Object.keys(roles || {});
  for (var i = 0; i < ids.length; i++) {
    if (String(roles[ids[i]]).indexOf(TSS.PARTNER) > -1) return ids[i];
  }
  return ids.length ? ids[0] : '';
}

/* ───────────── دریافت از سایت ───────────── */

function tssPull() {
  var ss = SpreadsheetApp.getActive();
  var ui = SpreadsheetApp.getUi();
  var data;
  try { data = tssCall_('products'); } catch (e) { ui.alert('❌ ' + e.message); return; }

  var partner = tssPartnerRole_(data.roles);
  PropertiesService.getDocumentProperties().setProperty('TSS_V2', JSON.stringify({ partner: partner }));

  // گروه‌بندی تنوع‌ها: هر محصول یک ردیف (اگر تنوع‌هایش ۱۲/۲۴ ماهه باشند)
  var groups = {}, order = [];
  data.rows.forEach(function (r) {
    var key = r.parent_id || ('s' + r.id);
    if (!groups[key]) { groups[key] = []; order.push(key); }
    groups[key].push(r);
  });

  var items = [];
  order.forEach(function (key) {
    var g = groups[key];
    var w12 = null, w24 = null, other = [];
    g.forEach(function (r) {
      var lab = r.variation || '';
      if (RE24.test(lab) && !w24) w24 = r;
      else if (RE12.test(lab) && !w12) w12 = r;
      else other.push(r);
    });
    if (w12 || w24) {
      items.push({ name: (w12 || w24).name, status: (w12 || w24).status, a: w12, b: w24 });
    }
    other.forEach(function (r) {
      var lab = r.variation ? ' — ' + r.variation : '';
      items.push({ name: r.name + lab, status: r.status, a: r, b: null });
    });
  });

  var sh = ss.getSheetByName(TSS.SHEET) || ss.insertSheet(TSS.SHEET, 0);
  sh.setRightToLeft(true);
  if (sh.getLastRow() > 1) {
    var ok = ui.alert('به‌روزرسانی شیت',
      'شیت با فهرست فعلی محصولات سایت از نو ساخته می‌شود و ستون‌های قیمت خالی می‌شوند ' +
      '(قیمت فعلی سایت روی هر خانه به‌صورت یادداشت دیده می‌شود). ادامه می‌دهید؟',
      ui.ButtonSet.YES_NO);
    if (ok !== ui.Button.YES) return;
  }

  if (sh.getFilter()) sh.getFilter().remove();
  sh.showColumns(1, sh.getMaxColumns());
  sh.clear();
  sh.clearNotes();
  sh.getRange(1, 1, sh.getMaxRows(), sh.getMaxColumns()).clearDataValidations();
  sh.getProtections(SpreadsheetApp.ProtectionType.RANGE).forEach(function (p) { if (p.getDescription() === 'tss') p.remove(); });

  var n = HEADERS.length;
  if (sh.getMaxColumns() < n) sh.insertColumnsAfter(sh.getMaxColumns(), n - sh.getMaxColumns());

  var values = [], notes = [];
  items.forEach(function (it) {
    var st = (it.a || it.b).stock;
    var nm = it.name + (it.status !== 'publish' ? '  (' + tssStatus_(it.status) + ')' : '');
    values.push([it.a ? it.a.id : '', it.b ? it.b.id : '', nm, '', '', '', '', STOCK_REV[st] || 'موجود', '', '']);
    notes.push(['', '', '',
      tssNote_(it.a, 'regular'), tssNote_(it.b, 'regular'),
      tssNote_(it.a, partner), tssNote_(it.b, partner), '', '', '']);
  });

  sh.getRange(1, 1, 1, n).setValues([HEADERS])
    .setFontWeight('bold').setFontColor('#ffffff').setBackground('#0b2545')
    .setHorizontalAlignment('center').setVerticalAlignment('middle').setWrap(true);
  sh.setRowHeight(1, 42);

  if (values.length) {
    var rng = sh.getRange(2, 1, values.length, n);
    var fm = values.map(function () { return ['0', '0', '@', '#,##0', '#,##0', '#,##0', '#,##0', '@', '@', '@']; });
    rng.setNumberFormats(fm).setValues(values).setNotes(notes)
      .setVerticalAlignment('middle').setFontFamily('Vazirmatn');
    var bgs = values.map(function (v, i) { var c = i % 2 ? '#f1f5fb' : '#ffffff'; return [c, c, c, c, c, c, c, c, c, c]; });
    rng.setBackgrounds(bgs);
    sh.getRange(2, C.REG12, values.length, 2).setBackground('#fff8e1');
    sh.getRange(2, C.PAR12, values.length, 2).setBackground('#e8f5e9');
    // خانه‌های ۲۴ ماهه برای کالای بدون تنوع ۲۴ خاکستری
    values.forEach(function (v, i) {
      if (!v[C.ID24 - 1]) sh.getRange(i + 2, C.REG24).setBackground('#e0e0e0').setNote('این کالا گارانتی ۲۴ ماهه ندارد.');
      if (!v[C.ID24 - 1]) sh.getRange(i + 2, C.PAR24).setBackground('#e0e0e0').setNote('این کالا گارانتی ۲۴ ماهه ندارد.');
    });
    sh.getRange(2, C.REG12, values.length, 5).setHorizontalAlignment('center');
    sh.getRange(2, C.STATUS, values.length, 2).setHorizontalAlignment('center');

    var dv = SpreadsheetApp.newDataValidation().requireValueInList(Object.keys(STOCK_MAP), true).setAllowInvalid(false).build();
    sh.getRange(2, C.STOCK, values.length, 1).setDataValidation(dv);

    [[C.ID12, 3], [C.STATUS, 2]].forEach(function (p) {
      sh.getRange(1, p[0], values.length + 1, p[1]).protect().setDescription('tss').setWarningOnly(true);
    });
    sh.getRange(1, C.REG12, 1, 5).protect().setDescription('tss').setWarningOnly(true);
  }

  sh.getRange(1, C.REG12).setNote('قیمت مشتری با گارانتی ۱۲ ماهه، به تومان. فقط عدد. خالی = قیمت سایت تغییر نمی‌کند.');
  sh.getRange(1, C.REG24).setNote('قیمت مشتری با گارانتی ۲۴ ماهه، به تومان. خاکستری = این کالا ۲۴ ماهه ندارد.');
  sh.getRange(1, C.PAR12).setNote('قیمت همکار ۱۲ ماهه:\n6500000 = قیمت ثابت\n5% = پنج درصد کمتر از قیمت مشتری\n-200000 = دویست هزار تومان کمتر\nخالی = تغییر نمی‌کند');
  sh.getRange(1, C.PAR24).setNote('قیمت همکار ۲۴ ماهه؛ مثل ستون همکار ۱۲ ماهه.');

  sh.setFrozenRows(1);
  sh.setFrozenColumns(C.NAME);
  sh.hideColumns(C.ID12, 2);
  sh.setColumnWidth(C.NAME, 300);
  for (var c = C.REG12; c <= C.PAR24; c++) sh.setColumnWidth(c, 140);
  sh.setColumnWidth(C.STOCK, 95);
  sh.setColumnWidth(C.STATUS, 190);
  sh.setColumnWidth(C.TIME, 140);
  if (sh.getMaxColumns() > n) sh.deleteColumns(n + 1, sh.getMaxColumns() - n);
  if (values.length) sh.getRange(1, 1, values.length + 1, n).createFilter();

  PropertiesService.getDocumentProperties().deleteProperty('TSS_LAYOUT');
  ss.toast(values.length + ' کالا از سایت دریافت شد.', 'تتیس شیت سینک', 6);
}

function tssNote_(r, field) {
  if (!r || !field) return '';
  var v = field === 'regular' ? r.regular : (r.roles ? r.roles[field] : '');
  if (v === '' || v === null || v === undefined) return 'قیمت فعلی سایت: —';
  var s = /^\d+(\.\d+)?$/.test(String(v)) ? Number(v).toLocaleString('en-US') : String(v);
  return 'قیمت فعلی سایت: ' + s;
}

function tssStatus_(s) {
  return { draft: 'پیش‌نویس', 'private': 'خصوصی', pending: 'در انتظار' }[s] || s;
}

/** مقدار خانه همکار → متن برای سایت */
function tssCellToRole_(v, fmt) {
  if (v === '' || v === null) return '';
  if (typeof v === 'number') {
    if (fmt && fmt.indexOf('%') > -1) return (Math.round(v * 100 * 10000) / 10000) + '%';
    return String(v);
  }
  return String(v).trim();
}

function tssCellToPrice_(v) {
  if (v === '' || v === null) return '';
  return typeof v === 'number' ? String(v) : String(v).trim();
}

/* ───────────── ارسال به سایت ───────────── */

function tssInstall() {
  var ss = SpreadsheetApp.getActive();
  ScriptApp.getProjectTriggers().forEach(function (t) {
    if (t.getHandlerFunction() === 'tssOnEdit') ScriptApp.deleteTrigger(t);
  });
  ScriptApp.newTrigger('tssOnEdit').forSpreadsheet(ss).onEdit().create();
  SpreadsheetApp.getUi().alert('✅ ارسال خودکار فعال شد.\nاز این به بعد هر قیمتی که در شیت تغییر کند، همان لحظه روی سایت اعمال می‌شود.');
}

function tssReady_(sh) {
  var p = PropertiesService.getDocumentProperties().getProperty('TSS_V2');
  if (!p || !sh || sh.getName() !== TSS.SHEET) return null;
  return JSON.parse(p);
}

function tssOnEdit(e) {
  if (!e || !e.range) return;
  var sh = e.range.getSheet();
  var cfg = tssReady_(sh);
  if (!cfg) return;
  var r1 = Math.max(2, e.range.getRow()), r2 = e.range.getLastRow();
  if (r2 < 2) return;
  var c1 = e.range.getColumn(), c2 = e.range.getLastColumn();
  if (c2 < C.REG12 || c1 > C.STOCK) return;
  tssPushRows_(sh, cfg, r1, r2 - r1 + 1, false);
}

function tssPushSelection() {
  var sh = SpreadsheetApp.getActiveSheet();
  var cfg = tssReady_(sh);
  if (!cfg) { SpreadsheetApp.getUi().alert('ابتدا «دریافت محصولات از سایت» را اجرا کنید و روی شیت «' + TSS.SHEET + '» باشید.'); return; }
  sh.getActiveRangeList().getRanges().forEach(function (r) {
    var a = Math.max(2, r.getRow()), b = r.getLastRow();
    if (b >= a) tssPushRows_(sh, cfg, a, b - a + 1, true);
  });
}

function tssPushAll() {
  var sh = SpreadsheetApp.getActive().getSheetByName(TSS.SHEET);
  var cfg = tssReady_(sh);
  if (!cfg) { SpreadsheetApp.getUi().alert('ابتدا «دریافت محصولات از سایت» را اجرا کنید.'); return; }
  var n = sh.getLastRow() - 1;
  if (n < 1) return;
  for (var s = 2; s <= n + 1; s += TSS.BATCH) {
    tssPushRows_(sh, cfg, s, Math.min(TSS.BATCH, n + 2 - s), true);
  }
  SpreadsheetApp.getActive().toast('ارسال همه ردیف‌ها تمام شد.', 'تتیس شیت سینک', 6);
}

/** یک تنوع برای سایت: فقط خانه‌های پر فرستاده می‌شوند */
function tssVariantRow_(id, reg, par, parFmt, stock, partner) {
  if (!id) return null;
  var row = { id: Number(id) };
  var r = tssCellToPrice_(reg);
  if (r !== '') row.regular = r;
  var p = tssCellToRole_(par, parFmt);
  if (p !== '' && partner) { row.roles = {}; row.roles[partner] = p; }
  if (stock) row.stock = stock;
  return (row.regular !== undefined || row.roles || row.stock) ? row : null;
}

function tssPushRows_(sh, cfg, start, count, toast) {
  var lock = LockService.getDocumentLock();
  if (!lock.tryLock(30000)) { sh.getRange(start, C.STATUS).setValue('⚠️ مشغول؛ دوباره ارسال کنید'); return; }
  try {
    var rng = sh.getRange(start, 1, count, C.TIME);
    var vals = rng.getValues();
    var fmts = rng.getNumberFormats();
    var rows = [], map = {};
    vals.forEach(function (v, i) {
      var stock = STOCK_MAP[v[C.STOCK - 1]] || '';
      var a = tssVariantRow_(v[C.ID12 - 1], v[C.REG12 - 1], v[C.PAR12 - 1], fmts[i][C.PAR12 - 1], stock, cfg.partner);
      var b = tssVariantRow_(v[C.ID24 - 1], v[C.REG24 - 1], v[C.PAR24 - 1], fmts[i][C.PAR24 - 1], stock, cfg.partner);
      [a, b].forEach(function (x, k) {
        if (!x) return;
        rows.push(x);
        map[x.id] = { row: start + i, k: k };
      });
    });
    if (!rows.length) return;

    var rowsTouched = {};
    Object.keys(map).forEach(function (id) { rowsTouched[map[id].row] = true; });
    Object.keys(rowsTouched).forEach(function (r) {
      sh.getRange(Number(r), C.STATUS).setValue('⏳ در حال ارسال...').setFontColor('#8a6d00');
    });
    SpreadsheetApp.flush();

    var res;
    try {
      res = tssCall_('update', { rows: rows, user: Session.getActiveUser().getEmail() || '' });
    } catch (err) {
      Object.keys(rowsTouched).forEach(function (r) {
        sh.getRange(Number(r), C.STATUS).setValue('❌ ' + err.message).setFontColor('#c62828');
      });
      return;
    }

    var now = Utilities.formatDate(new Date(), 'Asia/Tehran', 'yyyy/MM/dd HH:mm');
    try { now = new Date().toLocaleString('fa-IR-u-ca-persian', { timeZone: 'Asia/Tehran', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' }); } catch (e) {}

    var out = {};
    (res.results || []).forEach(function (r) {
      var m = map[r.id];
      if (!m) return;
      var o = out[m.row] || (out[m.row] = { ok: true, msg: [] });
      var tag = m.k ? '۲۴ ماهه' : (sh.getRange(m.row, C.ID24).getValue() ? '۱۲ ماهه' : '');
      if (r.ok) {
        if (r.changed && r.changed.length) o.msg.push((tag ? tag + ': ' : '') + r.changed.join('، '));
      } else {
        o.ok = false;
        o.msg.push((tag ? tag + ': ' : '') + r.error);
      }
    });
    Object.keys(out).forEach(function (row) {
      var o = out[row];
      var txt = o.ok ? (o.msg.length ? '✅ ' + o.msg.join(' | ') : '✅ بدون تغییر') : '❌ ' + o.msg.join(' | ');
      sh.getRange(Number(row), C.STATUS, 1, 2).setValues([[txt, now]]).setFontColor(o.ok ? '#2e7d32' : '#c62828');
    });
    if (toast) SpreadsheetApp.getActive().toast(res.updated + ' تنوع اعمال شد' + (res.failed ? '، ' + res.failed + ' خطا' : ''), 'تتیس شیت سینک', 5);
  } finally {
    lock.releaseLock();
  }
}

function tssHelp() {
  SpreadsheetApp.getUi().alert('راهنمای قیمت‌گذاری',
    '• هر کالا یک ردیف است. فقط ستون‌های زرد (قیمت کالا) و سبز (قیمت همکار) و «موجودی» را تغییر دهید.\n' +
    '• با هر تغییر، قیمت همان لحظه روی سایت اعمال و نتیجه در ستون «وضعیت» نوشته می‌شود.\n' +
    '• خانه خالی = قیمت سایت تغییر نمی‌کند. قیمت فعلی سایت روی هر خانه به‌صورت یادداشت هست.\n' +
    '• خانه خاکستری = این کالا گارانتی ۲۴ ماهه ندارد.\n\n' +
    'ستون‌های همکار:\n' +
    '  6500000  → قیمت ثابت\n' +
    '  5%  → پنج درصد کمتر از قیمت مشتری\n' +
    '  -200000  → دویست هزار تومان کمتر از قیمت مشتری\n\n' +
    'برای اضافه شدن محصولات جدید سایت، منوی «دریافت محصولات از سایت» را بزنید.',
    SpreadsheetApp.getUi().ButtonSet.OK);
}
