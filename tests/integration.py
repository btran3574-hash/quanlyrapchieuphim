"""XAMPP integration regression tests. Creates and removes uniquely named fixtures."""
import argparse
import base64
from concurrent.futures import ThreadPoolExecutor
import http.cookiejar
import json
from pathlib import Path
import re
import subprocess
import unittest
import urllib.error
import urllib.parse
import urllib.request
import uuid

ROOT = Path(__file__).resolve().parents[1]
PARSER = argparse.ArgumentParser()
PARSER.add_argument('--base-url', default='http://localhost:8080/Quanlyrapchieuphim')
PARSER.add_argument('--php', default='C:/xampp/php/php.exe')
ARGS, TEST_ARGS = PARSER.parse_known_args()


def php(source):
    result = subprocess.run([ARGS.php], input='<?php ' + source, text=True,
                            capture_output=True, encoding='utf-8', cwd=ROOT)
    if result.returncode or result.stderr:
        raise AssertionError(result.stderr or result.stdout)
    return result.stdout


def literal(value):
    encoded = base64.b64encode(json.dumps(value).encode()).decode()
    return "json_decode(base64_decode('" + encoded + "'),true)"


def sql(statement, params=(), rows=True):
    expression = literal({'sql': statement, 'params': list(params)})
    code = "require 'db.php';$a=" + expression + ";$s=$pdo->prepare($a['sql']);$s->execute($a['params']);"
    return json.loads(php(code + ('echo json_encode($s->fetchAll());' if rows else 'echo json_encode($s->rowCount());')))


class Browser:
    def __init__(self):
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def request(self, path, data=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            response = self.opener.open(ARGS.base_url.rstrip('/') + '/' + path, data=body)
        except urllib.error.HTTPError as error:
            response = error
        text = response.read().decode('utf-8')
        if any(error in text for error in ['Fatal error:', 'Warning:', 'Parse error:']):
            raise AssertionError('PHP warning/error on ' + path)
        return response.code, response.geturl(), text

    def token(self, path):
        return re.search(r'name="csrf" value="([^"]+)"', self.request(path)[2]).group(1)


class CinemaRegression(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.tag = 'Regression-' + uuid.uuid4().hex[:12]
        cls.password = 'RegressionPass123!'
        data = literal({'tag': cls.tag, 'password': cls.password})
        cls.fixture = json.loads(php("""
require 'db.php';require 'includes/account_validation.php';$a=DATA;$pdo->beginTransaction();
$users=[];foreach(['QuanTriVien','NhanVien','KhachHang','KhachHang','KhachHang'] as $i=>$role){
$q=$pdo->prepare('INSERT INTO taikhoan(TenDangNhap,Email,MatKhau,VaiTro,TrangThai) VALUES (?,?,?,?,?)');
$q->execute([$a['tag'].'-'.$i,$a['tag'].'-'.$i.'@example.invalid',$i===2?$a['password']:accountPasswordHash($a['password']),$role,$i===4?'BiKhoa':'HoatDong']);$users[]=$pdo->lastInsertId();}
$q=$pdo->prepare("INSERT INTO phim(TenPhim,ThoiLuong,TrangThai) VALUES (?,120,'DangChieu')");$q->execute([$a['tag']]);$movie=$pdo->lastInsertId();
$q=$pdo->prepare("INSERT INTO phongchieu(TenPhong,LoaiPhong,TrangThai) VALUES (?,'2D','HoatDong')");$q->execute([$a['tag']]);$room=$pdo->lastInsertId();
$seats=[];for($i=1;$i<=40;$i++){$q=$pdo->prepare("INSERT INTO ghe(MaPhong,HangGhe,SoGhe,LoaiGhe,TrangThai) VALUES (?,?,?,'Thuong','SuDung')");$q->execute([$room,chr(65+intdiv($i-1,8)),($i-1)%8+1]);$seats[]=$pdo->lastInsertId();}
$q=$pdo->prepare("INSERT INTO suatchieu(MaPhim,MaPhong,ThoiGianBatDau,ThoiGianKetThuc,GiaVe,TrangThai) VALUES (?,?,'2099-12-01 19:00:00','2099-12-01 21:00:00',100000,'MoBan')");$q->execute([$movie,$room]);$show=$pdo->lastInsertId();
$pdo->commit();echo json_encode(compact('users','movie','room','seats','show'));
""".replace('DATA', data)))
        cls.next_seat = 0
        cls.browsers = []
        cls.tokens = []
        for index in range(4):
            browser = Browser()
            token = browser.token('dangnhap.php')
            code, url, _ = browser.request('dangnhap.php', {'csrf': token,
                'TenDangNhap': cls.tag + '-' + str(index), 'MatKhau': cls.password})
            if code != 200 or 'dangnhap.php' in url:
                raise AssertionError('Fixture login failed')
            cls.browsers.append(browser)
            cls.tokens.append(browser.token('canhan.php'))

    @classmethod
    def tearDownClass(cls):
        fixture = cls.fixture
        # Delete only this test run's primary keys and uniquely named accounts.
        sql('DELETE FROM danhgia WHERE MaPhim=?', [fixture['movie']], False)
        sql('DELETE t FROM thanhtoan t JOIN ve v ON v.MaVe=t.MaVe JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE s.MaPhong=?', [fixture['room']], False)
        sql('DELETE v FROM ve v JOIN suatchieu s ON s.MaSuatChieu=v.MaSuatChieu WHERE s.MaPhong=?', [fixture['room']], False)
        sql('DELETE FROM suatchieu WHERE MaPhong=?', [fixture['room']], False)
        sql('DELETE FROM ghe WHERE MaPhong=?', [fixture['room']], False)
        sql('DELETE FROM phongchieu WHERE MaPhong=?', [fixture['room']], False)
        for movie in [fixture['movie']] + fixture.get('extra_movies', []):
            sql('DELETE FROM phim_theloai WHERE MaPhim=?', [movie], False)
            sql('DELETE FROM phim WHERE MaPhim=?', [movie], False)
        if fixture.get('extra_genre'):
            sql('DELETE FROM theloai WHERE MaTheLoai=?', [fixture['extra_genre']], False)
        for genre in fixture.get('extra_genres',[]):
            sql('DELETE FROM theloai WHERE MaTheLoai=?',[genre],False)
        sql('DELETE FROM taikhoan WHERE TenDangNhap LIKE ?', [cls.tag + '%'], False)
        sql('DELETE FROM sanpham WHERE TenSanPham LIKE ?', [cls.tag + '%'], False)
        sql('DELETE FROM magiamgia WHERE Ten LIKE ?', [cls.tag + '%'], False)
        sql('DELETE FROM nhatky WHERE TenTaiKhoan LIKE ?', [cls.tag + '%'], False)
        sql('DELETE FROM tintuc WHERE TieuDe LIKE ?', [cls.tag + '%'], False)

    def book(self, actor=2, seat=None, **extra):
        if seat is None:
            seat = self.fixture['seats'][type(self).next_seat]
            type(self).next_seat += 1
        data = {'csrf': self.tokens[actor], 'MaGhe': seat, 'LoaiKhachHang': 'self'}
        data.update(extra)
        code, url, text = self.browsers[actor].request('datve.php?suat=' + str(self.fixture['show']), data)
        self.assertEqual(code, 200)
        match = re.search(r'chitietve.php\?id=(\d+)', url)
        self.assertIsNotNone(match, 'Booking did not reach ticket detail')
        self.assertIn('reservationCountdown', text)
        return int(match.group(1)), seat

    def pay(self, ticket, actor=2):
        return self.browsers[actor].request('chitietve.php?id=' + str(ticket), {
            'csrf': self.tokens[actor], 'action': 'pay', 'PhuongThuc': 'ChuyenKhoan', 'KetQua': 'ThanhCong'})

    def test_01_password_hashing_and_locked_login(self):
        self.assertEqual(php("require 'db.php';$q=$pdo->prepare('SELECT MatKhau FROM taikhoan WHERE MaTaiKhoan=?');$q->execute([" + str(self.fixture['users'][2]) + "]);echo password_get_info($q->fetchColumn())['algo']!==null?'hashed':'plain';"), 'hashed')
        browser = Browser()
        token = browser.token('dangnhap.php')
        _, url, _ = browser.request('dangnhap.php', {'csrf': token, 'TenDangNhap': self.tag + '-4', 'MatKhau': self.password})
        self.assertIn('dangnhap.php', url)
        self.assertIn('dangnhap.php', browser.request('vecuatoi.php')[1])

    def test_02_registration_validation_and_hash(self):
        browser = Browser()
        token = browser.token('dangky.php')
        name = self.tag + '-registered'
        fields = {'csrf': token, 'TenDangNhap': name, 'Email': name + '@example.invalid', 'MatKhau': '', 'XacNhan': ''}
        browser.request('dangky.php', fields)
        self.assertFalse(sql('SELECT MaTaiKhoan FROM taikhoan WHERE TenDangNhap=?', [name]))
        fields.update(MatKhau=self.password, XacNhan=self.password)
        browser.request('dangky.php', fields)
        row = sql('SELECT MaTaiKhoan FROM taikhoan WHERE TenDangNhap=?', [name])[0]
        self.assertEqual(php("require 'db.php';$q=$pdo->prepare('SELECT MatKhau FROM taikhoan WHERE MaTaiKhoan=?');$q->execute([" + str(row['MaTaiKhoan']) + "]);echo password_get_info($q->fetchColumn())['algo']!==null?'hashed':'plain';"), 'hashed')

    def test_03_profile_validation_and_password_change(self):
        before = sql('SELECT Email FROM taikhoan WHERE MaTaiKhoan=?', [self.fixture['users'][3]])[0]
        fields = {'csrf': self.tokens[3], 'MatKhauCu': self.password, 'Email': 'invalid', 'MatKhauMoi': '', 'XacNhan': ''}
        self.browsers[3].request('canhan.php', fields)
        self.assertEqual(sql('SELECT Email FROM taikhoan WHERE MaTaiKhoan=?', [self.fixture['users'][3]])[0], before)
        fields.update(Email=before['Email'], MatKhauMoi='NewRegression123!', XacNhan='NewRegression123!')
        self.browsers[3].request('canhan.php', fields)
        browser = Browser(); token = browser.token('dangnhap.php')
        _, url, _ = browser.request('dangnhap.php', {'csrf': token, 'TenDangNhap': self.tag + '-3', 'MatKhau': 'NewRegression123!'})
        self.assertNotIn('dangnhap.php', url)

    def test_04_staff_permissions(self):
        staff = self.browsers[1]
        self.assertEqual(staff.request('ve.php')[0], 200)
        schedule = staff.request('suatchieu.php')
        self.assertEqual(schedule[0], 200)
        self.assertNotIn('id="showScheduleForm"', schedule[2])
        self.assertEqual(staff.request('suatchieu.php', {'csrf': self.tokens[1], 'action': 'delete', 'id': self.fixture['show']})[0], 403)
        for path in ['taikhoan.php','giaodien.php','dashboard.php','phim.php','ghe.php']:
            self.assertEqual(staff.request(path)[0], 403, path)
        self.assertEqual(self.browsers[2].request('ve.php')[0], 403)
        for path in ['bin/migrate.php','tests/integration.py']:
            self.assertEqual(Browser().request(path)[0], 403)

    def test_05_deadline_and_duplicate_seat(self):
        ticket, seat = self.book()
        row = sql('SELECT TIMESTAMPDIFF(SECOND,NOW(),HetHanLuc) AS Seconds FROM ve WHERE MaVe=?', [ticket])[0]
        self.assertTrue(0 < row['Seconds'] <= 600)
        self.browsers[3].request('datve.php?suat=' + str(self.fixture['show']), {'csrf': self.tokens[3], 'MaGhe': seat})
        self.assertEqual(len(sql('SELECT MaVe FROM ve WHERE MaSuatChieu=? AND MaGhe=?', [self.fixture['show'],seat])), 1)

    def test_06_expired_hold_releases_seat(self):
        ticket, seat = self.book()
        sql('UPDATE ve SET HetHanLuc=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE MaVe=?', [ticket], False)
        self.browsers[3].request('datve.php?suat=' + str(self.fixture['show']))
        self.assertFalse(sql('SELECT MaVe FROM ve WHERE MaVe=?', [ticket]))
        replacement, _ = self.book(actor=3, seat=seat)
        self.assertNotEqual(replacement, ticket)

    def test_07_paid_ticket_is_not_expired(self):
        ticket, _ = self.book()
        self.assertEqual(self.pay(ticket)[0], 200)
        sql('UPDATE ve SET HetHanLuc=DATE_SUB(NOW(),INTERVAL 1 DAY) WHERE MaVe=?', [ticket], False)
        self.browsers[2].request('vecuatoi.php')
        self.assertEqual(sql('SELECT TrangThai FROM ve WHERE MaVe=?', [ticket])[0]['TrangThai'], 'DaThanhToan')
        self.assertTrue(sql("SELECT MaThanhToan FROM thanhtoan WHERE MaVe=? AND TrangThai='ThanhCong'", [ticket]))

    def test_08_expired_ticket_cannot_be_paid(self):
        ticket, _ = self.book()
        sql('UPDATE ve SET HetHanLuc=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE MaVe=?', [ticket], False)
        result = php("require 'app.php';require 'services/ticket_service.php';$u=query('SELECT * FROM taikhoan WHERE MaTaiKhoan=?',[" + str(self.fixture['users'][2]) + "])->fetch();try{changeTicket($u," + str(ticket) + ",'pay','ChuyenKhoan','ThanhCong');echo 'accepted';}catch(RuntimeException $e){if($pdo->inTransaction())$pdo->rollBack();echo 'rejected';}")
        self.assertEqual(result, 'rejected')
        self.assertEqual(self.pay(ticket)[0], 404)
        self.assertFalse(sql('SELECT MaThanhToan FROM thanhtoan WHERE MaVe=?', [ticket]))

    def test_09_ownership_and_staff_self_booking(self):
        ticket, _ = self.book(actor=1)
        self.assertIn('data-ticket-id="' + str(ticket) + '"', self.browsers[1].request('vecuatoi.php')[2])
        self.browsers[0].request('vecuatoi.php', {'csrf': self.tokens[0], 'action': 'cancel', 'id': ticket})
        self.assertTrue(sql('SELECT MaVe FROM ve WHERE MaVe=?', [ticket]))
        self.assertEqual(self.browsers[2].request('chitietve.php?id=' + str(ticket))[0], 404)

    def test_10_review_after_payment_and_csrf(self):
        ticket, _ = self.book()
        self.pay(ticket)
        path = 'danhgia.php?phim=' + str(self.fixture['movie'])
        fields = {'csrf': self.tokens[2], 'action': 'save', 'Diem': '5', 'NoiDung': 'Regression review'}
        self.assertEqual(self.browsers[2].request(path, fields)[0], 200)
        fields['Diem'] = '4'; self.browsers[2].request(path, fields)
        self.assertEqual(len(sql('SELECT MaDanhGia FROM danhgia WHERE MaPhim=? AND MaTaiKhoan=?', [self.fixture['movie'],self.fixture['users'][2]])), 1)
        self.assertEqual(self.browsers[2].request(path, dict(fields,csrf='invalid'))[0], 403)

    def test_11_admin_account_validation(self):
        name = self.tag + '-admin-created'
        fields = {'csrf': self.tokens[0], 'action': 'save', 'id': '0',
                  'TenDangNhap': name, 'Email': name + '@example.invalid',
                  'MatKhau': '', 'VaiTro': 'KhachHang', 'TrangThai': 'HoatDong'}
        self.browsers[0].request('taikhoan.php', fields)
        self.assertFalse(sql('SELECT MaTaiKhoan FROM taikhoan WHERE TenDangNhap=?', [name]))
        fields['MatKhau'] = self.password
        self.browsers[0].request('taikhoan.php', fields)
        before = sql('SELECT MaTaiKhoan,MatKhau FROM taikhoan WHERE TenDangNhap=?', [name])[0]
        self.assertNotEqual(before['MatKhau'], self.password)
        fields.update(id=before['MaTaiKhoan'], MatKhau='')
        self.browsers[0].request('taikhoan.php', fields)
        self.assertEqual(sql('SELECT MatKhau FROM taikhoan WHERE MaTaiKhoan=?', [before['MaTaiKhoan']])[0]['MatKhau'], before['MatKhau'])

    def test_12_simultaneous_seat_booking(self):
        seat = self.fixture['seats'][type(self).next_seat]
        type(self).next_seat += 1
        path = 'datve.php?suat=' + str(self.fixture['show'])
        def attempt(actor):
            return self.browsers[actor].request(path, {'csrf': self.tokens[actor], 'MaGhe': seat})
        with ThreadPoolExecutor(max_workers=2) as pool:
            responses = list(pool.map(attempt, [2,3]))
        self.assertEqual(sum('chitietve.php?id=' in response[1] for response in responses), 1)
        self.assertEqual(len(sql('SELECT MaVe FROM ve WHERE MaSuatChieu=? AND MaGhe=?', [self.fixture['show'],seat])), 1)

    def test_13_pagination_and_sql_filters(self):
        data = literal(dict(self.fixture, tag=self.tag, password=self.password))
        extra = json.loads(php("""
require 'db.php';require 'includes/account_validation.php';$d=DATA;$pdo->beginTransaction();$hash=accountPasswordHash($d['password']);$extra_movies=[];
$q=$pdo->prepare('INSERT INTO theloai(TenTheLoai) VALUES (?)');$q->execute([$d['tag'].'-genre']);$extra_genre=$pdo->lastInsertId();
for($i=0;$i<25;$i++){
$q=$pdo->prepare("INSERT INTO phim(TenPhim,ThoiLuong,TrangThai) VALUES (?,120,'SapChieu')");$q->execute([$d['tag'].'-page-'.$i]);$id=$pdo->lastInsertId();$extra_movies[]=$id;
if($i<3){$q=$pdo->prepare('INSERT INTO phim_theloai(MaPhim,MaTheLoai) VALUES (?,?)');$q->execute([$id,$extra_genre]);}
$q=$pdo->prepare("INSERT INTO taikhoan(TenDangNhap,Email,MatKhau,VaiTro,TrangThai) VALUES (?,?,?,'KhachHang','HoatDong')");$q->execute([$d['tag'].'-page-'.$i,$d['tag'].'-page-'.$i.'@example.invalid',$hash]);
$q=$pdo->prepare("INSERT INTO suatchieu(MaPhim,MaPhong,ThoiGianBatDau,ThoiGianKetThuc,GiaVe,TrangThai) VALUES (?,?,'2099-12-20 10:00:00','2099-12-20 12:00:00',100000,'MoBan')");$q->execute([$id,$d['room']]);$show=$pdo->lastInsertId();
$q=$pdo->prepare("INSERT INTO ve(MaSuatChieu,MaGhe,MaKhachHang,GiaVe,TrangThai,TenNguoiMua,HetHanLuc) VALUES (?,?,?,100000,'ChoThanhToan',?,DATE_ADD(NOW(),INTERVAL 10 MINUTE))");$q->execute([$show,$d['seats'][0],$d['users'][2],$d['tag'].'-page-ticket']);
}$pdo->commit();echo json_encode(compact('extra_movies','extra_genre'));
""".replace('DATA',data)))
        self.fixture.update(extra)
        q = urllib.parse.quote(self.tag + '-page-')
        for route in ['phim.php','taikhoan.php','suatchieu.php','ve.php']:
            first = self.browsers[0].request(route + '?q=' + q)[2]
            second = self.browsers[0].request(route + '?q=' + q + '&page=2')[2]
            ids = lambda text: re.findall(r'data-record-id="(\d+)"',text)
            self.assertEqual(len(ids(first)),20,route)
            self.assertEqual(len(ids(second)),5,route)
            self.assertFalse(set(ids(first)) & set(ids(second)),route)
            self.assertIn('page=2',first)
        first = self.browsers[2].request('index.php?q='+q+'&all=1')[2]
        second = self.browsers[2].request('index.php?q='+q+'&all=1&page=2')[2]
        self.assertEqual(first.count('<article class="movie-card"'),24)
        self.assertEqual(second.count('<article class="movie-card"'),1)
        filtered=self.browsers[2].request('index.php?q='+q+'&all=1&theloai='+str(extra['extra_genre']))[2]
        self.assertEqual(filtered.count('<article class="movie-card"'),3)
        target=self.browsers[2].request('index.php?phim='+str(extra['extra_movies'][0]))[2]
        self.assertEqual(target.count('<article class="movie-card"'),1)

    def test_14_database_checker_and_request_cache(self):
        result=json.loads(php("require 'db.php';require 'services/database_health.php';$c=['phim'=>schemaContract()['phim']];$c['phim']['NotARealColumn']=['type'=>'int'];$c['phim']['ThoiLuong']['type']='varchar(4)';echo json_encode(inspectDatabase($pdo,$c,false));"))
        self.assertTrue(any('Missing column: phim.NotARealColumn' in item for item in result))
        self.assertTrue(any('Type mismatch: phim.ThoiLuong' in item for item in result))
        key=self.tag+'-cache'
        result=json.loads(php("require 'app.php';$pdo->beginTransaction();try{query('INSERT INTO caidatgiaodien(MaCaiDat,NoiDung) VALUES (?,?)',['"+key+"','first']);$a=settingRecord('"+key+"');query('UPDATE caidatgiaodien SET NoiDung=? WHERE MaCaiDat=?',['second','"+key+"']);$b=settingRecord('"+key+"');forgetSettingRecord('"+key+"');$c=settingRecord('"+key+"');echo json_encode([$a,$b,$c]);}finally{$pdo->rollBack();}"))
        self.assertEqual(result,['first','first','second'])

    def test_16_checkin_qr_lifecycle(self):
        ticket, _ = self.book()
        path = 'chitietve.php?id='+str(ticket)
        self.assertNotIn('id="ticketQr"', self.browsers[2].request(path)[2])
        self.pay(ticket)
        html=self.browsers[2].request(path)[2]
        credential=re.search(r'id="ticketQr" data-code="(RV-[a-f0-9]{32})"',html).group(1)
        self.assertIn(credential,self.browsers[2].request(path)[2])
        self.assertEqual(self.browsers[3].request(path)[0],404)
        self.assertEqual(self.browsers[2].request('kiemve.php')[0],403)
        self.assertEqual(self.browsers[1].request('kiemve.php')[0],200)
        fields={'csrf':self.tokens[1],'code':credential,'action':'checkin'}
        self.assertEqual(self.browsers[1].request('kiemve.php',dict(fields,csrf='bad'))[0],403)
        self.browsers[1].request('kiemve.php',fields)
        self.assertEqual(sql('SELECT TrangThai FROM ve WHERE MaVe=?',[ticket])[0]['TrangThai'],'DaThanhToan')
        self.assertIn('Không tìm thấy vé',self.browsers[1].request('kiemve.php',dict(fields,code='RV-'+'0'*32))[2])
        show=self.fixture['show']
        try:
            sql('UPDATE suatchieu SET ThoiGianBatDau=DATE_SUB(NOW(),INTERVAL 5 MINUTE),ThoiGianKetThuc=DATE_ADD(NOW(),INTERVAL 115 MINUTE) WHERE MaSuatChieu=?',[show],False)
            sql("UPDATE thanhtoan SET TrangThai='ThatBai' WHERE MaVe=?",[ticket],False)
            self.browsers[1].request('kiemve.php',fields)
            self.assertEqual(sql('SELECT TrangThai FROM ve WHERE MaVe=?',[ticket])[0]['TrangThai'],'DaThanhToan')
            sql("UPDATE thanhtoan SET TrangThai='ThanhCong' WHERE MaVe=?",[ticket],False)
            sql("UPDATE suatchieu SET TrangThai='DaHuy' WHERE MaSuatChieu=?",[show],False)
            self.browsers[1].request('kiemve.php',fields)
            self.assertEqual(sql('SELECT TrangThai FROM ve WHERE MaVe=?',[ticket])[0]['TrangThai'],'DaThanhToan')
            sql("UPDATE suatchieu SET TrangThai='MoBan' WHERE MaSuatChieu=?",[show],False)
            def admit(actor):
                return self.browsers[actor].request('kiemve.php',dict(fields,csrf=self.tokens[actor]))[2]
            with ThreadPoolExecutor(max_workers=2) as pool:
                results=list(pool.map(admit,[0,1]))
            self.assertEqual(sum('Kiểm vé thành công.' in result for result in results),1)
            row=sql('SELECT TrangThai,SoatVeLuc,MaNguoiSoat FROM ve WHERE MaVe=?',[ticket])[0]
            self.assertEqual(row['TrangThai'],'DaSuDung')
            self.assertIsNotNone(row['SoatVeLuc'])
            self.assertIn(row['MaNguoiSoat'],list(map(int,self.fixture['users'][:2])))
            self.assertIn('Vé đã sử dụng',self.browsers[1].request('kiemve.php',dict(fields,code='#'+str(ticket)))[2])
        finally:
            sql("UPDATE suatchieu SET ThoiGianBatDau='2099-12-01 19:00:00',ThoiGianKetThuc='2099-12-01 21:00:00',TrangThai='MoBan' WHERE MaSuatChieu=?",[show],False)

    def create_product(self, suffix='food'):
        data={'csrf':self.tokens[0],'TenSanPham':self.tag+'-'+suffix,'Loai':'Combo','MoTa':'Test combo','Gia':'40000','DangBan':'1','id':''}
        status,_,html=self.browsers[0].request('sanpham.php',data)
        self.assertEqual(status,200)
        return int(sql('SELECT MaSanPham FROM sanpham WHERE TenSanPham=?',[data['TenSanPham']])[0]['MaSanPham'])

    def create_coupon(self, suffix, **extra):
        code=self.tag.replace('-','').upper()+suffix
        data={'csrf':self.tokens[0],'id':'','Ma':code,'Ten':self.tag+'-'+suffix,'Kieu':'PhanTram','GiaTri':'20','GiamToiDa':'20000','DonToiThieu':'100000','PhamVi':'TatCa','BatDau':'2020-01-01T00:00','KetThuc':'2099-01-01T00:00','TongLuot':'100','MoiTaiKhoan':'1','HoatDong':'1'}
        data.update(extra)
        self.assertEqual(self.browsers[0].request('khuyenmai.php',data)[0],200)
        self.assertTrue(sql('SELECT MaGiamGia FROM magiamgia WHERE Ma=?',[code]))
        return code

    def select_order(self, ticket, product=None, quantity=0, coupon='', actor=2, **extra):
        fields={'csrf':self.tokens[actor],'action':'order','MaGiamGia':coupon}
        if product is not None: fields['SoLuong['+str(product)+']']=str(quantity)
        fields.update(extra)
        return self.browsers[actor].request('chitietve.php?id='+str(ticket),fields)

    def test_17_concessions_coupon_payment_delivery(self):
        product=self.create_product()
        code=self.create_coupon('A')
        ticket,_=self.book()
        self.select_order(ticket,product,2,code.lower(),TongTien='1',GiaVe='1')
        order=sql('SELECT * FROM donhang WHERE MaVe=?',[ticket])[0]
        self.assertEqual(float(order['TienBongNuoc']),80000)
        self.assertEqual(float(order['TienGiam']),20000)
        self.assertEqual(float(order['TongTien']),160000)
        sql('UPDATE sanpham SET Gia=50000,TenSanPham=? WHERE MaSanPham=?',[self.tag+'-renamed',product],False)
        self.pay(ticket)
        self.assertEqual(float(sql('SELECT SoTien FROM thanhtoan WHERE MaVe=?',[ticket])[0]['SoTien']),160000)
        self.select_order(ticket,product,0,'')
        self.assertEqual(float(sql('SELECT TongTien FROM donhang WHERE MaVe=?',[ticket])[0]['TongTien']),160000)
        self.assertEqual(sql('SELECT TenSanPham FROM donhang_sanpham WHERE MaVe=?',[ticket])[0]['TenSanPham'],self.tag+'-food')
        fields={'csrf':self.tokens[2],'action':'deliver'}
        self.browsers[2].request('chitietve.php?id='+str(ticket),fields)
        self.assertIsNone(sql('SELECT GiaoDoLuc FROM donhang WHERE MaVe=?',[ticket])[0]['GiaoDoLuc'])
        fields['csrf']=self.tokens[1]
        self.browsers[1].request('chitietve.php?id='+str(ticket),fields)
        delivered=sql('SELECT GiaoDoLuc,MaNguoiGiao FROM donhang WHERE MaVe=?',[ticket])[0]
        self.assertIsNotNone(delivered['GiaoDoLuc'])
        self.assertEqual(int(delivered['MaNguoiGiao']),int(self.fixture['users'][1]))
        self.browsers[0].request('chitietve.php?id='+str(ticket),dict(fields,csrf=self.tokens[0]))
        self.assertEqual(sql('SELECT GiaoDoLuc,MaNguoiGiao FROM donhang WHERE MaVe=?',[ticket])[0],delivered)
        self.assertIn('160.000',self.browsers[2].request('vecuatoi.php')[2])
        next_ticket,_=self.book()
        self.select_order(next_ticket,coupon=code)
        self.assertIsNone(sql('SELECT MaGiamGia FROM donhang WHERE MaVe=?',[next_ticket])[0]['MaGiamGia'])

    def test_18_coupon_rules_and_unavailable_food(self):
        product=self.create_product('rules')
        code=self.create_coupon('B',Kieu='SoTien',GiaTri='50000',PhamVi='BongNuoc',DonToiThieu='0')
        ticket,_=self.book()
        self.select_order(ticket,product,1,code)
        self.assertEqual(float(sql('SELECT TienGiam FROM donhang WHERE MaVe=?',[ticket])[0]['TienGiam']),40000)
        self.browsers[2].request('chitietve.php?id='+str(ticket),{'csrf':self.tokens[2],'action':'pay','PhuongThuc':'ChuyenKhoan','KetQua':'ThatBai'})
        self.assertEqual(sql('SELECT TrangThai FROM ve WHERE MaVe=?',[ticket])[0]['TrangThai'],'ChoThanhToan')
        second,_=self.book()
        self.select_order(second,product,1,code)
        self.assertIsNotNone(sql('SELECT MaGiamGia FROM donhang WHERE MaVe=?',[second])[0]['MaGiamGia'])
        sql("UPDATE magiamgia SET KetThuc='2020-01-02' WHERE Ma=?",[code],False)
        self.pay(ticket)
        self.assertEqual(sql('SELECT TrangThai FROM ve WHERE MaVe=?',[ticket])[0]['TrangThai'],'ChoThanhToan')
        self.select_order(ticket,product,1,'')
        self.assertIsNone(sql('SELECT MaGiamGia FROM donhang WHERE MaVe=?',[ticket])[0]['MaGiamGia'])
        self.select_order(ticket,product,-1,'')
        self.assertEqual(sql('SELECT SoLuong FROM donhang_sanpham WHERE MaVe=?',[ticket])[0]['SoLuong'],1)
        self.select_order(ticket,product,11,'')
        self.assertEqual(sql('SELECT SoLuong FROM donhang_sanpham WHERE MaVe=?',[ticket])[0]['SoLuong'],1)
        sql('UPDATE sanpham SET DangBan=0 WHERE MaSanPham=?',[product],False)
        self.pay(ticket)
        self.assertEqual(sql('SELECT TrangThai FROM ve WHERE MaVe=?',[ticket])[0]['TrangThai'],'ChoThanhToan')
        self.select_order(ticket)
        self.assertFalse(sql('SELECT * FROM donhang_sanpham WHERE MaVe=?',[ticket]))
        self.pay(ticket)
        self.assertEqual(float(sql('SELECT SoTien FROM thanhtoan WHERE MaVe=?',[ticket])[0]['SoTien']),100000)

    def test_19_last_coupon_use_concurrent_payments(self):
        code=self.create_coupon('C',TongLuot='1',MoiTaiKhoan='10')
        first,_=self.book()
        self.select_order(first,coupon=code)
        sql("INSERT INTO suatchieu(MaPhim,MaPhong,ThoiGianBatDau,ThoiGianKetThuc,GiaVe,TrangThai) VALUES (?,?,'2099-12-02 19:00:00','2099-12-02 21:00:00',100000,'MoBan')",[self.fixture['movie'],self.fixture['room']],False)
        show=sql('SELECT MAX(MaSuatChieu) AS id FROM suatchieu WHERE MaPhong=?',[self.fixture['room']])[0]['id']
        _,url,_=self.browsers[0].request('datve.php?suat='+str(show),{'csrf':self.tokens[0],'MaGhe':self.fixture['seats'][0],'LoaiKhachHang':'self'})
        second=int(re.search(r'chitietve.php\?id=(\d+)',url).group(1))
        self.select_order(second,coupon=code,actor=0)
        with ThreadPoolExecutor(max_workers=2) as pool:
            futures=[pool.submit(self.pay,first,2),pool.submit(self.pay,second,0)]
            for future in futures: future.result()
        paid=sql("SELECT COUNT(*) AS n FROM thanhtoan WHERE MaVe IN (?,?) AND TrangThai='ThanhCong'",[first,second])[0]['n']
        self.assertEqual(paid,1)

    def test_20_commerce_permissions_validation_and_cleanup(self):
        for route in ['sanpham.php','khuyenmai.php']:
            self.assertEqual(self.browsers[2].request(route)[0],403)
            self.assertEqual(self.browsers[1].request(route)[0],403)
            self.assertEqual(self.browsers[0].request(route,{'csrf':'bad'})[0],403)
        product=self.create_product('cleanup')
        ticket,_=self.book()
        self.select_order(ticket,product,1)
        self.browsers[3].request('chitietve.php?id='+str(ticket),{'csrf':self.tokens[3],'action':'order'})
        self.assertTrue(sql('SELECT * FROM donhang_sanpham WHERE MaVe=?',[ticket]))
        sql('UPDATE ve SET HetHanLuc=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE MaVe=?',[ticket],False)
        self.browsers[2].request('chitietve.php?id='+str(ticket))
        self.assertFalse(sql('SELECT * FROM donhang WHERE MaVe=?',[ticket]))
        self.assertFalse(sql('SELECT * FROM donhang_sanpham WHERE MaVe=?',[ticket]))

    def test_21_coupon_revalidation_zero_total_and_admin_validation(self):
        code=self.create_coupon('D',GiaTri='100',GiamToiDa='0',PhamVi='Ve',BatDau='2098-01-01T00:00',DonToiThieu='200000')
        ticket,_=self.book()
        self.select_order(ticket,coupon=code)
        self.assertIsNone(sql('SELECT MaGiamGia FROM donhang WHERE MaVe=?',[ticket])[0]['MaGiamGia'])
        sql("UPDATE magiamgia SET BatDau='2020-01-01',HoatDong=0 WHERE Ma=?",[code],False)
        self.select_order(ticket,coupon=code)
        self.assertIsNone(sql('SELECT MaGiamGia FROM donhang WHERE MaVe=?',[ticket])[0]['MaGiamGia'])
        sql('UPDATE magiamgia SET HoatDong=1 WHERE Ma=?',[code],False)
        self.select_order(ticket,coupon=code)
        self.assertIsNone(sql('SELECT MaGiamGia FROM donhang WHERE MaVe=?',[ticket])[0]['MaGiamGia'])
        sql('UPDATE magiamgia SET DonToiThieu=0 WHERE Ma=?',[code],False)
        self.select_order(ticket,coupon=code)
        self.assertEqual(float(sql('SELECT TongTien FROM donhang WHERE MaVe=?',[ticket])[0]['TongTien']),0)
        sql('UPDATE magiamgia SET GiaTri=50 WHERE Ma=?',[code],False)
        self.pay(ticket)
        self.assertEqual(sql('SELECT TrangThai FROM ve WHERE MaVe=?',[ticket])[0]['TrangThai'],'ChoThanhToan')
        sql('UPDATE magiamgia SET GiaTri=100 WHERE Ma=?',[code],False)
        self.select_order(ticket,coupon=code)
        self.pay(ticket)
        self.assertEqual(float(sql('SELECT SoTien FROM thanhtoan WHERE MaVe=?',[ticket])[0]['SoTien']),0)
        self.assertIn('id="ticketQr"',self.browsers[2].request('chitietve.php?id='+str(ticket))[2])
        data={'csrf':self.tokens[0],'TenSanPham':self.tag+'-invalid','Loai':'Bong','MoTa':'','Gia':'-1','DangBan':'1'}
        self.browsers[0].request('sanpham.php',data)
        self.assertFalse(sql('SELECT MaSanPham FROM sanpham WHERE TenSanPham=?',[data['TenSanPham']]))
        product=self.create_product('edit')
        self.assertEqual(self.browsers[0].request('sanpham.php?sua='+str(product))[0],200)
        self.browsers[0].request('sanpham.php',dict(data,id=str(product),TenSanPham=self.tag+'-edit',Gia='45000',DangBan='0'))
        row=sql('SELECT Gia,DangBan FROM sanpham WHERE MaSanPham=?',[product])[0]
        self.assertEqual(float(row['Gia']),45000)
        self.assertEqual(row['DangBan'],0)

    def test_22_commerce_deletion_and_history_protection(self):
        product=self.create_product('delete-unused')
        fields={'csrf':self.tokens[0],'id':str(product),'action':'delete'}
        self.assertEqual(self.browsers[0].request('sanpham.php',dict(fields,csrf='bad'))[0],403)
        self.assertEqual(self.browsers[1].request('sanpham.php',dict(fields,csrf=self.tokens[1]))[0],403)
        self.browsers[0].request('sanpham.php?action=delete&id='+str(product))
        self.assertTrue(sql('SELECT MaSanPham FROM sanpham WHERE MaSanPham=?',[product]))
        self.browsers[0].request('sanpham.php',fields)
        self.assertFalse(sql('SELECT MaSanPham FROM sanpham WHERE MaSanPham=?',[product]))
        coupon=self.create_coupon('DEL')
        coupon_id=sql('SELECT MaGiamGia FROM magiamgia WHERE Ma=?',[coupon])[0]['MaGiamGia']
        self.browsers[0].request('khuyenmai.php',dict(fields,id=str(coupon_id)))
        self.assertFalse(sql('SELECT MaGiamGia FROM magiamgia WHERE Ma=?',[coupon]))
        product=self.create_product('delete-used')
        coupon=self.create_coupon('KEEP')
        coupon_id=sql('SELECT MaGiamGia FROM magiamgia WHERE Ma=?',[coupon])[0]['MaGiamGia']
        ticket,_=self.book()
        self.select_order(ticket,product,1,coupon)
        self.pay(ticket)
        for route,item_id,table,key,status in [('sanpham.php',product,'sanpham','MaSanPham','DangBan'),('khuyenmai.php',coupon_id,'magiamgia','MaGiamGia','HoatDong')]:
            self.browsers[0].request(route,dict(fields,id=str(item_id)))
            self.assertTrue(sql('SELECT '+key+' FROM '+table+' WHERE '+key+'=?',[item_id]))
            self.browsers[0].request(route,dict(fields,id=str(item_id),action='archive'))
            self.assertEqual(sql('SELECT '+status+' FROM '+table+' WHERE '+key+'=?',[item_id])[0][status],0)
        self.assertTrue(sql('SELECT MaVe FROM donhang_sanpham WHERE MaVe=?',[ticket]))
        self.assertEqual(sql('SELECT TrangThai FROM ve WHERE MaVe=?',[ticket])[0]['TrangThai'],'DaThanhToan')

    def test_23_decimal_prices_are_preserved(self):
        product=self.create_product('decimal')
        self.browsers[0].request('sanpham.php',{'csrf':self.tokens[0],'id':str(product),'TenSanPham':self.tag+'-decimal','Loai':'Bong','MoTa':'','Gia':'40000.25','DangBan':'1'})
        self.assertEqual(sql('SELECT Gia FROM sanpham WHERE MaSanPham=?',[product])[0]['Gia'],'40000.25')
        self.assertIn('value="40000.25"',self.browsers[0].request('sanpham.php?sua='+str(product))[2])
        code=self.create_coupon('CENTS',GiaTri='10',GiamToiDa='0')
        sql('UPDATE suatchieu SET GiaVe=100000.55 WHERE MaSuatChieu=?',[self.fixture['show']],False)
        try:
            ticket,_=self.book()
            self.select_order(ticket,product,2,code)
            order=sql('SELECT TienBongNuoc,TienGiam,TongTien FROM donhang WHERE MaVe=?',[ticket])[0]
            self.assertEqual(order,{'TienBongNuoc':'80000.50','TienGiam':'18000.10','TongTien':'162000.95'})
            self.pay(ticket)
            self.assertEqual(sql('SELECT SoTien FROM thanhtoan WHERE MaVe=?',[ticket])[0]['SoTien'],'162000.95')
        finally:
            sql('UPDATE suatchieu SET GiaVe=100000 WHERE MaSuatChieu=?',[self.fixture['show']],False)
        result=json.loads(php("require 'includes/money.php';echo json_encode(array_map('amountCents',['0','0.01','0.10','99999999.99']));"))
        self.assertEqual(result,[0,1,10,9999999999])

    def test_24_invalid_admin_form_shapes_are_handled(self):
        cases=[('sanpham.php',{'TenSanPham[]':'invalid','Gia[]':'40000','Loai':'Bong','DangBan':'1'}),('khuyenmai.php',{'Ma':'INVALID','Ten':self.tag+'-invalid-shape','Kieu':'PhanTram','GiaTri':'10','BatDau[]':'2026-01-01','KetThuc':'2099-01-01T00:00'})]
        for route,data in cases:
            status,_,html=self.browsers[0].request(route,dict(data,csrf=self.tokens[0],action='save'))
            self.assertEqual(status,200)
            self.assertNotIn('Array to string conversion',html)
        self.assertFalse(sql('SELECT MaGiamGia FROM magiamgia WHERE Ten=?',[self.tag+'-invalid-shape']))

    def test_25_booking_page_loads_and_uses_final_checkout(self):
        status,_,html=self.browsers[2].request('datve.php?suat='+str(self.fixture['show']))
        self.assertEqual(status,200)
        self.assertIn('id="bookingForm"',html)
        self.assertIn('Chưa phân loại',html)
        self.assertNotIn('name="PhuongThuc"',html)
        self.assertNotIn('name="MaSuatChieu"',html)
        self.assertIn('name="MaGhe"',html)

    def test_26_backup_and_audit_permissions(self):
        for route in ['dulieu.php','nhatky.php']:
            self.assertEqual(self.browsers[0].request(route)[0],200)
            for actor in [1,2]:
                self.assertEqual(self.browsers[actor].request(route)[0],403)
                self.assertEqual(self.browsers[actor].request(route,{'csrf':self.tokens[actor],'action':'create'})[0],403)
        self.assertEqual(self.browsers[0].request('dulieu.php',{'csrf':'bad','action':'restore'})[0],403)
        self.assertEqual(self.browsers[0].request('dulieu.php',{'csrf':self.tokens[0],'action':'restore','confirmation':'KHOI PHUC'})[0],200)
        self.assertIn('Nhập đúng KHOI PHUC',self.browsers[0].request('dulieu.php',{'csrf':self.tokens[0],'action':'restore'})[2])
        product=self.create_product('audit')
        rows=sql("SELECT HanhDong,MoTa FROM nhatky WHERE TenTaiKhoan=? AND DoiTuong='sanpham' AND MaDoiTuong=?",[self.tag+'-0',str(product)])
        self.assertTrue(rows)
        self.assertEqual(rows[-1]['HanhDong'],'create')
        self.assertNotIn(self.password,rows[-1]['MoTa'])
        html=self.browsers[0].request('nhatky.php?q='+self.tag+'&action=create')[2]
        self.assertIn(self.tag+'-0',html)
        self.assertNotIn(self.password,html)

    def test_27_news_creation_draft_publish_and_validation(self):
        route='admin_tintuc.php'
        self.assertIn('name="TieuDe"',self.browsers[0].request(route)[2])
        data={'csrf':self.tokens[0],'action':'save','TieuDe':self.tag+'-draft','NoiDung':'Test news body','TrangThai':'Nhap'}
        self.assertEqual(self.browsers[0].request(route,dict(data,csrf='bad'))[0],403)
        for actor in [1,2]:
            self.assertEqual(self.browsers[actor].request(route,dict(data,csrf=self.tokens[actor]))[0],403)
        self.assertEqual(self.browsers[0].request(route,data)[0],200)
        self.assertEqual(sql('SELECT TrangThai FROM tintuc WHERE TieuDe=?',[data['TieuDe']])[0]['TrangThai'],'Nhap')
        self.assertNotIn(data['TieuDe'],Browser().request('tintuc.php')[2])
        data.update(TieuDe=self.tag+'-published',NoiDung='<script>alert(1)</script>',TrangThai='DaDang')
        self.browsers[0].request(route,data)
        html=Browser().request('tintuc.php')[2]
        self.assertIn(data['TieuDe'],html)
        self.assertIn('&lt;script&gt;alert(1)&lt;/script&gt;',html)
        self.assertNotIn('<script>alert(1)</script>',html)
        self.browsers[0].request(route)
        self.assertEqual(sql('SELECT COUNT(*) AS n FROM tintuc WHERE TieuDe=?',[data['TieuDe']])[0]['n'],1)
        self.browsers[0].request(route,dict(data,TieuDe=self.tag+'-invalid',TrangThai='Invalid'))
        self.assertFalse(sql('SELECT MaTinTuc FROM tintuc WHERE TieuDe=?',[self.tag+'-invalid']))
        self.browsers[0].request(route,dict(data,TieuDe='',NoiDung=''))
        self.assertTrue(sql("SELECT MaNhatKy FROM nhatky WHERE TenTaiKhoan=? AND DoiTuong='tintuc'",[self.tag+'-0']))

    def test_28_admin_ticket_deletion_backup_and_history(self):
        product=self.create_product('ticket-delete')
        sql("INSERT INTO phim(TenPhim,ThoiLuong,TrangThai) VALUES (?,120,'DangChieu')",[self.tag+'-delete-movie'],False)
        movie=sql('SELECT MaPhim FROM phim WHERE TenPhim=?',[self.tag+'-delete-movie'])[0]['MaPhim']
        self.fixture.setdefault('extra_movies',[]).append(movie)
        sql("INSERT INTO suatchieu(MaPhim,MaPhong,ThoiGianBatDau,ThoiGianKetThuc,GiaVe,TrangThai) VALUES (?,?,'2099-12-05 19:00:00','2099-12-05 21:00:00',100000,'MoBan')",[movie,self.fixture['room']],False)
        show=sql('SELECT MaSuatChieu FROM suatchieu WHERE MaPhim=?',[movie])[0]['MaSuatChieu']
        old_show=self.fixture['show']
        try:
            self.fixture['show']=show
            paid,_=self.book()
            self.select_order(paid,product,1)
            self.pay(paid)
            pending,_=self.book()
            control,_=self.book(actor=3)
        finally:
            self.fixture['show']=old_show
        sql('INSERT INTO danhgia(MaPhim,MaTaiKhoan,Diem,NoiDung) VALUES (?,?,5,?)',[movie,self.fixture['users'][2],self.tag+'-delete-review'],False)
        fields={'csrf':self.tokens[0],'action':'preview','ids[0]':str(paid),'ids[1]':str(pending)}
        for actor in [1,2]:
            self.assertEqual(self.browsers[actor].request('xoave.php',dict(fields,csrf=self.tokens[actor]))[0],403)
            if actor==1:
                self.assertNotIn('ticketDeleteSelection',self.browsers[actor].request('ve.php')[2])
        self.assertEqual(self.browsers[0].request('xoave.php',dict(fields,csrf='bad'))[0],403)
        _,_,html=self.browsers[0].request('xoave.php',fields)
        self.assertIn('2 vé',html)
        self.assertIn('đánh giá',html)
        token=re.search(r'name="delete_token" value="([^"]+)"',html).group(1)
        confirm={'csrf':self.tokens[0],'action':'confirm','delete_token':token,'confirmation':'WRONG'}
        self.browsers[0].request('xoave.php',confirm)
        self.assertTrue(sql('SELECT MaVe FROM ve WHERE MaVe=?',[paid]))
        confirm['confirmation']='XOA VE'
        sql('UPDATE ve SET TenNguoiMua=? WHERE MaVe=?',[self.tag+'-changed',paid],False)
        self.assertIn('đã thay đổi',self.browsers[0].request('xoave.php',confirm)[2])
        self.assertTrue(sql('SELECT MaVe FROM ve WHERE MaVe=?',[paid]))
        _,_,html=self.browsers[0].request('xoave.php',fields)
        confirm['delete_token']=re.search(r'name="delete_token" value="([^"]+)"',html).group(1)
        _,url,html=self.browsers[0].request('xoave.php',confirm)
        self.assertIn('ve.php',url)
        backup=re.search(r'before-ticket-delete-\d{8}-\d{6}-[a-f0-9]{16}\.json',html).group(0)
        try:
            for table in ['ve','thanhtoan','donhang','donhang_sanpham']:
                self.assertFalse(sql('SELECT MaVe FROM '+table+' WHERE MaVe IN (?,?)',[paid,pending]))
            self.assertFalse(sql('SELECT MaDanhGia FROM danhgia WHERE MaPhim=?',[movie]))
            self.assertTrue(sql('SELECT MaVe FROM ve WHERE MaVe=?',[control]))
            self.assertTrue(sql('SELECT MaSuatChieu FROM suatchieu WHERE MaSuatChieu=?',[show]))
            self.assertTrue(sql('SELECT MaPhim FROM phim WHERE MaPhim=?',[movie]))
            result=json.loads(php("require 'app.php';require 'services/backup_service.php';$p=validateSnapshot(file_get_contents(backupFilePath('"+backup+"')));$ids=array_column($p['tables']['ve'],'MaVe');echo json_encode([in_array("+str(paid)+",$ids),in_array("+str(pending)+",$ids)]);"))
            self.assertEqual(result,[True,True])
            self.assertEqual(sql("SELECT COUNT(*) AS n FROM nhatky WHERE TenTaiKhoan=? AND HanhDong='delete' AND DoiTuong='ve' AND MaDoiTuong IN (?,?)",[self.tag+'-0',str(paid),str(pending)])[0]['n'],2)
            self.assertIn('Trước xóa vé',self.browsers[0].request('dulieu.php')[2])
            self.browsers[0].request('xoave.php',confirm)
            self.assertTrue(sql('SELECT MaVe FROM ve WHERE MaVe=?',[control]))
            self.assertEqual(self.browsers[0].request('backups/'+backup)[0],403)
            single=self.browsers[0].request('xoave.php',dict(fields,single_id=str(control)))[2]
            self.assertIn('chuẩn bị xóa 1 vé',single)
        finally:
            path=ROOT/'backups'/backup
            if path.is_file(): path.unlink()

    def test_29_movie_purge_with_paid_tickets(self):
        title=self.tag+'-purge-movie'
        product=self.create_product('movie-purge')
        sql("INSERT INTO phim(TenPhim,ThoiLuong,TrangThai) VALUES (?,120,'DangChieu')",[title],False)
        movie=sql('SELECT MaPhim FROM phim WHERE TenPhim=?',[title])[0]['MaPhim']
        self.fixture.setdefault('extra_movies',[]).append(movie)
        sql('INSERT INTO theloai(TenTheLoai) VALUES (?)',[self.tag+'-purge-genre'],False)
        genre=sql('SELECT MaTheLoai FROM theloai WHERE TenTheLoai=?',[self.tag+'-purge-genre'])[0]['MaTheLoai']
        self.fixture.setdefault('extra_genres',[]).append(genre)
        sql('INSERT INTO phim_theloai(MaPhim,MaTheLoai) VALUES (?,?)',[movie,genre],False)
        sql("INSERT INTO suatchieu(MaPhim,MaPhong,ThoiGianBatDau,ThoiGianKetThuc,GiaVe,TrangThai) VALUES (?,?,'2099-12-06 19:00:00','2099-12-06 21:00:00',100000,'MoBan')",[movie,self.fixture['room']],False)
        show=sql('SELECT MaSuatChieu FROM suatchieu WHERE MaPhim=?',[movie])[0]['MaSuatChieu']
        control,_=self.book()
        old_show=self.fixture['show']
        try:
            self.fixture['show']=show
            paid,_=self.book()
            self.select_order(paid,product,1)
            self.pay(paid)
            pending,_=self.book()
        finally:
            self.fixture['show']=old_show
        sql('INSERT INTO danhgia(MaPhim,MaTaiKhoan,Diem,NoiDung) VALUES (?,?,5,?)',[movie,self.fixture['users'][2],self.tag+'-purge-review'],False)
        path='gophim.php?id='+str(movie)
        self.assertEqual(self.browsers[1].request(path)[0],403)
        self.assertEqual(self.browsers[2].request(path)[0],403)
        html=self.browsers[0].request(path)[2]
        token=re.search(r'name="purge_token" value="([^"]+)"',html).group(1)
        fields={'csrf':self.tokens[0],'action':'purge','id':str(movie),'purge_token':token,'confirm_name':'WRONG'}
        self.assertEqual(self.browsers[0].request(path,dict(fields,csrf='bad'))[0],403)
        _,_,html=self.browsers[0].request(path,fields)
        self.assertIn('Nhập đúng tên phim',html)
        self.assertTrue(sql('SELECT MaPhim FROM phim WHERE MaPhim=?',[movie]))
        fields.update(confirm_name=title,purge_token=re.search(r'name="purge_token" value="([^"]+)"',html).group(1))
        sql('UPDATE ve SET TenNguoiMua=? WHERE MaVe=?',[self.tag+'-purge-changed',paid],False)
        html=self.browsers[0].request(path,fields)[2]
        self.assertIn('dữ liệu liên quan đã thay đổi',html)
        self.assertTrue(sql('SELECT MaVe FROM ve WHERE MaVe=?',[paid]))
        fields['purge_token']=re.search(r'name="purge_token" value="([^"]+)"',html).group(1)
        _,url,html=self.browsers[0].request(path,fields)
        self.assertIn('phim.php',url)
        backup=re.search(r'before-movie-delete-\d{8}-\d{6}-[a-f0-9]{16}\.json',html).group(0)
        try:
            for table in ['phim','suatchieu','danhgia','phim_theloai']:
                self.assertFalse(sql('SELECT MaPhim FROM '+table+' WHERE MaPhim=?',[movie]))
            for table in ['ve','thanhtoan','donhang','donhang_sanpham']:
                self.assertFalse(sql('SELECT MaVe FROM '+table+' WHERE MaVe IN (?,?)',[paid,pending]))
            self.assertTrue(sql('SELECT MaVe FROM ve WHERE MaVe=?',[control]))
            self.assertTrue(sql('SELECT MaTheLoai FROM theloai WHERE MaTheLoai=?',[genre]))
            self.assertTrue(sql('SELECT MaSanPham FROM sanpham WHERE MaSanPham=?',[product]))
            self.assertTrue(sql('SELECT MaPhong FROM phongchieu WHERE MaPhong=?',[self.fixture['room']]))
            self.assertTrue(sql("SELECT MaNhatKy FROM nhatky WHERE TenTaiKhoan=? AND DoiTuong='phim' AND HanhDong='delete' AND MaDoiTuong=?",[self.tag+'-0',str(movie)]))
            self.assertIn('Trước xóa phim',self.browsers[0].request('dulieu.php')[2])
            result=php("require 'app.php';require 'services/backup_service.php';$p=validateSnapshot(file_get_contents(backupFilePath('"+backup+"')));echo in_array("+str(movie)+",array_column($p['tables']['phim'],'MaPhim'))?'yes':'no';")
            self.assertEqual(result,'yes')
            self.assertEqual(self.browsers[0].request(path,fields)[0],404)
        finally:
            file=ROOT/'backups'/backup
            if file.is_file(): file.unlink()

    def test_15_routes_and_asset_compatibility(self):
        for path in ['dashboard.php','phim.php','theloai.php','phong.php','ghe.php','sanpham.php','khuyenmai.php','giaodien.php?tab=footer','giaodien.php?tab=identity','giaodien.php?tab=banners','giaodien.php?tab=home','giaodien.php?tab=colors','giaodien.php?tab=notice','index.php?view=live','thongke.php']:
            status,_,html=self.browsers[0].request(path)
            self.assertEqual(status,200,path)
            for asset in re.findall(r'(?:src|href)="(assets/[^"?]+)(?:\?[^" ]*)?"',html):
                self.assertEqual(self.browsers[0].request(asset)[0],200,asset)
        for path in ['includes/config.php','services/admin_queries.php','views/public/home.php','migrations/legacy/migration_tendangnhap.sql','admin_commerce.php','backups/not-a-real-backup.json']:
            self.assertEqual(Browser().request(path)[0],403,path)
        self.assertEqual(Browser().request('style.css')[0],200)
        self.assertEqual(Browser().request('datve.js')[0],200)


if __name__ == '__main__':
    unittest.main(argv=[__file__] + TEST_ARGS, verbosity=2)
