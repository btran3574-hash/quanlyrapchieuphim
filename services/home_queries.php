<?php
function homeMovieColumns() {
    return "p.*,(SELECT GROUP_CONCAT(t.TenTheLoai SEPARATOR ', ') FROM phim_theloai pt JOIN theloai t ON t.MaTheLoai=pt.MaTheLoai WHERE pt.MaPhim=p.MaPhim) AS TheLoai,(SELECT COUNT(*) FROM danhgia d WHERE d.MaPhim=p.MaPhim) AS SoDanhGia,(SELECT AVG(d.Diem) FROM danhgia d WHERE d.MaPhim=p.MaPhim) AS DiemTB";
}
function homeMovieFilter($q,$genre,$target='') {
    $where="p.TrangThai<>'NgungChieu'"; $params=[];
    if($q!=='') {$where.=" AND p.TenPhim LIKE ? ESCAPE '!'";$params[]=likePattern($q);}
    if($genre!=='') {$where.=' AND EXISTS(SELECT 1 FROM phim_theloai pt WHERE pt.MaPhim=p.MaPhim AND pt.MaTheLoai=?)';$params[]=$genre;}
    if($target!=='') {$where.=' AND p.MaPhim=?';$params[]=ctype_digit($target)?$target:0;}
    return [$where,$params];
}
function homeMovies($home,$q,$genre,$showAll,$target='') {
    [$where,$params]=homeMovieFilter($q,$genre,$target);
    $total=(int)query("SELECT COUNT(*) FROM phim p WHERE $where",$params)->fetchColumn();
    $pager=pagination($total,$showAll?appConfig('pagination.public'):(int)$home['movie_limit'],$showAll?input('page',$_GET):'1');
    $columns=homeMovieColumns();$limit=$pager['per_page'];$offset=$pager['offset'];
    $movies=query("SELECT $columns FROM phim p WHERE $where ORDER BY p.NgayKhoiChieu DESC,p.MaPhim DESC LIMIT $limit OFFSET $offset",$params)->fetchAll();
    $ids=array_slice(array_values(array_filter($home['featured'],fn($id)=>is_scalar($id)&&ctype_digit((string)$id))),0,5);
    $featured=[];
    if($ids) {
        $marks=implode(',',array_fill(0,count($ids),'?'));
        $featured=query("SELECT $columns FROM phim p WHERE p.TrangThai<>'NgungChieu' AND p.MaPhim IN ($marks) ORDER BY FIELD(p.MaPhim,$marks)",array_merge($ids,$ids))->fetchAll();
    }
    if(!$featured) $featured=query("SELECT $columns FROM phim p WHERE p.TrangThai<>'NgungChieu' ORDER BY p.NgayKhoiChieu DESC,p.MaPhim DESC LIMIT 3")->fetchAll();
    return [$movies,$featured,$total,$pager];
}
function homeShowBase() {
    return "FROM suatchieu s JOIN phim p ON p.MaPhim=s.MaPhim JOIN phongchieu r ON r.MaPhong=s.MaPhong WHERE s.TrangThai='MoBan' AND s.ThoiGianBatDau>NOW() AND r.TrangThai='HoatDong' AND p.TrangThai<>'NgungChieu'";
}
function homeShowColumns() {
    return 's.*,p.TenPhim,p.TrangThai AS TrangThaiPhim,r.TenPhong,r.TrangThai AS TrangThaiPhong';
}
function homeShowButtons($movies,$featured) {
    $ids=array_values(array_unique(array_column(array_merge($movies,$featured),'MaPhim')));
    if(!$ids) return [];
    $marks=implode(',',array_fill(0,count($ids),'?'));
    return query('SELECT '.homeShowColumns().' '.homeShowBase()." AND s.MaPhim IN ($marks) ORDER BY s.ThoiGianBatDau,s.MaSuatChieu",$ids)->fetchAll();
}
function homeUpcomingShows($home,$q,$genre,$target='') {
    if(!$home['show_schedule']) return [];
    [$where,$params]=homeMovieFilter($q,$genre,$target);
    $limit=(int)$home['schedule_limit'];
    return query('SELECT '.homeShowColumns().' '.homeShowBase()." AND $where ORDER BY s.ThoiGianBatDau,s.MaSuatChieu LIMIT $limit",$params)->fetchAll();
}
