"""Check ticket selection/deletion in Edge using only this test's own tickets."""
import re
from integration import CinemaRegression, ARGS, ROOT
from playwright.sync_api import sync_playwright, expect

CinemaRegression.setUpClass()
backup_path=None
try:
    fixture=CinemaRegression()
    first,_=fixture.book()
    fixture.pay(first)
    second,_=fixture.book()
    with sync_playwright() as playwright:
        browser=playwright.chromium.launch(channel='msedge',headless=True)
        page=browser.new_page(viewport={'width':1440,'height':1000})
        base=ARGS.base_url.rstrip('/')+'/'
        page.goto(base+'dangnhap.php')
        page.locator('[name=TenDangNhap]').fill(fixture.tag+'-0')
        page.locator('[name=MatKhau]').fill(fixture.password)
        page.locator('button[type=submit]').click()
        expect(page).not_to_have_url(re.compile('dangnhap.php'))
        page.goto(base+'ve.php?q='+fixture.tag)
        page.locator('[data-record-id="'+str(first)+'"]').get_by_role('button',name='Xóa vé #'+str(first),exact=True).click()
        expect(page.locator('main')).to_contain_text('chuẩn bị xóa 1 vé')
        page.goto(base+'ve.php?q='+fixture.tag)
        expect(page.locator('#deleteSelectedTickets')).to_be_disabled()
        page.locator('#selectAllTickets').check()
        expect(page.locator('#selectedTicketCount')).to_have_text('Đã chọn 2 vé trên trang này')
        page.locator('#deleteSelectedTickets').click()
        expect(page.locator('main')).to_contain_text('chuẩn bị xóa 2 vé')
        page.set_viewport_size({'width':390,'height':844})
        assert not page.evaluate('document.documentElement.scrollWidth>innerWidth+1')
        page.locator('#deleteConfirmation').fill('XOA VE')
        page.get_by_role('button',name='Xóa vĩnh viễn 2 vé',exact=True).click()
        notice=page.locator('main > div[role="status"]')
        name=re.search(r'before-ticket-delete-\d{8}-\d{6}-[a-f0-9]{16}\.json',notice.inner_text()).group(0)
        backup_path=ROOT/'backups'/name
        expect(notice).to_contain_text('Đã xóa 2 vé')
        page.goto(base+'ve.php?q='+fixture.tag)
        expect(page.locator('tr[data-record-id]')).to_have_count(0)
        browser.close()
    print('PASS: individual preview, select-all, mobile confirmation and bulk deletion of isolated test tickets')
finally:
    if backup_path and backup_path.is_file(): backup_path.unlink()
    CinemaRegression.tearDownClass()
