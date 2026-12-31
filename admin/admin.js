(function () {
'use strict';

var QX = {};

var csrfMeta = document.querySelector('meta[name="qx-csrf"]');
QX.csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';

var epMeta = document.querySelector('meta[name="qx-endpoint"]');
QX.endpoint = epMeta ? epMeta.getAttribute('content') : 'index.php';

/* 提示条 */
QX.toast = function (msg, type) {
var el = document.getElementById('qx-toast');
if (!el) {
el = document.createElement('div');
el.id = 'qx-toast';
document.body.appendChild(el);
}
el.className = 'toast' + (type === 'error' ? ' toast-error' : '');
el.textContent = msg;
el.classList.add('show');
clearTimeout(el._t);
el._t = setTimeout(function () { el.classList.remove('show'); }, 2200);
};

/* 侧栏 */
QX.side = function () {
var s = document.getElementById('qx-sidebar');
if (s) s.classList.toggle('open');
};

/* 弹窗 */
QX.modal = function (open, id) {
var ov = document.getElementById(id || 'qx-modal');
if (!ov) return;
ov.classList.toggle('show', !!open);
};

/* 可重复行 */
// tr 须克隆 content
QX.addTr = function (btn) {
var list = document.getElementById(btn.getAttribute('data-target'));
var tpl = document.getElementById(btn.getAttribute('data-tpl'));
if (!list || !tpl || !tpl.content) return;
var row = tpl.content.firstElementChild;
if (!row) return;
list.appendChild(row.cloneNode(true));
};

/* 别名重新生成 */
QX.regenSlug = function (btn) {
var form = btn.closest('form');
if (!form) return;
var t = form.querySelector('[name="title"]');
var slug = form.querySelector('[name="slug"]');
var orig = form.querySelector('[name="slug_orig"]');
if (!t || !slug) return;
var q = 'm=slug-suggest&type=post&title=' + encodeURIComponent(t.value)
+ '&orig=' + encodeURIComponent(orig ? orig.value : '');
fetch(QX.endpoint + '?' + q, { credentials: 'same-origin' })
.then(function (r) { return r.json(); })
.then(function (d) {
if (d && d.slug) { slug.value = d.slug; QX.toast('已生成：' + d.slug); }
else { QX.toast('标题不能为空，请填写后重试', 'error'); }
})
.catch(function () { QX.toast('别名生成失败，请重试', 'error'); });
};

/* 图片选择 */
var pick = { input: null, img: null };

QX.openPicker = function (btn) {
var wrap = btn.closest('.form-item') || document;
pick.input = wrap.querySelector('input[data-img]') || document.getElementById(btn.getAttribute('data-for') || '');
pick.img = wrap.querySelector('img[data-preview]') || null;
var dir = btn.getAttribute('data-dir') || '';
var ov = document.getElementById('qx-pick');
if (!ov || !pick.input) return;
ov.classList.add('show');
var sel = document.getElementById('qx-pick-dir');
if (sel) sel.value = dir;
QX.loadPick(dir);
};

QX.loadPick = function (dir) {
var grid = document.getElementById('qx-pick-grid');
if (!grid) return;
grid.innerHTML = '<div class="muted small">加载中</div>';
var url = QX.endpoint + '?m=imglist&dir=' + encodeURIComponent(dir || '');
fetch(url, { credentials: 'same-origin' })
.then(function (r) { return r.json(); })
.then(function (d) {
grid.innerHTML = '';
var list = (d && d.items) || [];
if (!list.length) {
grid.innerHTML = '<div class="muted small">该目录还没有图片</div>';
return;
}
list.forEach(function (p) {
var cell = document.createElement('div');
cell.className = 'pick-cell';
cell.setAttribute('data-path', p);
var im = document.createElement('img');
im.src = p;
im.loading = 'lazy';
im.alt = '';
var sp = document.createElement('span');
sp.textContent = p.replace(/^\/img\//, '');
cell.appendChild(im);
cell.appendChild(sp);
grid.appendChild(cell);
});
})
.catch(function () { QX.pickFail(grid, dir); });
};

QX.pickFail = function (grid, dir) {
grid.innerHTML = '';
var sp = document.createElement('span');
sp.className = 'muted small';
sp.textContent = '加载失败，请重试 ';
var b = document.createElement('button');
b.type = 'button';
b.className = 'link-btn';
b.textContent = '重试加载';
b.addEventListener('click', function () { QX.loadPick(dir); });
sp.appendChild(b);
grid.appendChild(sp);
};

QX.pickChoose = function (cell) {
var p = cell.getAttribute('data-path');
if (pick.input) {
pick.input.value = p;
if (pick.img) pick.img.src = p;
}
var cells = document.querySelectorAll('#qx-pick-grid .pick-cell');
for (var i = 0; i < cells.length; i++) cells[i].classList.remove('is-active');
cell.classList.add('is-active');
QX.toast('已选择：' + p);
setTimeout(function () { QX.modal(false, 'qx-pick'); }, 320);
};

/* 说明提示 */
var tipBox = null;

function qxHideTip() {
if (tipBox) { tipBox.remove(); tipBox = null; }
}

function qxShowTip(btn) {
qxHideTip();
var text = btn.getAttribute('data-tip');
if (!text) return;
tipBox = document.createElement('div');
tipBox.className = 'tip-bubble';
tipBox.setAttribute('role', 'tooltip');
tipBox.textContent = text;
document.body.appendChild(tipBox);
var r = btn.getBoundingClientRect();
var x = Math.max(10, Math.min(r.left, window.innerWidth - tipBox.offsetWidth - 10));
var y = r.bottom + 5;
if (y + tipBox.offsetHeight > window.innerHeight) y = r.top - tipBox.offsetHeight - 5;
tipBox.style.left = x + 'px';
tipBox.style.top = y + 'px';
}

document.addEventListener('mouseover', function (e) {
var b = e.target.closest ? e.target.closest('.tip') : null;
if (b) qxShowTip(b);
});
document.addEventListener('mouseout', function (e) {
var b = e.target.closest ? e.target.closest('.tip') : null;
if (b) qxHideTip();
});
document.addEventListener('focusin', function (e) {
var b = e.target.closest ? e.target.closest('.tip') : null;
if (b) qxShowTip(b);
});
document.addEventListener('focusout', function (e) {
var b = e.target.closest ? e.target.closest('.tip') : null;
if (b) qxHideTip();
});

/* 危险操作确认 */
QX.confirm = function (cfg, onOk) {
var ov = document.getElementById('qx-confirm');
if (!ov) { onOk(); return; }
var t = document.getElementById('qx-confirm-title');
var x = document.getElementById('qx-confirm-text');
var ok = document.getElementById('qx-confirm-ok');
if (t) t.textContent = cfg.title || '';
if (x) x.textContent = cfg.text || '';
if (ok) ok.textContent = cfg.ok || '';
ov.classList.add('show');
QX._confirmOk = function () {
ov.classList.remove('show');
QX._confirmOk = null;
onOk();
};
};

document.addEventListener('submit', function (e) {
var f = e.target;
if (f._confirmPass) { f._confirmPass = false; return; }
var sub = e.submitter;
var cfg = (sub && sub.hasAttribute && sub.hasAttribute('data-confirm')) ? sub
: (f.hasAttribute && f.hasAttribute('data-confirm') ? f : null);
if (!cfg) return;
e.preventDefault();
QX.confirm({
title: cfg.getAttribute('data-confirm') || '',
text: cfg.getAttribute('data-confirm-text') || '',
ok: cfg.getAttribute('data-confirm-ok') || ''
}, function () {
f._confirmPass = true;
if (sub && sub.click) sub.click();
else if (f.requestSubmit) f.requestSubmit();
else f.submit();
});
});

/* 初始化 */
document.addEventListener('click', function (e) {
var t = e.target;
if (!t.closest) return;
var b;
if (!t.closest('.tip')) qxHideTip();
if ((b = t.closest('#qx-confirm-ok'))) { if (QX._confirmOk) QX._confirmOk(); return; }
if ((b = t.closest('[data-confirm-cancel]'))) { QX.modal(false, 'qx-confirm'); QX._confirmOk = null; return; }
if ((b = t.closest('.tip'))) { qxShowTip(b); return; }
if ((b = t.closest('[data-toggle-side]'))) { QX.side(); return; }
if ((b = t.closest('[data-modal-close]'))) { QX.modal(false, b.getAttribute('data-modal-close')); return; }
if ((b = t.closest('[data-img-picker]'))) { QX.openPicker(b); return; }
if ((b = t.closest('[data-add-tr]'))) { QX.addTr(b); return; }
if ((b = t.closest('.pick-cell'))) { QX.pickChoose(b); return; }
if ((b = t.closest('[data-slug-regen]'))) { QX.regenSlug(b); return; }
});

document.addEventListener('change', function (e) {
var t = e.target;
if (!t || !t.hasAttribute) return;
if (t.id === 'qx-pick-dir') QX.loadPick(t.value);
});

document.addEventListener('keydown', function (e) {
if (e.key !== 'Escape') return;
qxHideTip();
QX._confirmOk = null;
var o = document.querySelectorAll('.modal-overlay.show');
for (var i = 0; i < o.length; i++) o[i].classList.remove('show');
});

/* 功能模块折叠 */
function qxBindFeat(root) {
(root || document).querySelectorAll('.feat-group').forEach(function (g) {
var row = g.querySelector('.feat-row');
if (!row) return;
var set = function (on) {
g.classList.toggle('open', on);
row.setAttribute('aria-expanded', on ? 'true' : 'false');
};
row.addEventListener('click', function (e) {
if (e.target.closest('input, label, a, textarea, select, button')) return;
set(!g.classList.contains('open'));
});
row.addEventListener('keydown', function (e) {
if (e.key !== 'Enter' && e.key !== ' ') return;
e.preventDefault();
set(!g.classList.contains('open'));
});
row.querySelectorAll('input[type=checkbox]').forEach(function (cb) {
cb.addEventListener('change', function () { if (cb.checked) set(true); });
});
});
}
qxBindFeat(document);

/* 导航槽增删 */
var navWrap = document.getElementById('nav-slots');

function qxNavRenumber() {
if (!navWrap) return;
var slots = navWrap.querySelectorAll('.nav-slot');
// 第一遍：先拆同名组
// 防选中态互挤
slots.forEach(function (slot, i) {
slot.querySelectorAll('input[type=radio]').forEach(function (r, k) {
r.name = 'nav_icon_tmp_' + i + '_' + k;
});
});
// 第二遍：按位置赋名
slots.forEach(function (slot, i) {
var idx = slot.querySelector('.nav-slot-idx');
if (idx) idx.textContent = '第 ' + (i + 1) + ' 项';
slot.querySelectorAll('input[type=radio]').forEach(function (r) {
var key = r.value || 'none';
r.name = 'nav_icon_' + i;
r.id = 'navi-' + i + '-' + key;
if (r.nextElementSibling && r.nextElementSibling.tagName === 'LABEL') {
r.nextElementSibling.setAttribute('for', r.id);
}
});
slot.querySelectorAll('.nav-url').forEach(function (x) { x.name = 'nav_url_' + i; });
slot.querySelectorAll('.nav-label').forEach(function (x) { x.name = 'nav_label_' + i; });
var up = slot.querySelector('.nav-up');
var down = slot.querySelector('.nav-down');
if (up) up.disabled = i === 0;
if (down) down.disabled = i === slots.length - 1;
});
}

// 快照选中值
// 移动后恢复
function qxNavCheckedVals() {
var map = new Map();
navWrap.querySelectorAll('.nav-slot').forEach(function (slot) {
var c = slot.querySelector('input[type=radio]:checked');
map.set(slot, c ? c.value : '');
});
return map;
}
function qxNavApplyVals(map) {
navWrap.querySelectorAll('.nav-slot').forEach(function (slot) {
if (!map.has(slot)) return; // 新增槽不处理
var want = map.get(slot);
slot.querySelectorAll('input[type=radio]').forEach(function (r) {
var on = r.value === want;
r.checked = on; // 挤掉同组
r.defaultChecked = on; // 同步属性
});
});
}

if (navWrap) {
navWrap.addEventListener('click', function (e) {
var b = e.target.closest ? e.target.closest('button') : null;
if (!b) return;
var slot = b.closest('.nav-slot');
if (!slot) return;
var isOp = b.classList.contains('nav-up') || b.classList.contains('nav-down') || b.classList.contains('nav-del');
if (!isOp) return;
var snap = qxNavCheckedVals();
if (b.classList.contains('nav-up') && slot.previousElementSibling) {
navWrap.insertBefore(slot, slot.previousElementSibling);
} else if (b.classList.contains('nav-down') && slot.nextElementSibling) {
navWrap.insertBefore(slot.nextElementSibling, slot);
} else if (b.classList.contains('nav-del')) {
if (navWrap.querySelectorAll('.nav-slot').length <= 1) {
// 末项清空不删
slot.querySelectorAll('input[type=text]').forEach(function (x) { x.value = ''; });
var none = slot.querySelector('input[type=radio][value=""]');
if (none) none.checked = true;
} else {
navWrap.removeChild(slot);
}
} else {
return;
}
qxNavRenumber();
qxNavApplyVals(snap);
});
var navAdd = document.getElementById('nav-add');
if (navAdd) {
navAdd.addEventListener('click', function () {
var tpl = document.getElementById('nav-tpl');
if (!tpl || navWrap.querySelectorAll('.nav-slot').length >= 10) return;
var wrap = document.createElement('div');
wrap.innerHTML = tpl.innerHTML.replace(/navi-x-/g, 'navi-tmp-');
var node = wrap.firstElementChild;
if (!node) return;
navWrap.appendChild(node);
qxNavRenumber();
node.scrollIntoView({ behavior: 'smooth', block: 'center' });
});
}
qxNavRenumber();
}

/* 置顶仅对已发布生效 */
var stickyField = document.getElementById('sticky-field');
if (stickyField) {
var stickyBox = stickyField.querySelector('input[name="sticky"]');
var stickySels = document.querySelectorAll('select[name="status"]');
var syncSticky = function () {
var on = true;
stickySels.forEach(function (s) { if (s.value !== 'publish') on = false; });
stickyBox.disabled = !on;
};
stickySels.forEach(function (s) { s.addEventListener('change', syncSticky); });
syncSticky();
}

/* 定时字段联动 */
var pubField = document.getElementById('pubdate-field');
if (pubField) {
var statusSels = document.querySelectorAll('select[name="status"]');
var syncPub = function () {
var on = false;
statusSels.forEach(function (s) { if (s.value === 'timed') on = true; });
pubField.style.display = on ? '' : 'none';
};
statusSels.forEach(function (s) { s.addEventListener('change', syncPub); });
syncPub();
}

/* 插图上传 */
(function () {
var btn = document.getElementById('qx-img-btn');
if (!btn) return;
var scope = btn.closest('form') || document;
var ta = scope.querySelector('textarea[name="body"]');
var status = document.getElementById('qx-img-status');
if (!ta) return;
function insert(text) {
var s = ta.selectionStart || 0, e = ta.selectionEnd || 0;
ta.value = ta.value.slice(0, s) + text + ta.value.slice(e);
ta.selectionStart = ta.selectionEnd = s + text.length;
ta.focus();
ta.dispatchEvent(new Event('input', { bubbles: true }));
}
function uploadOne(file) {
return new Promise(function (resolve, reject) {
var fd = new FormData();
fd.append('action', 'image_upload');
fd.append('_csrf', QX.csrf || '');
fd.append('file', file);
fetch(QX.endpoint, { method: 'POST', body: fd, credentials: 'same-origin' })
.then(function (r) { return r.json(); })
.then(function (d) { if (d && d.ok) resolve(d.url); else reject((d && d.msg) || '上传失败，请重试'); })
.catch(function () { reject('上传失败，请重试'); });
});
}
btn.addEventListener('click', function () {
var inp = document.createElement('input');
inp.type = 'file';
inp.multiple = true;
inp.accept = 'image/jpeg,image/png,image/gif,image/webp,image/avif,image/bmp';
inp.addEventListener('change', function () {
var files = Array.prototype.slice.call(inp.files);
if (!files.length) return;
(function next(i) {
if (i >= files.length) { if (status) status.textContent = ''; return; }
if (status) status.textContent = '加载中 ' + (i + 1) + '/' + files.length + '：' + files[i].name;
uploadOne(files[i]).then(function (url) {
insert('<img src="' + url + '" alt="">\n');
next(i + 1);
}).catch(function (msg) {
QX.toast(msg, 'error');
next(i + 1);
});
})(0);
});
inp.click();
});
})();

/* 草稿自动保存 */
(function () {
var form = document.querySelector('form[data-draft]');
if (!form || !form.querySelector('textarea[name="body"]')) return;
var KEY = 'qx-draft-' + form.getAttribute('data-draft');
var SKIP = { _csrf: 1, action: 1, slug_orig: 1, back: 1 };
function collect() {
var o = {};
for (var i = 0; i < form.elements.length; i++) {
var el = form.elements[i];
var n = el.name;
if (!n || SKIP[n]) continue;
if (el.type === 'file' || el.type === 'submit' || el.type === 'button') continue;
if (el.type === 'checkbox') { o[n] = el.checked ? 1 : 0; continue; }
if (el.type === 'radio') { if (el.checked) o[n] = el.value; continue; }
o[n] = el.value;
}
return o;
}
function apply(o) {
for (var n in o) {
if (n.charAt(0) === '_') continue;
var el = form.elements[n];
if (!el || el.length) continue;
if (el.type === 'checkbox') el.checked = !!o[n];
else el.value = o[n];
if (el.tagName === 'SELECT') el.dispatchEvent(new Event('change'));
}
}
// 检测本地草稿
var saved = null;
try { saved = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (err) { saved = null; }
if (saved && (saved.title || saved.body)) {
var cur = collect(), diff = false;
for (var k in saved) {
if (k.charAt(0) === '_') continue;
if ((cur[k] || '') !== (saved[k] || '')) { diff = true; break; }
}
if (diff) {
var bar = document.createElement('div');
bar.className = 'draft-bar';
var when = saved._t ? new Date(saved._t).toLocaleString() : '';
var span = document.createElement('span');
span.textContent = '有未保存的草稿（' + when + '）';
var b1 = document.createElement('button');
b1.type = 'button'; b1.className = 'btn btn-sm btn-primary'; b1.textContent = '恢复草稿';
var b2 = document.createElement('button');
b2.type = 'button'; b2.className = 'btn btn-sm'; b2.textContent = '放弃草稿';
b1.addEventListener('click', function () { apply(saved); bar.remove(); });
b2.addEventListener('click', function () { try { localStorage.removeItem(KEY); } catch (err) {} bar.remove(); });
bar.appendChild(span); bar.appendChild(b1); bar.appendChild(b2);
form.parentNode.insertBefore(bar, form);
}
}
// 每 30 秒暂存
setInterval(function () {
var o = collect();
if (!o.title && !o.body) return;
try {
var prev = localStorage.getItem(KEY);
o._t = Date.now();
var json = JSON.stringify(o);
if (prev !== json) localStorage.setItem(KEY, json);
} catch (err) {}
}, 30000);
// 提交后清缓存
form.addEventListener('submit', function () {
try { localStorage.removeItem(KEY); } catch (err) {}
});
})();

window.QX = QX;
})();
