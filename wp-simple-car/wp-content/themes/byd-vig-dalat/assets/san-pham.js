/* Màn hình sửa sản phẩm: chỉ gửi lên những ô đã được sửa. */
jQuery(function ($) {
	var form = $('#byd-xe-form');
	if (!form.length) { return; }
	var daSua = {}, roi = false;

	function danhDau(o) {
		// Các ô con của một mục (con số, đơn vị...) được gửi cùng nhau.
		var cum = o.closest('.byd-cum');
		(cum.length ? cum : o.parent()).find('[data-ten]').addBack('[data-ten]').each(function () { this.name = $(this).data('ten'); });
		if (o.is('[data-ten]')) { o[0].name = o.data('ten'); }
		var muc = o.closest('.byd-o');
		muc.addClass('byd-moi').find('input[name="ve_goc[]"]').prop('checked', false);
		roi = true;
		daSua[o.data('ten') || o.attr('name')] = 1;
		$('#byd-dem').text('Có thay đổi chưa lưu.');
	}

	form.on('input change', 'input, textarea', function () {
		if (this.name === 've_goc[]' || !$(this).data('ten')) { roi = true; $('#byd-dem').text('Có thay đổi chưa lưu.'); return; }
		danhDau($(this));
	});

	form.on('blur', '.byd-gia', function () {
		if (/^[\d. ]+$/.test(this.value)) { this.value = this.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+$)/g, '.'); }
	});

	// Soạn nội dung: chỉ tạo trình soạn thảo khi bấm, vì mỗi trang có vài chục mục.
	form.on('click', '.byd-soan', function () {
		var o = $(this).closest('.byd-o'), ta = o.find('textarea'), id = ta.attr('id');
		$(this).remove();
		o.find('.byd-xem-truoc').remove();
		ta.removeAttr('hidden');
		wp.editor.initialize(id, {
			mediaButtons: true,
			quicktags: true,
			tinymce: {
				wpautop: false, height: 360, verify_html: false, entity_encoding: 'raw',
				valid_elements: '*[*]', extended_valid_elements: '*[*]',
				valid_children: '+body[style|script],+div[style|script],+a[div|p|h2|h3|h4|ul|img|span]',
				content_css: BYD_XE.css,
				plugins: 'charmap,colorpicker,hr,lists,media,paste,tabfocus,textcolor,fullscreen,wordpress,wpautoresize,wpeditimage,wpgallery,wplink,wpdialogs,wptextpattern,wpview',
				toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,alignleft,aligncenter,alignright,link,forecolor,removeformat,undo,redo,fullscreen',
				setup: function (ed) {
					ed.on('init', function () { ed.focus(); });
					ed.on('change input undo redo', function () { if (ed.isDirty()) { ta.data('visual', 1); danhDau(ta); } });
				}
			}
		});
	});

	form.on('click', '.byd-chon', function () {
		var hop = $(this).closest('.byd-anh'), pdf = hop.data('kieu') === 'pdf';
		var khung = wp.media({ title: pdf ? 'Chọn tệp PDF' : 'Chọn ảnh', library: { type: pdf ? 'application/pdf' : 'image' }, button: { text: 'Dùng tệp này' }, multiple: false });
		khung.on('select', function () {
			var a = khung.state().get('selection').first().toJSON(), o = hop.find('input[type=hidden]');
			o.val(a.id);
			hop.find('.byd-anh-xem').empty().append(pdf ? $('<code>').text(a.filename) : $('<img alt="">').attr('src', a.url).css('max-width', 260));
			danhDau(o);
		});
		khung.open();
	});

	function boAnh(ul) {
		ul.siblings('input.byd-gui').remove();
		ul.find('li').each(function () {
			$('<input type="hidden" class="byd-gui">').attr('name', ul.data('ten')).val($(this).attr('data-v')).insertAfter(ul);
		});
		// insertAfter đảo thứ tự nên xếp lại cho đúng thứ tự ảnh.
		ul.siblings('input.byd-gui').get().reverse().forEach(function (x) { ul.parent().append(x); });
		ul.closest('.byd-o').addClass('byd-moi').find('input[name="ve_goc[]"]').prop('checked', false);
		roi = true;
		$('#byd-dem').text('Có thay đổi chưa lưu.');
	}
	form.find('.byd-bo-anh').each(function () {
		var ul = $(this);
		ul.sortable({ update: function () { boAnh(ul); } });
	});
	form.on('click', '.byd-xoa', function () {
		var ul = $(this).closest('ul');
		if (ul.find('li').length < 2) { window.alert('Bộ ảnh cần ít nhất một ảnh.'); return; }
		$(this).closest('li').remove();
		boAnh(ul);
	});
	form.on('click', '.byd-them', function () {
		var ul = $(this).siblings('.byd-bo-anh');
		var khung = wp.media({ title: 'Thêm ảnh', library: { type: 'image' }, button: { text: 'Thêm vào bộ ảnh' }, multiple: 'add' });
		khung.on('select', function () {
			khung.state().get('selection').toJSON().forEach(function (a) {
				var nho = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
				$('<li>').attr('data-v', a.id).append($('<img alt="">').attr('src', nho), '<button type="button" class="byd-xoa" aria-label="Bỏ ảnh này">×</button>').appendTo(ul);
			});
			boAnh(ul);
		});
		khung.open();
	});

	form.on('submit', function () {
		if (window.tinymce) { window.tinymce.triggerSave(); }
		roi = false;
	});
	window.addEventListener('beforeunload', function (e) { if (roi) { e.preventDefault(); e.returnValue = ''; } });
});
