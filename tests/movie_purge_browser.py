"""Purge only the movie created by this test; never existing demo movies."""
import re
from integration import CinemaRegression, ARGS, ROOT, sql
from playwright.sync_api import sync_playwright, expect

CinemaRegression.setUpClass()
backup_path=None
try:
    fixture=CinemaRegression()
    ticket,_=fixture.book()
    fixture.pay(ticket)
    fixture.book()
    with sync_playwright() as playwright:
        browser=playwright.chromium.launch(channel='msedge',headless=True)
        page=browser.new_page(viewport={'width':1366,'height':1000})
        base=ARGS.base_url.rstrip('/')+'/'
        page.goto(base+'dangnhap.php')
        page.locator('[name=TenDangNhap]').fill(fixture.tag+'-0')
        page.locator('[name=MatKhau]').fill(fixture.password)
        page.locator('button[type=submit]').click()
        expect(page).not_to_have_url(re.compile('dangnhap.php'))
        page.goto(base+'gophim.php?id='+str(fixture.fixture['movie']))
        expect(page.locator('#purgeMovie')).to_be_visible()
        expect(page.locator('#purgeMovie')).to_contain_text('đã thanh toán')
        page.set_viewport_size({'width':390,'height':844})
        assert not page.evaluate('document.documentElement.scrollWidth>innerWidth+1')
        page.locator('#purgeMovieName').fill(fixture.tag)
        page.get_by_role('button',name='Xóa toàn bộ dữ liệu phim',exact=True).click()
        notice=page.locator('[role="status"]').filter(has_text='Đã xóa toàn bộ phim')
        name=re.search(r'before-movie-delete-\d{8}-\d{6}-[a-f0-9]{16}\.json',notice.inner_text()).group(0)
        backup_path=ROOT/'backups'/name
        expect(notice).to_contain_text('2 vé')
        assert not sql('SELECT MaPhim FROM phim WHERE MaPhim=?',[fixture.fixture['movie']])
        assert not sql('SELECT MaVe FROM ve WHERE MaSuatChieu=?',[fixture.fixture['show']])
        page.goto(base+'dulieu.php')
        expect(page.locator('main')).to_contain_text('Trước xóa phim')
        browser.close()
    print('PASS: mobile movie purge confirmation, deletion with paid tickets and backup visibility using isolated fixtures')
finally:
    if backup_path and backup_path.is_file(): backup_path.unlink()
    CinemaRegression.tearDownClass()
