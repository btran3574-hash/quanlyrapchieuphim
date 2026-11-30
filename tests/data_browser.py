"""Browser backup/preview/cancel test; never confirms a live database restore."""
import re
import tempfile
from pathlib import Path
from integration import CinemaRegression, ARGS
from playwright.sync_api import sync_playwright, expect

CinemaRegression.setUpClass()
snapshot_path=None
try:
    fixture=CinemaRegression()
    with tempfile.TemporaryDirectory(prefix='cinema-data-browser-') as temporary, sync_playwright() as playwright:
        browser=playwright.chromium.launch(channel='msedge',headless=True)
        page=browser.new_page(viewport={'width':1440,'height':1000},accept_downloads=True)
        base=ARGS.base_url.rstrip('/')+'/'
        page.goto(base+'dangnhap.php')
        page.locator('[name=TenDangNhap]').fill(fixture.tag+'-0')
        page.locator('[name=MatKhau]').fill(fixture.password)
        page.locator('button[type=submit]').click()
        expect(page).not_to_have_url(re.compile('dangnhap.php'))
        page.goto(base+'dulieu.php')
        with page.expect_download() as download_info:
            page.get_by_role('button',name='Tạo và tải bản sao lưu',exact=True).click()
        download=download_info.value
        assert re.fullmatch(r'manual-\d{8}-\d{6}-[a-f0-9]{16}\.json',download.suggested_filename)
        snapshot_path=Path(__file__).resolve().parents[1]/'backups'/download.suggested_filename
        upload=Path(temporary)/'backup.json'
        download.save_as(str(upload))
        page.reload()
        page.locator('#BackupFile').set_input_files(str(upload))
        page.get_by_role('button',name='Kiểm tra file',exact=True).click()
        expect(page.locator('#restorePreview')).to_be_visible()
        expect(page.locator('#restorePreview')).to_contain_text('taikhoan')
        page.set_viewport_size({'width':390,'height':844})
        assert not page.evaluate('document.documentElement.scrollWidth>innerWidth+1')
        # Submit an invalid confirmation past HTML validation to test server refusal.
        page.locator('#restoreConfirmation').fill('WRONG')
        form=page.locator('#restoreConfirmation').locator('..').locator('..')
        form.evaluate("f=>{const i=document.createElement('input');i.name='action';i.value='restore';i.type='hidden';f.append(i);f.submit();}")
        expect(page.locator('body')).to_contain_text('Nhập đúng KHOI PHUC')
        page.get_by_role('button',name='Hủy khôi phục',exact=True).click()
        expect(page.locator('#restorePreview')).to_have_count(0)
        invalid=Path(temporary)/'invalid.json'
        invalid.write_text('{"sql":"DROP TABLE ve"}',encoding='utf-8')
        page.locator('#BackupFile').set_input_files(str(invalid))
        page.get_by_role('button',name='Kiểm tra file',exact=True).click()
        expect(page.locator('body')).to_contain_text('File không đúng định dạng')
        expect(page.locator('#restorePreview')).to_have_count(0)
        page.goto(base+'nhatky.php?q='+fixture.tag)
        expect(page.locator('main')).to_contain_text(fixture.tag+'-0')
        browser.close()
    print('PASS: backup download, mobile preview, invalid confirmation/file rejection, cancellation and audit page; live data not restored')
finally:
    if snapshot_path and snapshot_path.is_file(): snapshot_path.unlink()
    CinemaRegression.tearDownClass()
