"""Actual Edge browser smoke test, using isolated fixtures cleaned in finally."""
import re
from integration import CinemaRegression, ARGS
from playwright.sync_api import sync_playwright, expect

CinemaRegression.setUpClass()
try:
    fixture=CinemaRegression()
    product=fixture.create_product('browser')
    coupon=fixture.create_coupon('WEB')
    with sync_playwright() as playwright:
        browser=playwright.chromium.launch(channel='msedge',headless=True)
        context=browser.new_context(viewport={'width':1280,'height':900})
        page=context.new_page()
        errors=[]
        page.on('pageerror',lambda error: errors.append(str(error)))
        base=ARGS.base_url.rstrip('/')+'/'
        page.goto(base+'dangnhap.php')
        page.locator('[name=TenDangNhap]').fill(fixture.tag+'-2')
        page.locator('[name=MatKhau]').fill(fixture.password)
        page.locator('button[type=submit]').click()
        expect(page).not_to_have_url(re.compile('dangnhap.php'))
        page.goto(base+'datve.php?suat='+str(fixture.fixture['show']))
        page.locator('label[for="booking-seat-'+str(fixture.fixture['seats'][0])+'"]').click()
        page.locator('#bookingForm button[type=submit]').click()
        expect(page.locator('#orderEditor')).to_be_visible()
        page.locator('#qty-'+str(product)).fill('2')
        expect(page.locator('#ticketPayment button').first).to_be_disabled()
        page.locator('#couponCode').fill(coupon)
        page.get_by_role('button',name='Cập nhật đơn hàng',exact=True).click()
        expect(page.locator('.order-total strong')).to_have_text('160.000 đ')
        expect(page.locator('#ticketPayment button').first).to_be_enabled()
        page.set_viewport_size({'width':390,'height':844})
        if page.evaluate('document.documentElement.scrollWidth>window.innerWidth+1'):
            overflow=page.evaluate("Array.from(document.querySelectorAll('body *')).filter(e=>e.getBoundingClientRect().right>innerWidth+1).slice(0,12).map(e=>({tag:e.tagName,classes:e.className,width:Math.round(e.getBoundingClientRect().width)}))")
            raise AssertionError('Order page overflows mobile viewport: '+str(overflow))
        page.get_by_role('button',name=re.compile('Xác nhận thanh toán')).click()
        expect(page.locator('#ticketQr canvas')).to_have_attribute('width','192')
        expect(page.locator('#ticketPayment')).to_have_count(0)
        expect(page.locator('.order-total strong')).to_have_text('160.000 đ')
        ticket_url=page.url
        staff=browser.new_context().new_page()
        staff.goto(base+'dangnhap.php')
        staff.locator('[name=TenDangNhap]').fill(fixture.tag+'-1')
        staff.locator('[name=MatKhau]').fill(fixture.password)
        staff.locator('button[type=submit]').click()
        expect(staff).not_to_have_url(re.compile('dangnhap.php'))
        staff.goto(ticket_url)
        staff.on('dialog',lambda dialog: dialog.accept())
        staff.get_by_role('button',name='Xác nhận giao bỏng nước',exact=True).click()
        expect(staff.get_by_role('button',name='Xác nhận giao bỏng nước',exact=True)).to_have_count(0)
        expect(staff.locator('#orderSummary')).to_contain_text('Đã nhận lúc')
        if errors: raise AssertionError(errors)
        browser.close()
    print('PASS: desktop/mobile order selection, coupon, total, QR payment and staff delivery in Edge')
finally:
    CinemaRegression.tearDownClass()
