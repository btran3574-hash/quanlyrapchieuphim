"""Check styled product list and real delete confirmation in Edge."""
from pathlib import Path
import re
import tempfile
from integration import CinemaRegression, ARGS
from playwright.sync_api import sync_playwright, expect

CinemaRegression.setUpClass()
try:
    fixture=CinemaRegression()
    product=fixture.create_product('admin-browser')
    with sync_playwright() as playwright:
        browser=playwright.chromium.launch(channel='msedge',headless=True)
        page=browser.new_page(viewport={'width':1440,'height':1050})
        base=ARGS.base_url.rstrip('/')+'/'
        page.goto(base+'dangnhap.php')
        page.locator('[name=TenDangNhap]').fill(fixture.tag+'-0')
        page.locator('[name=MatKhau]').fill(fixture.password)
        page.locator('button[type=submit]').click()
        expect(page).not_to_have_url(re.compile('dangnhap.php'))
        page.goto(base+'sanpham.php')
        expect(page.locator('.commerce-table')).to_be_visible()
        assert page.locator('.commerce-table').evaluate('e=>getComputedStyle(e).borderCollapse')=='collapse'
        assert page.locator('#productSearch').evaluate("e=>getComputedStyle(e).backgroundColor")!='rgb(255, 255, 255)'
        screenshot=Path(tempfile.gettempdir())/'cinema-products-admin.png'
        page.locator('section.card').last.screenshot(path=str(screenshot))
        page.locator('#productSearch').fill(fixture.tag+'-admin-browser')
        page.get_by_role('button',name='Tìm kiếm',exact=True).click()
        row=page.locator('[data-product-id="'+str(product)+'"]')
        expect(row).to_be_visible()
        page.on('dialog',lambda dialog: dialog.accept())
        row.get_by_role('button',name='Xóa',exact=True).click()
        expect(page.locator('[data-product-id="'+str(product)+'"]')).to_have_count(0)
        expect(page.get_by_role('status')).to_contain_text('Đã xóa sản phẩm.')
        for route in ['taikhoan.php','suatchieu.php','phim.php']:
            page.goto(base+route)
            search=page.locator('form[method=get]').first
            search.locator('[name=q]').fill(fixture.tag)
            search.locator('button').first.click()
            expect(page).to_have_url(re.compile('[?&]q='+re.escape(fixture.tag)))
            assert page.locator('tr[data-record-id]').count()>0
        page.set_viewport_size({'width':390,'height':844})
        page.goto(base+'sanpham.php')
        overflow=page.evaluate('document.documentElement.scrollWidth>innerWidth+1')
        if overflow:
            raise AssertionError('Admin product page overflows mobile viewport')
        browser.close()
    print('PASS: styled catalog, product deletion, account/show/movie search buttons and mobile layout')
    print('Screenshot: '+str(screenshot))
finally:
    CinemaRegression.tearDownClass()
