<fieldset class="mb-3">
    <legend class="h5">รูปผู้ใช้งาน <small class="text-muted">สูงสุด 3 รูป</small></legend>
    <p class="small text-muted">JPG, PNG หรือ WebP ไม่เกิน 10 MB ต่อรูป รูปแรกที่มีจะแสดงในรายชื่อผู้ใช้งาน รูปอื่นจะเห็นเฉพาะเจ้าของบัญชีและผู้ดูแลระบบ</p>
    <div class="row g-3">
        <?php for ($slot=1; $slot<=3; $slot++):
            $key = "photo_$slot";
            $src = empty($photoUser[$key]) ? '' : UserPhotos::url($photoUser, $slot);
        ?>
        <div class="col-12 col-sm-4" data-photo-slot>
            <div class="border rounded-3 p-2 h-100">
                <div class="bg-light rounded d-flex align-items-center justify-content-center mb-2" style="height:150px">
                    <span class="text-muted" <?= $src ? 'hidden' : '' ?>>รูปที่ <?= $slot ?></span>
                    <img alt="รูปที่ <?= $slot ?>" style="max-width:100%;max-height:100%;object-fit:contain" <?= $src ? 'src="'.$src.'"' : 'hidden' ?>>
                </div>
                <label class="small mb-1" for="<?= $key ?>"><?= $src ? 'เปลี่ยน' : 'เพิ่ม' ?>รูปที่ <?= $slot ?></label>
                <input type="file" class="form-control form-control-sm" id="<?= $key ?>" name="<?= $key ?>" accept="image/jpeg,image/png,image/webp">
                <?php if ($src): ?>
                    <div class="d-flex gap-2 mt-2 justify-content-between small">
                        <a href="<?= $src ?>" target="_blank" rel="noopener">ดูรูปเต็ม</a>
                        <label class="text-danger"><input type="checkbox" name="remove_<?= $key ?>" value="1"> ลบรูป</label>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endfor; ?>
    </div>
</fieldset>
<script>
document.querySelectorAll('[data-photo-slot]').forEach(slot => {
    const input = slot.querySelector('input[type=file]');
    const remove = slot.querySelector('input[type=checkbox]');
    const image = slot.querySelector('img');
    const original = image.getAttribute('src');
    let preview;
    function render() {
        if (preview) URL.revokeObjectURL(preview);
        const file = input.files[0];
        preview = file ? URL.createObjectURL(file) : null;
        const src = remove?.checked ? null : preview || original;
        image.hidden = !src;
        slot.querySelector('span').hidden = !!src;
        if (src) image.src = src;
        else image.removeAttribute('src');
        input.setCustomValidity(file && file.size > 10485760 ? 'รูปภาพต้องมีขนาดไม่เกิน 10 MB' : '');
        if (!input.validity.valid) input.reportValidity();
    }
    input.addEventListener('change', () => {
        if (remove && input.files.length) remove.checked = false;
        render();
    });
    remove?.addEventListener('change', () => {
        if (remove.checked) input.value = '';
        render();
    });
});
</script>
